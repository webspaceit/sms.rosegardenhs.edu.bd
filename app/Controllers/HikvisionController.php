<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BranchContext;
use App\Core\Csrf;
use App\Core\Guard;
use App\Core\Request;
use App\Core\Toast;
use App\Core\Url;
use App\Core\View;
use App\Services\HikvisionAttendanceSync;
use App\Services\HikvisionDevice;

/**
 * Operational view of the attendance terminal link.
 *
 * Shows whether the terminal is reachable, when the app last polled it, how
 * many people it has marked, and which enrolled people it has never seen.
 */
final class HikvisionController
{
    public function index(Request $request): void
    {
        Guard::requirePermission('attendance.manage');

        $branchId = BranchContext::id();
        $status = HikvisionDevice::status();

        View::render('settings/hikvision', [
            'title' => 'Attendance Terminal',
            'user' => Auth::user(),
            'status' => $status,
            'unrecognised' => $status['configured']
                ? HikvisionDevice::unrecognisedNumbers($branchId, (int) $request->input('days', 7))
                : [],
            'branchId' => $branchId,
        ]);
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
}
