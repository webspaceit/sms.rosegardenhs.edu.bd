<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BranchContext;
use App\Core\Database;
use App\Core\Request;
use App\Core\Toast;
use App\Core\Url;
use App\Core\View;
use App\Models\DashboardData;

final class DashboardController
{
    public function index(Request $request): void
    {
        if (!Auth::check()) { Toast::flash('Please sign in to continue.', 'error'); header('Location: ' . Url::to('/login')); exit; }

        // A teacher, a student or a parent belongs in their own portal.
        $role = Auth::user()['role'] ?? '';
        if (in_array($role, ['teacher', 'student', 'parent'], true)) {
            header('Location: ' . Url::to('/portal'));
            exit;
        }

        $selectedYearId = (int) (\App\Core\AcademicYearContext::selected()['id'] ?? 0);
        $summary = \App\Core\Cache::remember('dashboard:' . \App\Core\BranchContext::id() . ':' . $selectedYearId . ':' . (int) (Auth::user()['id'] ?? 0), 30, static fn (): array => DashboardData::summary());
        $fields = SchoolSettingController::groups()['dashboard_text']['fields'];
        $dashboardText = array_map(static fn (array $field): string => (string) $field['default'], $fields);
        $query = Database::connection()->prepare('SELECT `key`, value FROM school_settings WHERE branch_id = :branch ORDER BY id ASC');
        $query->execute(['branch' => BranchContext::id()]);
        foreach ($query->fetchAll() as $setting) {
            if (array_key_exists($setting['key'], $dashboardText)) $dashboardText[$setting['key']] = (string) $setting['value'];
        }
        $user = Auth::user();
        $nameQuery = Database::connection()->prepare('SELECT name FROM users WHERE id = :id LIMIT 1');
        $nameQuery->execute(['id' => (int) $user['id']]);
        $currentName = $nameQuery->fetchColumn();
        if (is_string($currentName) && trim($currentName) !== '') $user['name'] = $currentName;
        View::render('dashboard/index', ['title' => trim($dashboardText['dashboard_browser_title']) ?: 'Dashboard', 'user' => $user, 'dashboardText' => $dashboardText] + $summary);
    }
}
