<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BranchContext;
use App\Core\Guard;
use App\Core\Request;
use App\Core\View;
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
}
