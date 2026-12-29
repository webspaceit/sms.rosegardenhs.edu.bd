<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BranchContext;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Guard;
use App\Core\Request;
use App\Core\Toast;
use App\Core\Url;
use App\Core\View;
use App\Services\HikvisionAttendanceSync;
use App\Services\HikvisionDevice;
use App\Services\HikvisionSettings;

/**
 * Operational view of the attendance terminal link.
 *
 * Shows whether the terminal is reachable, when the app last polled it, how
 * many people it has marked, and which enrolled people it has never seen.
 * The same screen is where the terminal is set up: address, account, campus
 * and the link between terminal numbers and school records.
 */
final class HikvisionController
{
    public function index(Request $request): void
    {
        Guard::requirePermission('attendance.manage');

        $branchId = BranchContext::id();
        $status = HikvisionDevice::status();
        $saved = HikvisionSettings::saved();
        $branches = Database::read()->query('SELECT id,name FROM branches ORDER BY is_main DESC,name')->fetchAll();
        $unrecognised = [];
        if ($status['configured']) {
            try {
                $unrecognised = HikvisionDevice::unrecognisedNumbers($branchId, (int) $request->input('days', 7));
            } catch (\Throwable) {
                $unrecognised = [];
            }
        }

        View::render('settings/hikvision', [
            'title' => 'Attendance Terminal',
            'user' => Auth::user(),
            'status' => $status,
            'unrecognised' => $unrecognised,
            'branchId' => $branchId,
            'branches' => $branches,
            'saved' => $saved,
            'links' => $this->links($status['branch_id']),
            'agentConfigured' => \App\Services\HikvisionAgent::isConfigured(),
            'serverUrl' => rtrim((string) ($_SERVER['HTTP_HOST'] ?? ''), '/') !== '' ? ((!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off' ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '') . Url::basePath()) : '',
        ]);
    }

    /** Save the terminal connection from the dashboard and redirect back. */
    public function save(Request $request): void
    {
        Guard::requirePermission('attendance.manage');
        $back = Url::to('/settings/hikvision');
        if (!Csrf::verify($request)) {
            Toast::flash('Your session expired. Please try again.', 'error');
            header('Location: ' . $back, true, 419);
            exit;
        }

        $baseUrl = rtrim(trim((string) $request->input('base_url', '')), '/');
        $username = trim((string) $request->input('username', ''));
        $password = (string) $request->input('password', '');
        $branchId = (int) $request->input('branch_id', 0);
        $verifyTls = (string) $request->input('verify_tls', '1') === '1';

        if ($baseUrl === '' || $username === '') {
            Toast::flash('Enter the terminal address and username.', 'error');
            header('Location: ' . $back);
            exit;
        }
        if (!str_starts_with($baseUrl, 'http://') && !str_starts_with($baseUrl, 'https://')) {
            Toast::flash('The terminal address must start with http:// or https://.', 'error');
            header('Location: ' . $back);
            exit;
        }
        if ($branchId <= 0) {
            $branchId = BranchContext::id();
        }
        if ($password === '') {
            // Keep the password already stored (dashboard or .env) unless the
            // administrator types a new one.
            $existing = HikvisionSettings::connection();
            $password = $existing['password'];
        }

        HikvisionSettings::save([
            'base_url' => $baseUrl,
            'username' => $username,
            'password' => $password,
            'branch_id' => $branchId,
            'verify_tls' => $verifyTls,
        ]);
        Toast::flash('Terminal connection saved.');
        header('Location: ' . $back);
        exit;
    }

    /** Check the submitted (or saved) connection without saving it. */
    public function test(Request $request): void
    {
        Guard::requirePermission('attendance.manage');
        $back = Url::to('/settings/hikvision');
        if (!Csrf::verify($request)) {
            Toast::flash('Your session expired. Please try again.', 'error');
            header('Location: ' . $back, true, 419);
            exit;
        }

        $candidate = [
            'base_url' => rtrim(trim((string) $request->input('base_url', '')), '/'),
            'username' => trim((string) $request->input('username', '')),
            'password' => (string) $request->input('password', ''),
            'branch_id' => (int) $request->input('branch_id', 0),
            'verify_tls' => (string) $request->input('verify_tls', '1') === '1',
        ];
        if ($candidate['password'] === '') {
            $candidate['password'] = HikvisionSettings::connection()['password'];
        }
        $result = HikvisionDevice::testConnection($candidate);
        if ($result['ok']) {
            $device = $result['device'] ?? [];
            Toast::flash(sprintf(
                'Terminal reachable: %s %s, firmware %s.',
                $device['model'] ?: 'Hikvision terminal',
                $device['serial'] ? '· ' . $device['serial'] : '',
                $device['firmware'] ?: 'unknown'
            ));
        } else {
            Toast::flash('Connection test failed: ' . ($result['error'] ?? 'unknown error'), 'error');
        }
        header('Location: ' . $back);
        exit;
    }

    /** Run one attendance sync now, from the settings page button. */
    public function sync(Request $request): void
    {
        Guard::requirePermission('attendance.manage');
        if (!Csrf::verify($request)) {
            Toast::flash('Your session expired. Please try again.', 'error');
            header('Location: ' . Url::to('/settings/hikvision'), true, 419);
            exit;
        }

        try {
            $result = HikvisionAttendanceSync::run();
            Toast::flash(sprintf(
                'Sync complete: %d events, %d matched, %d added, %d updated, %d unmatched, %d skipped with no employee number.',
                $result['events'],
                $result['matched'],
                $result['inserted'],
                $result['updated'],
                $result['unmatched'],
                $result['unknown_person'],
            ));
        } catch (\Throwable $error) {
            Toast::flash('Sync failed: ' . $error->getMessage(), 'error');
        }

        header('Location: ' . Url::to('/settings/hikvision'));
        exit;
    }

    /** Link a terminal employee number to a school record. */
    public function link(Request $request): void
    {
        Guard::requirePermission('attendance.manage');
        $back = Url::to('/settings/hikvision') . '#links';
        if (!Csrf::verify($request)) {
            Toast::flash('Your session expired. Please try again.', 'error');
            header('Location: ' . $back, true, 419);
            exit;
        }

        $employeeNo = trim((string) $request->input('employee_no', ''));
        $type = trim((string) $request->input('person_type', ''));
        $schoolId = trim((string) $request->input('school_id', ''));
        $branchId = (int) $request->input('branch_id', 0);
        if ($branchId <= 0) {
            $branchId = HikvisionSettings::connection()['branch_id'];
        }
        if ($employeeNo === '' || $schoolId === '' || !in_array($type, ['student', 'teacher', 'staff'], true)) {
            Toast::flash('Enter a terminal number, choose a type and a school ID.', 'error');
            header('Location: ' . $back);
            exit;
        }

        $table = $type === 'student' ? 'students' : ($type === 'teacher' ? 'teachers' : 'staff');
        $column = $type === 'student' ? 'student_id' : 'employee_id';
        $find = Database::connection()->prepare("SELECT id,name FROM {$table} WHERE {$column}=:id AND branch_id=:branch LIMIT 1");
        $find->execute(['id' => $schoolId, 'branch' => $branchId]);
        $person = $find->fetch();
        if ($person === false) {
            Toast::flash("No {$type} with {$column} '{$schoolId}' in this campus.", 'error');
            header('Location: ' . $back);
            exit;
        }
        $save = Database::connection()->prepare(
            'INSERT INTO hikvision_person_links (branch_id,employee_no,person_type,person_id) VALUES (:branch,:employee,:type,:person) '
            . 'ON DUPLICATE KEY UPDATE person_type=VALUES(person_type),person_id=VALUES(person_id)'
        );
        $save->execute(['branch' => $branchId, 'employee' => $employeeNo, 'type' => $type, 'person' => (int) $person['id']]);
        Toast::flash("Linked terminal number '{$employeeNo}' to {$type} {$schoolId} ({$person['name']}).");
        header('Location: ' . $back);
        exit;
    }

    public function unlink(Request $request): void
    {
        Guard::requirePermission('attendance.manage');
        $back = Url::to('/settings/hikvision') . '#links';
        if (!Csrf::verify($request)) {
            Toast::flash('Your session expired. Please try again.', 'error');
            header('Location: ' . $back, true, 419);
            exit;
        }
        $employeeNo = trim((string) $request->input('employee_no', ''));
        $branchId = (int) $request->input('branch_id', 0);
        if ($employeeNo === '' || $branchId <= 0) {
            Toast::flash('Choose a link to remove.', 'error');
            header('Location: ' . $back);
            exit;
        }
        $delete = Database::connection()->prepare('DELETE FROM hikvision_person_links WHERE branch_id=:branch AND employee_no=:employee');
        $delete->execute(['branch' => $branchId, 'employee' => $employeeNo]);
        Toast::flash("Removed link for terminal number '{$employeeNo}'.");
        header('Location: ' . $back);
        exit;
    }

    /** @return list<array<string, mixed>> */
    private function links(int $branchId): array
    {
        try {
            $statement = Database::connection()->prepare(
                'SELECT l.employee_no,l.person_type,l.person_id,l.branch_id,'
                . 'CASE l.person_type '
                . "WHEN 'student' THEN (SELECT name FROM students WHERE id=l.person_id) "
                . "WHEN 'teacher' THEN (SELECT name FROM teachers WHERE id=l.person_id) "
                . "ELSE (SELECT name FROM staff WHERE id=l.person_id) END AS person_name,"
                . 'CASE l.person_type '
                . "WHEN 'student' THEN (SELECT student_id FROM students WHERE id=l.person_id) "
                . "WHEN 'teacher' THEN (SELECT employee_id FROM teachers WHERE id=l.person_id) "
                . "ELSE (SELECT employee_id FROM staff WHERE id=l.person_id) END AS school_id "
                . 'FROM hikvision_person_links l WHERE l.branch_id=:branch ORDER BY l.person_type,l.employee_no'
            );
            $statement->execute(['branch' => $branchId]);
            return $statement->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }
}
