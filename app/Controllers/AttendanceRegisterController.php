<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BranchContext;
use App\Core\Database;
use App\Core\Guard;
use App\Core\Request;
use App\Core\TeacherAttendancePolicy;
use App\Core\View;
use App\Models\Catalogue;
use DateTimeImmutable;

/**
 * The monthly attendance register.
 *
 * One sheet for a class and a month: every student down the side, every school
 * day across the top, and the attendance percentage of each student at the
 * end.
 */
final class AttendanceRegisterController
{
    public function report(Request $request): void
    {
        Guard::requirePermission('attendance.manage');
        $date = trim((string) $request->input('date', date('Y-m-d')));
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date || $date > date('Y-m-d')) $date = date('Y-m-d');

        $branch = BranchContext::id();
        $sql = 'SELECT s.student_id,s.name,s.roll_no,c.name AS class_name,sec.name AS section_name,'
            . "COALESCE(a.status,'absent') AS status,a.check_in,a.check_out "
            . 'FROM students s JOIN classes c ON c.id=s.class_id AND c.branch_id=s.branch_id '
            . 'JOIN sections sec ON sec.id=s.section_id AND sec.branch_id=s.branch_id '
            . 'LEFT JOIN attendances a ON a.student_id=s.id AND a.branch_id=s.branch_id AND a.date=:date '
            . 'WHERE s.branch_id=:branch AND s.status=\'active\'';
        $bindings = ['date' => $date, 'branch' => $branch];
        foreach (['class_id' => 's.class_id', 'section_id' => 's.section_id', 'shift' => 's.shift'] as $filter => $column) {
            $value = trim((string) $request->input($filter, ''));
            if ($value === '') continue;
            if (in_array($filter, ['class_id', 'section_id'], true) && filter_var($value, FILTER_VALIDATE_INT) === false) continue;
            if ($filter === 'shift' && !in_array($value, ['Morning', 'Day'], true)) continue;
            $sql .= ' AND ' . $column . '=:' . $filter;
            $bindings[$filter] = $filter === 'shift' ? $value : (int) $value;
        }
        $status = trim((string) $request->input('status', ''));
        if (in_array($status, ['present', 'late', 'absent', 'half_day', 'leave'], true)) {
            $sql .= " AND COALESCE(a.status,'absent')=:status";
            $bindings['status'] = $status;
        }
        $sql .= ' ORDER BY c.numeric_level,sec.name,s.roll_no,s.name';
        $statement = Database::read()->prepare($sql);
        $statement->execute($bindings);

        $settingsStatement = Database::read()->prepare('SELECT `key`,value FROM school_settings WHERE branch_id=:branch');
        $settingsStatement->execute(['branch' => $branch]);
        $schoolSettings = [];
        foreach ($settingsStatement->fetchAll() as $setting) $schoolSettings[(string) $setting['key']] = (string) $setting['value'];

        View::render('attendance/teacher-report', [
            'layout' => 'none',
            'title' => 'Student attendance report',
            'user' => Auth::user(),
            'personLabel' => 'Student',
            'nameHeader' => 'Student Name',
            'date' => $date,
            'records' => $statement->fetchAll(),
            'rules' => TeacherAttendancePolicy::load($branch),
            'schoolSettings' => $schoolSettings,
            'studentReport' => true,
        ]);
    }

    public function index(Request $request): void
    {
        Guard::requirePermission('attendance.manage');

        $classId = (int) $request->input('class_id', 0);
        $sectionId = (int) $request->input('section_id', 0);
        $month = (string) $request->input('month', date('Y-m'));

        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = date('Y-m');
        }

        [$students, $marks] = $this->sheet($classId, $sectionId, $month);
        $days = $this->daysInMonth($month);

        View::render('attendance/register', [
            'title' => 'Attendance register',
            'user' => Auth::user(),
            'classes' => Catalogue::classes(),
            'sections' => Catalogue::sections(),
            'classId' => $classId,
            'sectionId' => $sectionId,
            'month' => $month,
            'days' => $days,
            'students' => $students,
            'marks' => $marks,
        ]);
    }

    /**
     * The students of the class and the marks recorded against each day.
     *
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, array<int, string>>}
     */
    private function sheet(int $classId, int $sectionId, string $month): array
    {
        if ($classId <= 0) {
            return [[], []];
        }

        $sql = 'SELECT id, student_id, name, roll_no FROM students WHERE class_id = :class_id AND branch_id=:branch';
        $bindings = ['class_id' => $classId, 'branch' => BranchContext::id()];
        if ($sectionId > 0) {
            $sql .= ' AND section_id = :section_id';
            $bindings['section_id'] = $sectionId;
        }
        $sql .= ' ORDER BY roll_no';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($bindings);
        $students = $statement->fetchAll();

        if ($students === []) {
            return [[], []];
        }

        $ids = array_map(static fn (array $row): int => (int) $row['id'], $students);
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));

        $marks = Database::connection()->prepare(
            'SELECT student_id, date, status FROM attendances'
            . ' WHERE branch_id=? AND student_id IN (' . $placeholders . ') AND DATE_FORMAT(date, "%Y-%m") = ?'
        );
        $marks->execute(array_merge([BranchContext::id()], $ids, [$month]));

        $byStudent = [];
        foreach ($marks->fetchAll() as $row) {
            $byStudent[(int) $row['student_id']][(int) substr((string) $row['date'], 8, 2)] = (string) $row['status'];
        }

        return [$students, $byStudent];
    }

    /**
     * The weekdays of a month, so the sheet only asks about school days.
     *
     * @return array<int, bool>
     */
    private function daysInMonth(string $month): array
    {
        $first = new \DateTimeImmutable($month . '-01');
        $days = [];
        $cursor = $first;

        while ($cursor->format('Y-m') === $month) {
            $weekday = (int) $cursor->format('N');
            $days[(int) $cursor->format('j')] = $weekday <= 5;
            $cursor = $cursor->modify('+1 day');
        }

        return $days;
    }
}
