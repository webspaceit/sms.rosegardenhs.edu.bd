<?php
/**
 * Generic module listing.
 *
 * @var array<string, mixed> $module
 * @var array<int, array<string, mixed>> $records
 */
use App\Core\Url;
use App\Core\View;
use App\Core\Csrf;

$columns = $module['columns'] ?? [];
$hasSerialColumn = count(array_filter($columns, static fn (array $column): bool => ($column['format'] ?? '') === 'serial' || in_array(strtolower(trim((string) ($column['label'] ?? ''))), ['sl', 'sl.', 's.l.', 'serial', 'serial no.', 'no.', '#'], true))) > 0;
if (!$hasSerialColumn) {
    array_unshift($columns, ['name' => '__generated_serial', 'label' => 'Sl.', 'format' => 'serial']);
}
$searchable = ($module['search'] ?? []) !== [];
$filters = $filters ?? [];
$selectedFilters = $selectedFilters ?? [];
$perPageOptions = $perPageOptions ?? [];
$canSearch = $searchable || $filters !== [] || $perPageOptions !== [];
$hasActiveFilters = $selectedFilters !== [];
$hasCustomPerPage = $perPageOptions !== [] && $perPage !== (int) ($module['perPage'] ?? 25);
$selectableRows = !empty($module['selectableRows']);
$bulkDeleteEnabled = !empty($module['bulkDelete']);
$compactActions = !empty($module['compactActions']);
$teacherWidthTable = ($module['tableClass'] ?? '') === 'teacher-data-width';
$studentAttendanceListing = ($module['route'] ?? '') === '/student-attendances';
$headerActionUrl = (string) ($module['headerAction']['url'] ?? '');
if ($studentAttendanceListing && $headerActionUrl !== '') {
    $reportQuery = ['date' => $selectedFilters['attendance_date'] ?? date('Y-m-d')];
    foreach (['class_id', 'section_id', 'shift', 'status'] as $reportFilter) {
        if (isset($selectedFilters[$reportFilter])) $reportQuery[$reportFilter] = $selectedFilters[$reportFilter];
    }
    $headerActionUrl .= '?' . http_build_query($reportQuery);
}
$bulkDeleteFormId = 'bulk-delete-' . trim(str_replace('/', '-', (string) ($module['route'] ?? 'records')), '-');
$sortableColumns = $sortableColumns ?? [];
$sort = $sort ?? '';
$sortDirection = $sortDirection ?? 'asc';
$formatAttendanceTime = static function (mixed $value): string {
    $raw = trim((string) ($value ?? ''));
    if ($raw === '') {
        return '';
    }
    $parsed = DateTimeImmutable::createFromFormat('!H:i:s', strlen($raw) === 5 ? $raw . ':00' : $raw);
    if ($parsed === false) {
        $parsed = DateTimeImmutable::createFromFormat('!H:i', $raw);
    }
    return $parsed instanceof DateTimeImmutable ? $parsed->format('g:i:s A') : $raw;
};
?>
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-3xl font-semibold"><?= View::escape($module['title']) ?></h1>
        <p class="mt-1 text-sm text-white"><?= View::escape($module['indexDescription'] ?? ((int) $total . ' record' . ($total === 1 ? '' : 's') . ' in total')) ?></p>
    </div>
    <div class="flex flex-wrap gap-2"><?php if (!empty($module['secondaryHeaderAction'])): ?><a href="<?= Url::to($module['secondaryHeaderAction']['url']) ?>" class="form-action-button"><?= View::escape($module['secondaryHeaderAction']['label']) ?></a><?php endif; ?><?php if (!empty($module['headerAction'])): ?><a href="<?= Url::to($headerActionUrl) ?>"<?= $studentAttendanceListing ? ' target="_blank" rel="noopener"' : '' ?> class="rounded-lg border border-green-100/20 px-4 py-2.5 text-sm"><?= View::escape($module['headerAction']['label']) ?></a><?php endif; ?><?php if (empty($module['hideCreate'])): ?><a href="<?= Url::to($module['route'] . '/new') ?>" class="form-action-button"><?= View::escape($module['createLabel'] ?? ('New ' . $module['singular'])) ?></a><?php endif; ?></div>
</div>

<?php if (isset($teacherRegister) && is_array($teacherRegister)): ?>
<?php $activeRegister = 'teachers'; require BASE_PATH . '/resources/views/attendance/register-tabs.php'; ?>
<?php
$teacherRules = is_array($teacherAttendanceRules ?? null) ? $teacherAttendanceRules : \App\Core\TeacherAttendancePolicy::DEFAULTS;
$teacherStart = DateTimeImmutable::createFromFormat('!H:i', (string) ($teacherRules['teacher_attendance_start'] ?? '09:00')) ?: new DateTimeImmutable('today 09:00');
$teacherEnd = DateTimeImmutable::createFromFormat('!H:i', (string) ($teacherRules['teacher_attendance_end'] ?? '16:00')) ?: new DateTimeImmutable('today 16:00');
$lateCutoffSeconds = ((int) $teacherStart->format('G') * 3600) + ((int) $teacherStart->format('i') * 60) + ((int) ($teacherRules['teacher_attendance_grace'] ?? 10) * 60);
$lateCutoffLabel = $teacherStart->modify('+' . (int) ($teacherRules['teacher_attendance_grace'] ?? 10) . ' minutes')->format('g:i A');
?>
<section class="mt-6 overflow-hidden rounded-2xl border border-green-900/60 bg-[#0b3425]/80" data-teacher-register data-start-seconds="<?= ((int) $teacherStart->format('G') * 3600) + ((int) $teacherStart->format('i') * 60) ?>" data-end-seconds="<?= ((int) $teacherEnd->format('G') * 3600) + ((int) $teacherEnd->format('i') * 60) ?>" data-late-cutoff-seconds="<?= $lateCutoffSeconds ?>" data-half-day-minutes="<?= (int) ($teacherRules['teacher_attendance_half_minutes'] ?? 240) ?>">
    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-green-900/60 px-5 py-4">
        <div><h2 class="text-xl font-semibold">Teacher attendance register</h2><p class="mt-1 text-sm text-green-50/60">Check-in after <?= View::escape($lateCutoffLabel) ?> is marked Late automatically. Leave Manual status unchecked to use the configured rules.</p><a href="<?= Url::to('/leave-requests') ?>" class="mt-2 inline-block text-sm font-semibold text-emerald-200 underline">Teacher leave requests</a> <a href="<?= Url::to('/teacher-attendances/history') ?>" class="ml-3 inline-block text-sm font-semibold text-emerald-200 underline">Attendance logs</a> <a href="<?= Url::to('/settings/school#teacher-attendance-rules') ?>" class="ml-3 inline-block text-sm font-semibold text-emerald-200 underline">Attendance rules</a></div>
        <form method="get" action="<?= Url::to('/teacher-attendances') ?>" class="flex flex-wrap items-end gap-2">
            <label class="text-xs text-green-50/65">Attendance date<input type="date" name="register_date" value="<?= View::escape($teacherRegister['date']) ?>" max="<?= View::escape(date('Y-m-d')) ?>" class="mt-1 block rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2 text-sm"></label>
            <button class="rounded-lg border border-green-100/20 px-3 py-2 text-sm">Load register</button>
        </form>
        <a href="<?= Url::to('/teacher-attendances/report?date=' . rawurlencode($teacherRegister['date'])) ?>" target="_blank" rel="noopener" class="form-action-button">PDF report</a>
    </div>
    <?php if ($teacherRegister['teachers'] === []): ?>
        <p class="p-6 text-center text-sm text-green-50/60">No teachers are registered in this campus yet.</p>
    <?php else: ?>
    <form method="post" action="<?= Url::to('/teacher-attendances/register') ?>" class="p-4 sm:p-5">
        <?= Csrf::field() ?>
        <input type="hidden" name="date" value="<?= View::escape($teacherRegister['date']) ?>">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <label class="min-w-[220px] flex-1"><span class="sr-only">Search teacher register</span><input id="teacher-register-search" type="search" placeholder="Search employee ID, name, or designation" class="w-full rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2 text-sm"></label>
            <span class="text-xs text-green-50/55"><?= count($teacherRegister['teachers']) ?> teachers in register · blank status leaves a record unchanged</span>
        </div>
        <div class="max-h-[68vh] overflow-auto rounded-xl border border-green-900/60">
            <table class="w-full min-w-[1250px] text-left text-sm">
                <thead class="sticky top-0 z-10 bg-emerald-700/95 text-xs uppercase tracking-wide text-green-50"><tr><th class="px-3 py-2.5">Sl.</th><th class="px-3 py-2.5">Emp. ID</th><th class="px-3 py-2.5">Teacher Name</th><th class="px-3 py-2.5">Designation</th><th class="px-3 py-2.5">In Time</th><th class="px-3 py-2.5">Check in</th><th class="px-3 py-2.5">Out Time</th><th class="px-3 py-2.5">Check Out</th><th class="px-3 py-2.5">Late Entry</th><th class="px-3 py-2.5">Status</th><th class="px-3 py-2.5">Over Time</th></tr></thead>
                <tbody id="teacher-register-rows" class="divide-y divide-green-900/60">
                <?php foreach ($teacherRegister['teachers'] as $index => $teacher): ?>
                    <tr data-teacher-row data-search="<?= View::escape(mb_strtolower($teacher['employee_id'] . ' ' . $teacher['name'] . ' ' . ($teacher['designation'] ?? ''))) ?>">
                        <td class="px-3 py-2.5 text-green-50/55"><?= $index + 1 ?></td>
                        <td class="px-3 py-2.5 font-mono text-xs text-teal-100"><?= View::escape($teacher['employee_id']) ?></td>
                        <td class="px-3 py-2.5 font-medium"><?= View::escape($teacher['name']) ?></td>
                        <td class="px-3 py-2.5"><?= View::escape($teacher['designation'] ?: '—') ?></td>
                        <td class="px-3 py-2.5 whitespace-nowrap text-green-50/70"><?= View::escape($teacherStart->format('g:i A')) ?></td>
                        <?php $timeRaw = trim((string) ($teacher['check_in'] ?? '')); $timeDisplay = $formatAttendanceTime($timeRaw); ?>
                        <td class="px-3 py-2.5"><input type="text" name="check_in[<?= (int) $teacher['id'] ?>]" value="<?= View::escape($timeDisplay) ?>" placeholder="hh:mm:ss AM/PM" autocomplete="off" inputmode="text" aria-label="Check in for <?= View::escape($teacher['name']) ?>" data-attendance-time data-attendance-kind="check_in" data-time24="<?= View::escape($timeRaw) ?>" class="w-[132px] rounded-lg border border-green-800/80 bg-[#062f2d] px-2 py-2 text-sm tabular-nums"></td>
                        <td class="px-3 py-2.5 whitespace-nowrap text-green-50/70"><?= View::escape($teacherEnd->format('g:i A')) ?></td>
                        <?php $timeRaw = trim((string) ($teacher['check_out'] ?? '')); $timeDisplay = $formatAttendanceTime($timeRaw); ?>
                        <td class="px-3 py-2.5"><input type="text" name="check_out[<?= (int) $teacher['id'] ?>]" value="<?= View::escape($timeDisplay) ?>" placeholder="hh:mm:ss AM/PM" autocomplete="off" inputmode="text" aria-label="Check out for <?= View::escape($teacher['name']) ?>" data-attendance-time data-attendance-kind="check_out" data-time24="<?= View::escape($timeRaw) ?>" class="w-[132px] rounded-lg border border-green-800/80 bg-[#062f2d] px-2 py-2 text-sm tabular-nums"></td>
                        <td class="px-3 py-2.5 font-medium tabular-nums text-amber-100" data-late-time>—</td>
                        <td class="px-3 py-2.5"><select data-teacher-status name="statuses[<?= (int) $teacher['id'] ?>]" class="w-full min-w-[120px] rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2 text-sm"><?php foreach (['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late', 'half_day' => 'Half day', 'leave' => 'Leave'] as $statusValue => $statusLabel): ?><option value="<?= $statusValue ?>"<?= (($teacher['status'] ?? 'absent') === $statusValue) ? ' selected' : '' ?>><?= $statusLabel ?></option><?php endforeach; ?></select><label class="mt-1 flex items-center gap-1 whitespace-nowrap text-xs"><input type="checkbox" data-manual-status name="manual_status[<?= (int) $teacher['id'] ?>]" value="1"> Manual status</label></td>
                        <td class="px-3 py-2.5 font-medium tabular-nums text-sky-100" data-overtime>—</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="mt-4 flex justify-end"><button class="form-action-button">Save teacher attendance</button></div>
    </form>
    <script>
    (() => {
        const register = document.querySelector('[data-teacher-register]');
        const schoolStart = Number(register?.dataset.startSeconds ?? 32400);
        const schoolEnd = Number(register?.dataset.endSeconds ?? 57600);
        const lateCutoff = Number(register?.dataset.lateCutoffSeconds ?? 33000);
        const halfDaySeconds = Number(register?.dataset.halfDayMinutes ?? 240) * 60;
        const search = document.getElementById('teacher-register-search');
        search?.addEventListener('input', () => {
            const query = search.value.trim().toLocaleLowerCase();
            document.querySelectorAll('[data-teacher-row]').forEach(row => { row.hidden = query !== '' && !row.dataset.search.includes(query); });
        });
        document.querySelectorAll('[data-teacher-status]').forEach(select => {
            select.addEventListener('change', () => {
                const row = select.closest('tr');
                const override = row?.querySelector('[data-manual-status]');
                if (override) override.checked = true;
                if (row) updateAutomaticStatus(row);
            });
        });
        const formatAttendanceTime = input => {
            const raw = input.value.trim();
            if (raw === '') { input.value = ''; input.dataset.time24 = ''; input.setCustomValidity(''); return; }
            const match = raw.match(/^(\d{1,2}):(\d{2})(?::(\d{2}))?\s*([AP]M)?$/i);
            if (!match) { input.setCustomValidity('Enter a time like 06:45:07 PM'); return; }
            let hour = Number(match[1]);
            const minute = Number(match[2]);
            const second = Number(match[3] ?? 0);
            let period = (match[4] ?? '').toUpperCase();
            if (minute > 59 || second > 59) { input.setCustomValidity('Enter a valid time'); return; }
            if (period === '') {
                period = hour >= 12 ? 'PM' : 'AM';
            } else if (hour < 1 || hour > 12) {
                input.setCustomValidity('Hour must be between 1 and 12'); return;
            }
            const hour24 = (hour % 12) + (period === 'PM' ? 12 : 0);
            input.dataset.time24 = `${String(hour24).padStart(2, '0')}:${String(minute).padStart(2, '0')}:${String(second).padStart(2, '0')}`;
            input.value = `${hour}:${String(minute).padStart(2, '0')}:${String(second).padStart(2, '0')} ${period}`;
            input.setCustomValidity('');
        };
        const timeSeconds = value => {
            const match = String(value ?? '').match(/^(\d{2}):(\d{2}):(\d{2})$/);
            return match ? Number(match[1]) * 3600 + Number(match[2]) * 60 + Number(match[3]) : null;
        };
        const updateAutomaticStatus = row => {
            const checkIn = row.querySelector('[data-attendance-kind="check_in"]');
            const checkOut = row.querySelector('[data-attendance-kind="check_out"]');
            const inSeconds = timeSeconds(checkIn?.dataset.time24);
            const lateTime = row.querySelector('[data-late-time]');
            const overtime = row.querySelector('[data-overtime]');
            const manual = row.querySelector('[data-manual-status]')?.checked ?? false;
            const select = row.querySelector('[data-teacher-status]');
            if (inSeconds === null) {
                if (lateTime) lateTime.textContent = '—';
                if (overtime) overtime.textContent = '—';
                return;
            }
            const outSeconds = timeSeconds(checkOut?.dataset.time24);
            let status = inSeconds > lateCutoff ? 'late' : 'present';
            if (outSeconds !== null && outSeconds >= inSeconds && outSeconds - inSeconds < halfDaySeconds) status = 'half_day';
            if (!manual && select) select.value = status;
            const effectiveStatus = select?.value ?? status;
            const lateBySeconds = inSeconds - schoolStart;
            if (lateTime) lateTime.textContent = effectiveStatus === 'late' && lateBySeconds > 0
                ? `${Math.floor(lateBySeconds / 60)} min${lateBySeconds % 60 ? ` ${lateBySeconds % 60} sec` : ''}`
                : '—';
            const overtimeSeconds = outSeconds !== null && outSeconds >= inSeconds ? outSeconds - schoolEnd : 0;
            if (overtime) overtime.textContent = overtimeSeconds > 0
                ? `${Math.floor(overtimeSeconds / 60)} min${overtimeSeconds % 60 ? ` ${overtimeSeconds % 60} sec` : ''}`
                : '—';
        };
        document.querySelectorAll('[data-attendance-time]').forEach(input => {
            const refresh = () => { formatAttendanceTime(input); updateAutomaticStatus(input.closest('[data-teacher-row]')); };
            input.addEventListener('blur', refresh);
            input.addEventListener('change', refresh);
        });
        document.querySelectorAll('[data-manual-status]').forEach(input => {
            input.addEventListener('change', () => updateAutomaticStatus(input.closest('[data-teacher-row]')));
        });
        document.querySelectorAll('[data-teacher-row]').forEach(updateAutomaticStatus);
    })();
    </script>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if (isset($teacherSummary) && is_array($teacherSummary)): ?>
<details class="mt-6 overflow-hidden rounded-2xl border border-green-900/60 bg-[#0b3425]/80">
    <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 px-5 py-4"><span class="font-semibold">Monthly attendance summary</span><span class="text-xs text-emerald-200">Open monthly summary</span></summary>
    <div class="border-t border-green-900/60">
    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-green-900/60 px-5 py-4">
        <div><h2 class="text-xl font-semibold">Monthly attendance summary</h2><p class="mt-1 text-sm text-green-50/60">Counts use saved daily attendance records. Attendance rate is present, late, and half-day records divided by recorded days.</p></div>
        <form method="get" action="<?= Url::to('/teacher-attendances') ?>" class="flex flex-wrap items-end gap-2">
            <input type="hidden" name="register_date" value="<?= View::escape($teacherRegister['date'] ?? date('Y-m-d')) ?>">
            <label class="text-xs text-green-50/65">Summary month<input type="month" name="summary_month" value="<?= View::escape($teacherSummary['month']) ?>" class="mt-1 block rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2 text-sm"></label>
            <button class="rounded-lg border border-green-100/20 px-3 py-2 text-sm">Show month</button>
        </form>
    </div>
    <?php if ($teacherSummary['teachers'] === []): ?>
        <p class="p-6 text-center text-sm text-green-50/60">No teachers are registered in this campus yet.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[900px] text-left text-sm">
            <thead class="bg-emerald-700/80 text-xs uppercase tracking-wide text-green-50"><tr><th class="px-3 py-3">Employee ID</th><th class="px-3 py-3">Teacher</th><th class="px-3 py-3">Recorded days</th><th class="px-3 py-3">Present</th><th class="px-3 py-3">Late</th><th class="px-3 py-3">Half day</th><th class="px-3 py-3">Absent</th><th class="px-3 py-3">Leave</th><th class="px-3 py-3">Attendance rate</th></tr></thead>
            <tbody class="divide-y divide-green-900/60">
            <?php foreach ($teacherSummary['teachers'] as $teacher): ?>
                <tr>
                    <td class="px-3 py-3 font-mono text-xs text-teal-100"><?= View::escape($teacher['employee_id'] ?? '—') ?></td>
                    <td class="px-3 py-3 font-medium"><?= View::escape($teacher['name']) ?></td>
                    <td class="px-3 py-3"><?= (int) $teacher['days_recorded'] ?></td>
                    <td class="px-3 py-3"><?= (int) $teacher['present_days'] ?></td>
                    <td class="px-3 py-3"><?= (int) $teacher['late_days'] ?></td>
                    <td class="px-3 py-3"><?= (int) $teacher['half_day_days'] ?></td>
                    <td class="px-3 py-3"><?= (int) $teacher['absent_days'] ?></td>
                    <td class="px-3 py-3"><?= (int) $teacher['leave_days'] ?></td>
                    <td class="px-3 py-3 font-semibold text-emerald-200"><?= number_format((float) $teacher['attendance_rate'], 1) ?>%</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
    <div class="border-t border-green-900/60 px-5 py-3"><a href="<?= Url::to('/teacher-attendances/history') ?>" class="text-sm font-semibold text-emerald-200 underline">Open detailed attendance logs</a></div>
    </div>
</details>
<?php endif; ?>

<?php if (isset($staffRegister) && is_array($staffRegister)): ?>
<?php $activeRegister = 'staff'; require BASE_PATH . '/resources/views/attendance/register-tabs.php'; ?>
<?php
$staffRules = is_array($staffAttendanceRules ?? null) ? $staffAttendanceRules : \App\Core\TeacherAttendancePolicy::DEFAULTS;
$staffStart = DateTimeImmutable::createFromFormat('!H:i', (string) ($staffRules['teacher_attendance_start'] ?? '09:00')) ?: new DateTimeImmutable('today 09:00');
$staffEnd = DateTimeImmutable::createFromFormat('!H:i', (string) ($staffRules['teacher_attendance_end'] ?? '16:00')) ?: new DateTimeImmutable('today 16:00');
$staffLateCutoffSeconds = ((int) $staffStart->format('G') * 3600) + ((int) $staffStart->format('i') * 60) + ((int) ($staffRules['teacher_attendance_grace'] ?? 10) * 60);
$staffLateCutoffLabel = $staffStart->modify('+' . (int) ($staffRules['teacher_attendance_grace'] ?? 10) . ' minutes')->format('g:i A');
?>
<section class="mt-6 overflow-hidden rounded-2xl border border-green-900/60 bg-[#0b3425]/80" data-staff-register data-start-seconds="<?= ((int) $staffStart->format('G') * 3600) + ((int) $staffStart->format('i') * 60) ?>" data-end-seconds="<?= ((int) $staffEnd->format('G') * 3600) + ((int) $staffEnd->format('i') * 60) ?>" data-late-cutoff-seconds="<?= $staffLateCutoffSeconds ?>" data-half-day-minutes="<?= (int) ($staffRules['teacher_attendance_half_minutes'] ?? 240) ?>">
    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-green-900/60 px-5 py-4">
        <div><h2 class="text-xl font-semibold">Staff attendance register</h2><p class="mt-1 text-sm text-green-50/60">Check-in after <?= View::escape($staffLateCutoffLabel) ?> is marked Late automatically. Leave Manual status unchecked to use the configured rules.</p><a href="<?= Url::to('/staff-leave-requests') ?>" class="mt-2 inline-block text-sm font-semibold text-emerald-200 underline">Staff leave requests</a> <a href="<?= Url::to('/staff-attendances/history') ?>" class="ml-3 inline-block text-sm font-semibold text-emerald-200 underline">Attendance logs</a> <a href="<?= Url::to('/settings/school#staff-attendance-rules') ?>" class="ml-3 inline-block text-sm font-semibold text-emerald-200 underline">Attendance rules</a></div>
        <form method="get" action="<?= Url::to('/staff-attendances') ?>" class="flex flex-wrap items-end gap-2">
            <label class="text-xs text-green-50/65">Attendance date<input type="date" name="register_date" value="<?= View::escape($staffRegister['date']) ?>" max="<?= View::escape(date('Y-m-d')) ?>" class="mt-1 block rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2 text-sm"></label>
            <button class="rounded-lg border border-green-100/20 px-3 py-2 text-sm">Load register</button>
        </form>
        <a href="<?= Url::to('/staff-attendances/report?date=' . rawurlencode($staffRegister['date'])) ?>" target="_blank" rel="noopener" class="form-action-button">PDF report</a>
    </div>
    <?php if ($staffRegister['staff'] === []): ?>
        <p class="p-6 text-center text-sm text-green-50/60">No staff are registered in this campus yet.</p>
    <?php else: ?>
    <form method="post" action="<?= Url::to('/staff-attendances/register') ?>" class="p-4 sm:p-5">
        <?= Csrf::field() ?>
        <input type="hidden" name="date" value="<?= View::escape($staffRegister['date']) ?>">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <label class="min-w-[220px] flex-1"><span class="sr-only">Search staff register</span><input id="staff-register-search" type="search" placeholder="Search employee ID, name, or designation" class="w-full rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2 text-sm"></label>
            <span class="text-xs text-green-50/55"><?= count($staffRegister['staff']) ?> staff in register · blank status leaves a record unchanged</span>
        </div>
        <div class="overflow-x-auto rounded-xl border border-green-900/60">
            <table class="w-full min-w-[1250px] text-left text-sm">
                <thead class="sticky top-0 z-10 bg-emerald-700/95 text-xs uppercase tracking-wide text-green-50"><tr><th class="px-3 py-2.5">Sl.</th><th class="px-3 py-2.5">Emp. ID</th><th class="px-3 py-2.5">Staff Name</th><th class="px-3 py-2.5">Designation</th><th class="px-3 py-2.5">In Time</th><th class="px-3 py-2.5">Check in</th><th class="px-3 py-2.5">Out Time</th><th class="px-3 py-2.5">Check Out</th><th class="px-3 py-2.5">Late Entry</th><th class="px-3 py-2.5">Status</th><th class="px-3 py-2.5">Over Time</th></tr></thead>
                <tbody id="staff-register-rows" class="divide-y divide-green-900/60">
                <?php foreach ($staffRegister['staff'] as $index => $staff): ?>
                    <tr data-staff-row data-search="<?= View::escape(mb_strtolower($staff['employee_id'] . ' ' . $staff['name'] . ' ' . ($staff['designation'] ?? ''))) ?>">
                        <td class="px-3 py-2.5 text-green-50/55"><?= $index + 1 ?></td>
                        <td class="px-3 py-2.5 font-mono text-xs text-teal-100"><?= View::escape($staff['employee_id']) ?></td>
                        <td class="px-3 py-2.5 font-medium"><?= View::escape($staff['name']) ?></td>
                        <td class="px-3 py-2.5"><?= View::escape($staff['designation'] ?: '—') ?></td>
                        <td class="px-3 py-2.5 whitespace-nowrap text-green-50/70"><?= View::escape($staffStart->format('g:i A')) ?></td>
                        <td class="px-3 py-2.5"><input type="time" step="1" data-staff-attendance-kind="check_in" name="check_in[<?= (int) $staff['id'] ?>]" value="<?= View::escape((string) ($staff['check_in'] ?? '')) ?>" aria-label="Check in for <?= View::escape($staff['name']) ?>" class="rounded-lg border border-green-800/80 bg-[#062f2d] px-2 py-2 text-sm"></td>
                        <td class="px-3 py-2.5 whitespace-nowrap text-green-50/70"><?= View::escape($staffEnd->format('g:i A')) ?></td>
                        <td class="px-3 py-2.5"><input type="time" step="1" data-staff-attendance-kind="check_out" name="check_out[<?= (int) $staff['id'] ?>]" value="<?= View::escape((string) ($staff['check_out'] ?? '')) ?>" aria-label="Check out for <?= View::escape($staff['name']) ?>" class="rounded-lg border border-green-800/80 bg-[#062f2d] px-2 py-2 text-sm"></td>
                        <td class="px-3 py-2.5 font-medium tabular-nums text-amber-100" data-staff-late-time>—</td>
                        <td class="px-3 py-2.5"><select data-staff-status name="statuses[<?= (int) $staff['id'] ?>]" class="w-full min-w-[120px] rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2 text-sm"><?php foreach (['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late', 'half_day' => 'Half day', 'leave' => 'Leave'] as $statusValue => $statusLabel): ?><option value="<?= $statusValue ?>"<?= (($staff['status'] ?? 'absent') === $statusValue) ? ' selected' : '' ?>><?= $statusLabel ?></option><?php endforeach; ?></select><label class="mt-1 flex items-center gap-1 whitespace-nowrap text-xs"><input type="checkbox" data-staff-manual name="manual_status[<?= (int) $staff['id'] ?>]" value="1"> Manual status</label></td>
                        <td class="px-3 py-2.5 font-medium tabular-nums text-sky-100" data-staff-overtime>—</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="mt-4 flex justify-end"><button class="form-action-button">Save staff attendance</button></div>
    </form>
    <script>
    (() => {
        const register = document.querySelector('[data-staff-register]');
        const schoolStart = Number(register?.dataset.startSeconds ?? 32400);
        const schoolEnd = Number(register?.dataset.endSeconds ?? 57600);
        const lateCutoff = Number(register?.dataset.lateCutoffSeconds ?? 33000);
        const halfDaySeconds = Number(register?.dataset.halfDayMinutes ?? 240) * 60;
        const search = document.getElementById('staff-register-search');
        search?.addEventListener('input', () => {
            const query = search.value.trim().toLocaleLowerCase();
            document.querySelectorAll('[data-staff-row]').forEach(row => { row.hidden = query !== '' && !row.dataset.search.includes(query); });
        });
        const timeSeconds = value => {
            const match = String(value ?? '').match(/^(\d{2}):(\d{2})(?::(\d{2}))?$/);
            return match ? Number(match[1]) * 3600 + Number(match[2]) * 60 + Number(match[3] ?? 0) : null;
        };
        const updateAutomaticStatus = row => {
            const checkIn = row.querySelector('[data-staff-attendance-kind="check_in"]');
            const checkOut = row.querySelector('[data-staff-attendance-kind="check_out"]');
            const inSeconds = timeSeconds(checkIn?.value);
            const lateTime = row.querySelector('[data-staff-late-time]');
            const overtime = row.querySelector('[data-staff-overtime]');
            const manual = row.querySelector('[data-staff-manual]')?.checked ?? false;
            const select = row.querySelector('[data-staff-status]');
            if (inSeconds === null) {
                if (lateTime) lateTime.textContent = '—';
                if (overtime) overtime.textContent = '—';
                return;
            }
            const outSeconds = timeSeconds(checkOut?.value);
            let status = inSeconds > lateCutoff ? 'late' : 'present';
            if (outSeconds !== null && outSeconds >= inSeconds && outSeconds - inSeconds < halfDaySeconds) status = 'half_day';
            if (!manual && select) select.value = status;
            const effectiveStatus = select?.value ?? status;
            const lateBySeconds = inSeconds - schoolStart;
            if (lateTime) lateTime.textContent = effectiveStatus === 'late' && lateBySeconds > 0
                ? `${Math.floor(lateBySeconds / 60)} min${lateBySeconds % 60 ? ` ${lateBySeconds % 60} sec` : ''}`
                : '—';
            const overtimeSeconds = outSeconds !== null && outSeconds >= inSeconds ? outSeconds - schoolEnd : 0;
            if (overtime) overtime.textContent = overtimeSeconds > 0
                ? `${Math.floor(overtimeSeconds / 60)} min${overtimeSeconds % 60 ? ` ${overtimeSeconds % 60} sec` : ''}`
                : '—';
        };
        document.querySelectorAll('[data-staff-attendance-kind]').forEach(input => {
            input.addEventListener('input', () => updateAutomaticStatus(input.closest('[data-staff-row]')));
            input.addEventListener('change', () => updateAutomaticStatus(input.closest('[data-staff-row]')));
        });
        document.querySelectorAll('[data-staff-status]').forEach(select => {
            select.addEventListener('change', () => {
                const row = select.closest('[data-staff-row]');
                const override = row?.querySelector('[data-staff-manual]');
                if (override) override.checked = true;
                if (row) updateAutomaticStatus(row);
            });
        });
        document.querySelectorAll('[data-staff-manual]').forEach(input => {
            input.addEventListener('change', () => updateAutomaticStatus(input.closest('[data-staff-row]')));
        });
        document.querySelectorAll('[data-staff-row]').forEach(updateAutomaticStatus);
    })();
    </script>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if (empty($module['hideIndexRecords'])): ?>
<?php if ($canSearch): ?>
<form method="get" action="<?= Url::to($module['route']) ?>" class="<?= $studentAttendanceListing ? 'mt-7 grid min-w-0 gap-2 rounded-2xl border border-green-900/60 bg-[#0b3425]/80 p-3 sm:grid-cols-2 xl:grid-cols-[minmax(130px,1.3fr)_repeat(5,minmax(95px,.85fr))_auto_auto]' : 'mt-7 flex flex-wrap items-center gap-3 rounded-2xl border border-green-900/60 bg-[#0b3425]/80 p-4' ?>">
    <?php if ($sort !== ''): ?><input type="hidden" name="sort" value="<?= View::escape($sort) ?>"><input type="hidden" name="direction" value="<?= View::escape($sortDirection) ?>"><?php endif; ?>
    <?php if ($searchable): ?>
        <label class="sr-only" for="module-search">Search <?= View::escape($module['singular']) ?> records</label>
        <input id="module-search" name="q" value="<?= View::escape($search) ?>" placeholder="<?= View::escape((string) ($module['searchPlaceholder'] ?? ('Search ' . $module['singular'] . ' records'))) ?>" class="<?= $studentAttendanceListing ? 'h-11 min-w-0 rounded-lg border border-green-800/80 bg-[#062f2d] px-2.5 py-2 text-xs text-slate-100 shadow-inner shadow-black/10 transition placeholder:text-slate-500 outline-none focus:border-emerald-400 focus:ring-2 focus:ring-emerald-400/15' : 'min-w-[220px] flex-1 rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm outline-none focus:border-teal-400' ?>">
    <?php endif; ?>
    <?php foreach ($filters as $filter): $filterName = (string) $filter['name']; ?>
        <label class="sr-only" for="filter-<?= View::escape($filterName) ?>"><?= View::escape($filter['label']) ?></label>
        <?php if (($filter['type'] ?? '') === 'date'): ?>
            <input id="filter-<?= View::escape($filterName) ?>" type="date" name="<?= View::escape($filterName) ?>" value="<?= View::escape((string) ($selectedFilters[$filterName] ?? '')) ?>" max="<?= View::escape(date('Y-m-d')) ?>" aria-label="<?= View::escape($filter['label']) ?>" class="<?= $studentAttendanceListing ? 'h-11 w-full min-w-0 rounded-lg border border-green-800/80 bg-[#062f2d] px-2 py-2 text-xs text-slate-100 shadow-inner shadow-black/10 transition focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-400/15' : 'min-w-[150px] rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm outline-none focus:border-teal-400' ?>">
            <?php continue; ?>
        <?php endif; ?>
        <select id="filter-<?= View::escape($filterName) ?>" name="<?= View::escape($filterName) ?>"<?= !empty($filter['dependsOn']) ? ' data-filter-depends-on="' . View::escape((string) $filter['dependsOn']) . '"' : '' ?> class="<?= $studentAttendanceListing ? 'h-11 w-full min-w-0 rounded-lg border border-green-800/80 bg-[#062f2d] px-2 py-2 text-xs text-slate-100 shadow-inner shadow-black/10 transition hover:border-green-700 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-400/15 disabled:cursor-not-allowed disabled:opacity-60' : 'min-w-[150px] rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm outline-none focus:border-teal-400 disabled:cursor-not-allowed disabled:opacity-50' ?>">
            <option value=""><?= View::escape($filter['allLabel'] ?? ('All ' . $filter['label'] . 's')) ?></option>
            <?php foreach ($filter['options'] as $optionValue => $optionLabel): ?>
                <option value="<?= View::escape((string) $optionValue) ?>"<?= isset($filter['optionClassIds'][$optionValue]) ? ' data-class-id="' . (int) $filter['optionClassIds'][$optionValue] . '"' : '' ?><?= (string) ($selectedFilters[$filterName] ?? '') === (string) $optionValue ? ' selected' : '' ?>><?= View::escape((string) $optionLabel) ?></option>
            <?php endforeach; ?>
        </select>
    <?php endforeach; ?>
    <?php if ($perPageOptions !== [] && ($module['perPagePosition'] ?? 'top') !== 'bottom'): ?>
        <label class="sr-only" for="filter-per-page">Rows per page</label>
        <select id="filter-per-page" name="per_page" class="min-w-[140px] rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm outline-none focus:border-teal-400">
            <?php foreach ($perPageOptions as $option): ?>
                <option value="<?= (int) $option ?>"<?= $perPage === (int) $option ? ' selected' : '' ?>><?= (int) $option ?> per page</option>
            <?php endforeach; ?>
        </select>
    <?php endif; ?>
    <button class="<?= $studentAttendanceListing ? 'h-11 rounded-lg border border-slate-700 px-4 text-sm font-medium hover:border-green-400' : 'rounded-lg border border-slate-700 px-4 py-2.5 text-sm font-medium hover:border-teal-400' ?>">Filter</button>
    <?php if ($studentAttendanceListing || $search !== '' || $hasActiveFilters || $hasCustomPerPage): ?><a href="<?= Url::to($module['route']) ?>" class="<?= $studentAttendanceListing ? 'inline-flex h-11 items-center justify-center rounded-lg px-4 text-center text-sm text-white hover:text-white' : 'rounded-lg px-4 py-2.5 text-center text-sm text-white hover:text-white' ?>">Clear</a><?php endif; ?>
</form>
<?php endif; ?>

<?php if (array_filter($filters, static fn (array $filter): bool => !empty($filter['dependsOn'])) !== []): ?>
<script>
document.querySelectorAll('select[data-filter-depends-on]').forEach(sectionFilter => {
    const classFilter = document.getElementById(`filter-${sectionFilter.dataset.filterDependsOn}`);
    if (!classFilter) return;
    const updateSections = reset => {
        const classId = classFilter.value;
        sectionFilter.disabled = classId === '';
        for (const option of sectionFilter.options) {
            if (!option.value) continue;
            option.hidden = classId === '' || option.dataset.classId !== classId;
        }
        if (reset || sectionFilter.selectedOptions[0]?.hidden) sectionFilter.value = '';
    };
    classFilter.addEventListener('change', () => updateSections(true));
    updateSections(false);
});
</script>
<?php endif; ?>

<?php if ($selectableRows && $bulkDeleteEnabled): ?>
<form id="<?= View::escape($bulkDeleteFormId) ?>" method="post" action="<?= Url::to($module['route'] . '/delete-selected') ?>" data-no-ajax data-confirm="<?= View::escape((string) ($module['bulkDeleteConfirm'] ?? 'Delete the selected records? This cannot be undone.')) ?>" class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-green-900/60 bg-[#0b3425]/80 px-4 py-3">
    <?= \App\Core\Csrf::field() ?>
    <?php foreach (array_values(array_unique(array_merge(['q', 'per_page', 'page'], array_keys($selectedFilters)))) as $queryKey): $queryValue = $queryKey === 'q' ? $search : ($queryKey === 'per_page' ? ($perPageOptions !== [] ? $perPage : null) : ($queryKey === 'page' ? $page : ($selectedFilters[$queryKey] ?? null))); ?>
        <?php if ($queryValue !== null && $queryValue !== ''): ?><input type="hidden" name="<?= View::escape($queryKey) ?>" value="<?= View::escape((string) $queryValue) ?>"><?php endif; ?>
    <?php endforeach; ?>
    <span data-selection-count class="text-sm text-slate-300" aria-live="polite">0 selected</span>
    <button type="submit" data-delete-selected disabled class="rounded-lg border border-red-300/30 px-4 py-2 text-sm font-semibold text-red-100 transition hover:border-red-300 hover:bg-red-500/10 disabled:cursor-not-allowed disabled:opacity-40"><?= View::escape((string) ($module['bulkDeleteButtonLabel'] ?? 'Delete selected')) ?></button>
</form>
<?php elseif ($selectableRows): ?>
<div class="mt-5 flex items-center justify-end rounded-xl border border-green-900/60 bg-[#0b3425]/80 px-4 py-3">
    <span data-selection-count class="text-sm text-slate-300" aria-live="polite">0 selected</span>
</div>
<?php endif; ?>

<section class="mt-5 overflow-hidden rounded-2xl border border-green-900/60 bg-[#0b3425]/80">
    <div class="overflow-x-auto">
        <table class="admit-list-table w-full min-w-[640px] text-left text-sm<?= !empty($module['tableClass']) ? ' ' . View::escape((string) $module['tableClass']) : '' ?>">
            <thead class="bg-green-950/40 text-sm uppercase tracking-wide text-green-100/60">
                <tr>
                    <?php if ($selectableRows): ?><th class="w-px whitespace-nowrap px-2 py-3 text-center font-medium<?= $teacherWidthTable ? ' teacher-key-column' : '' ?>"><input type="checkbox" data-select-all-rows aria-label="Select all rows on this page" class="h-4 w-4 accent-emerald-400"></th><?php endif; ?>
                    <?php foreach ($columns as $column): ?>
                        <th class="<?= !empty($column['compact']) ? 'w-px whitespace-nowrap px-2' : 'px-5' ?> py-3 font-medium<?= $teacherWidthTable && !empty($column['compact']) ? ' teacher-key-column' : '' ?><?= !empty($column['nowrap']) ? ' w-px whitespace-nowrap' : '' ?><?= ($column['align'] ?? '') === 'center' ? ' text-center' : '' ?>">
                            <?php if (isset($sortableColumns[$column['name']])):
                                $nextDirection = $sort === $column['name'] && $sortDirection === 'asc' ? 'desc' : 'asc';
                                $sortQuery = http_build_query(['q' => $search] + $selectedFilters + ($perPageOptions !== [] ? ['per_page' => $perPage] : []) + ['sort' => $column['name'], 'direction' => $nextDirection]);
                            ?>
                                <a href="<?= Url::to($module['route'] . '?' . $sortQuery) ?>" class="inline-flex items-center gap-1.5 hover:text-white" aria-label="Sort by <?= View::escape($column['label']) ?><?= $nextDirection === 'asc' ? ' from highest to lowest' : ' from lowest to highest' ?>">
                                    <?= View::escape($column['label']) ?><span aria-hidden="true"><?= $sort === $column['name'] ? ($sortDirection === 'asc' ? '↓' : '↑') : '↕' ?></span>
                                </a>
                            <?php else: ?><?= View::escape($column['label']) ?><?php endif; ?>
                        </th>
                    <?php endforeach; ?>
                    <th class="<?= $compactActions ? 'w-px whitespace-nowrap px-2' : 'px-5' ?> py-3 text-center font-medium">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-green-900/50">
            <?php if ($records === []): ?>
                <tr><td colspan="<?= count($columns) + 1 + ($selectableRows ? 1 : 0) ?>" class="px-5 py-12 text-center">
                    <p class="font-medium text-slate-300">No records found</p>
                    <p class="mt-1 text-sm text-slate-500"><?= ($search !== '' || $hasActiveFilters) ? 'Try changing the search or filters.' : 'Add the first ' . View::escape($module['singular']) . ' to get started.' ?></p>
                </td></tr>
            <?php else: foreach ($records as $recordIndex => $record): ?>
                <tr class="hover:bg-green-400/[0.06]">
                <?php if ($selectableRows): ?><td class="w-px whitespace-nowrap px-2 py-2 text-center<?= $teacherWidthTable ? ' teacher-key-column' : '' ?>"><input type="checkbox"<?= $bulkDeleteEnabled ? ' form="' . View::escape($bulkDeleteFormId) . '" name="' . View::escape((string) ($module['bulkDeleteInput'] ?? 'routine_ids')) . '[]"' : ' name="selected_ids[]"' ?> value="<?= (int) ($record['id'] ?? 0) ?>" data-row-select class="h-4 w-4 accent-emerald-400" aria-label="Select <?= View::escape($module['singular']) ?> <?= (int) ($record['id'] ?? 0) ?>"></td><?php endif; ?>
                <?php foreach ($columns as $column): ?>
                    <?php
                    $value = $record[$column['name']] ?? null;
                    $format = $column['format'] ?? 'text';
                    $ageText = null;
                    if ($format === 'date_age' && $value !== null && $value !== '') {
                        try {
                            $dateOfBirth = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $value);
                            if ($dateOfBirth !== false) {
                                $today = new DateTimeImmutable('today');
                                $value = $dateOfBirth->format('d-F-Y');
                                if ($dateOfBirth <= $today) {
                                    $age = $dateOfBirth->diff($today);
                                    $parts = [];
                                    foreach ([[$age->y, 'year'], [$age->m, 'month'], [$age->d, 'day']] as [$count, $unit]) {
                                        if ($count > 0) $parts[] = $count . ' ' . $unit . ($count === 1 ? '' : 's');
                                    }
                                    $ageText = $parts !== [] ? 'Age: ' . implode(', ', $parts) : 'Age: 0 days';
                                }
                            }
                        } catch (Throwable) {
                            // Keep the stored date visible when it cannot be parsed.
                        }
                    } elseif ($value !== null && $value !== '' && isset($column['dateFormat'])) {
                        try {
                            $value = (new DateTimeImmutable((string) $value))->format((string) $column['dateFormat']);
                        } catch (Throwable) {
                            // Keep the stored value visible if it is not a valid date.
                        }
                    }
                    ?>
                    <?php $wrapWidth = max(48, min(300, (int) ($column['wrapWidth'] ?? 100))); ?>
                    <td class="<?= !empty($column['compact']) ? 'w-px whitespace-nowrap px-2' : 'px-5' ?> py-2<?= $teacherWidthTable && !empty($column['compact']) ? ' teacher-key-column' : '' ?><?= !empty($column['nowrap']) ? ' w-px whitespace-nowrap' : '' ?><?= !empty($column['wrap']) ? ' whitespace-normal' : '' ?><?= ($column['align'] ?? '') === 'center' ? ' text-center' : '' ?>"<?= !empty($column['wrap']) ? ' style="width:' . $wrapWidth . 'px;max-width:' . $wrapWidth . 'px;overflow-wrap:anywhere"' : '' ?>>
                    <?php if ($format === 'serial'): ?>
                        <span class="text-slate-300"><?= (int) (($page - 1) * $perPage + $recordIndex + 1) ?></span>
                    <?php elseif ($format === 'bool'): ?>
                        <span class="rounded-full px-2.5 py-1 text-xs <?= (int) $value === 1 ? 'bg-teal-400/10 text-teal-200' : 'bg-slate-700 text-slate-300' ?>"><?= (int) $value === 1 ? ($column['on'] ?? 'Yes') : ($column['off'] ?? 'No') ?></span>
                    <?php elseif ($format === 'badge'): ?>
                        <span class="<?= !empty($column['wrap']) ? 'inline-block max-w-full whitespace-normal break-words leading-snug ' : '' ?>rounded-full bg-slate-800 px-2.5 py-1 text-xs text-slate-300"><?= View::escape((string) ($value ?? '—')) ?></span>
                    <?php elseif ($format === 'late_duration'): ?>
                        <?php
                        $lateCheckIn = trim((string) ($record['check_in'] ?? ''));
                        $lateStatus = strtolower(trim((string) ($record['status'] ?? '')));
                        $lateMatch = preg_match('/^([01]?[0-9]|2[0-3]):([0-5][0-9])(?::([0-5][0-9]))?$/', $lateCheckIn, $lateParts);
                        $lateSeconds = $lateMatch === 1
                            ? (int) $lateParts[1] * 3600 + (int) $lateParts[2] * 60 + (int) ($lateParts[3] ?? 0) - (int) ($studentLateCutoffSeconds ?? 33000)
                            : 0;
                        $lateText = '—';
                        if ($lateStatus === 'late' && $lateSeconds > 0) {
                            $lateMinutes = intdiv($lateSeconds, 60);
                            $lateRemainder = $lateSeconds % 60;
                            $lateText = ($lateMinutes > 0 ? $lateMinutes . ' min' : '')
                                . ($lateMinutes > 0 && $lateRemainder > 0 ? ' ' : '')
                                . ($lateRemainder > 0 ? $lateRemainder . ' sec' : '');
                        }
                        ?>
                        <span class="text-slate-200"><?= View::escape($lateText) ?></span>
                    <?php elseif ($format === 'class_codes'): ?>
                        <?php $classCodeItems = []; foreach (explode('·', (string) ($value ?? '')) as $classCodeItem) { $parts = explode(':', $classCodeItem, 2); if (count($parts) === 2 && trim($parts[0]) !== '' && trim($parts[1]) !== '') $classCodeItems[] = [trim($parts[0]), trim($parts[1])]; } ?>
                        <?php if ($classCodeItems === []): ?><span class="text-slate-400">—</span><?php else: ?><div class="flex flex-wrap gap-1.5"><?php foreach ($classCodeItems as [$className, $subjectCode]): ?><span title="<?= View::escape($className . ' · ' . $subjectCode) ?>" class="inline-flex max-w-full items-center overflow-hidden rounded-md border border-emerald-200/15 bg-[#062b24]"><span class="truncate px-2 py-1 text-[11px] text-emerald-100/75"><?= View::escape($className) ?></span><span class="shrink-0 border-l border-emerald-200/15 bg-emerald-300/[0.08] px-2 py-1 font-mono text-xs font-semibold text-emerald-100"><?= View::escape($subjectCode) ?></span></span><?php endforeach; ?></div><?php endif; ?>
                    <?php elseif ($format === 'badge_list'): ?>
                        <?php $badgeItems = array_values(array_filter(array_map('trim', explode('·', (string) ($value ?? ''))), static fn (string $item): bool => $item !== '')); ?>
                        <?php if ($badgeItems === []): ?><span class="text-slate-400">—</span><?php else: ?><div class="flex flex-wrap gap-1.5"><?php foreach ($badgeItems as $badgeItem): ?><span class="inline-flex max-w-full rounded-full border border-emerald-200/15 bg-emerald-300/[0.08] px-2.5 py-1 text-[11px] leading-tight text-emerald-100/85"><?= View::escape($badgeItem) ?></span><?php endforeach; ?></div><?php endif; ?>
                    <?php elseif ($format === 'student_links'): ?>
                        <?php $studentLinkItems = []; foreach (explode("\n", (string) ($value ?? '')) as $studentLinkItem) { $studentLinkParts = explode("\t", $studentLinkItem, 2); if (count($studentLinkParts) === 2 && (int) $studentLinkParts[0] > 0 && trim($studentLinkParts[1]) !== '') $studentLinkItems[] = [(int) $studentLinkParts[0], trim($studentLinkParts[1])]; } ?>
                        <?php if ($studentLinkItems === []): ?><span class="text-slate-400">—</span><?php else: ?><div class="flex flex-wrap gap-1.5"><?php foreach ($studentLinkItems as [$linkedStudentId, $linkedStudentName]): ?><a href="<?= Url::to('/students/view?id=' . $linkedStudentId) ?>" class="inline-flex max-w-full rounded-full border border-emerald-200/15 bg-emerald-300/[0.08] px-2.5 py-1 text-[11px] leading-tight text-emerald-100/85 hover:border-emerald-300/50 hover:text-white"><?= View::escape($linkedStudentName) ?></a><?php endforeach; ?></div><?php endif; ?>
                    <?php elseif ($format === 'image'): ?>
                        <?php if ($value): $viewImageDetails = !empty($module['detailRoute']) && ($column['name'] ?? '') === 'photo'; $imageHref = $viewImageDetails ? Url::to($module['detailRoute'] . '?id=' . (int) $record['id']) : Url::to('/uploads/file?path=' . rawurlencode((string) $value)); ?><a href="<?= $imageHref ?>"<?= $viewImageDetails ? '' : ' target="_blank"' ?> class="<?= ($column['align'] ?? '') === 'center' ? 'mx-auto block w-fit' : 'inline-block' ?>"><img src="<?= Url::to('/uploads/file?path=' . rawurlencode((string) $value)) ?>" alt="<?= View::escape($module['singular'] . ' photo') ?>" loading="lazy" class="h-10 w-10 rounded-lg border border-green-100/20 object-cover"></a>
                        <?php elseif (!empty($column['avatarFallback'])): $avatarGender = (string) ($record['gender'] ?? ''); $avatarName = (string) ($record['name'] ?? ucfirst($module['singular'])); $avatarClass = 'h-10 w-10 rounded-lg border border-green-100/20' . (($column['align'] ?? '') === 'center' ? ' mx-auto' : ''); require BASE_PATH . '/resources/views/results/partials/student-avatar.php'; ?>
                        <?php else: ?><span class="text-slate-500">—</span><?php endif; ?>
                    <?php elseif ($format === 'date_age'): ?>
                        <span class="block text-slate-200"><?= View::escape((string) ($value ?? '—')) ?></span>
                        <?php if ($ageText !== null): ?><span class="mt-0.5 block text-xs text-slate-400"><?= View::escape($ageText) ?></span><?php endif; ?>
                    <?php else: ?>
                        <span<?= !empty($column['truncate']) ? ' class="block max-w-[220px] truncate ' . ($format === 'muted' ? 'text-white' : 'text-slate-200') . '"' : ' class="' . (!empty($column['wrap']) ? 'block whitespace-normal leading-snug ' : '') . ($format === 'muted' ? 'text-white' : 'text-slate-200') . '"' ?><?= !empty($column['truncate']) ? ' title="' . View::escape((string) ($value ?? '—')) . '"' : '' ?>><?= View::escape((string) ($value ?? '—')) ?></span>
                    <?php endif; ?>
                    </td>
                <?php endforeach; ?>
                    <td class="<?= $compactActions ? 'w-px whitespace-nowrap px-2' : 'px-5' ?> py-2 text-center">
                        <details class="student-actions group inline-flex items-center justify-center" aria-label="Actions">
                            <summary class="grid h-9 w-9 place-items-center rounded-lg border border-green-100/20 text-green-100/75 transition hover:bg-green-100/10 hover:text-white" aria-label="Show actions" title="Actions">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.7"></circle><circle cx="12" cy="12" r="1.7"></circle><circle cx="19" cy="12" r="1.7"></circle></svg>
                            </summary>
                            <div class="student-actions-controls hidden flex items-center gap-2">
                                <?php if (!empty($module['detailRoute'])): ?><a href="<?= Url::to($module['detailRoute'] . '?id=' . (int) $record['id']) ?>" class="rounded-md border border-green-100/20 px-3 py-1.5 text-xs hover:border-green-300">View</a><?php endif; ?>
                                <?php if (!empty($module['fileField']) && !empty($record[$module['fileField']])): ?><a target="_blank" href="<?= Url::to('/uploads/file?path=' . rawurlencode((string) $record[$module['fileField']])) ?>" class="rounded-md border border-green-100/20 px-3 py-1.5 text-xs hover:border-green-300">Open file</a><?php endif; ?>
                                <?php if (!empty($module['branchTransfer'])): ?><a href="<?= Url::to('/branches/transfer?id=' . (int) $record['id']) ?>" class="rounded-md border border-amber-200/25 px-3 py-1.5 text-xs text-amber-100 hover:border-amber-200/60 hover:bg-amber-100/5">Move data</a><?php endif; ?>
                                <a href="<?= Url::to($module['route'] . '/edit?id=' . (int) $record['id']) ?>" class="rounded-md border border-green-100/20 px-3 py-1.5 text-xs hover:border-green-300">Edit</a>
                                <?php if (empty($module['hideDelete'])): ?>
                                    <form method="post" action="<?= Url::to($module['route'] . '/delete') ?>" data-confirm="Delete this <?= View::escape($module['singular']) ?>?" data-no-ajax>
                                        <?= \App\Core\Csrf::field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $record['id'] ?>">
                                        <button class="rounded-md border border-green-100/20 px-3 py-1.5 text-xs text-rose-200 hover:border-rose-400">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </details>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php if ($selectableRows): ?>
<script>
(() => {
    const selectAll = document.querySelector('[data-select-all-rows]');
    const rowCheckboxes = Array.from(document.querySelectorAll('[data-row-select]'));
    const deleteButton = document.querySelector('[data-delete-selected]');
    const selectionCount = document.querySelector('[data-selection-count]');
    if (!selectAll || rowCheckboxes.length === 0) return;
    const syncSelection = () => {
        const selectedCount = rowCheckboxes.filter(checkbox => checkbox.checked).length;
        selectAll.checked = selectedCount === rowCheckboxes.length;
        selectAll.indeterminate = selectedCount > 0 && selectedCount < rowCheckboxes.length;
        if (deleteButton) deleteButton.disabled = selectedCount === 0;
        if (selectionCount) selectionCount.textContent = `${selectedCount} selected`;
    };
    selectAll.addEventListener('change', () => {
        rowCheckboxes.forEach(checkbox => { checkbox.checked = selectAll.checked; });
        syncSelection();
    });
    rowCheckboxes.forEach(checkbox => checkbox.addEventListener('change', syncSelection));
    syncSelection();
})();
</script>
<?php endif; ?>

<?php $showBottomPerPage = $perPageOptions !== [] && ($module['perPagePosition'] ?? 'top') === 'bottom'; ?>
<?php if ($pages > 1 || $showBottomPerPage): ?>
<?php $paginationQuery = http_build_query(['q' => $search] + $selectedFilters + ($perPageOptions !== [] ? ['per_page' => $perPage] : []) + ($sort !== '' ? ['sort' => $sort, 'direction' => $sortDirection] : [])); ?>
<div class="mt-5 flex flex-wrap items-center justify-between gap-4">
    <?php if ($showBottomPerPage): ?>
    <form method="get" action="<?= Url::to($module['route']) ?>" class="flex items-center gap-3">
        <?php if ($search !== ''): ?><input type="hidden" name="q" value="<?= View::escape($search) ?>"><?php endif; ?>
        <?php if ($sort !== ''): ?><input type="hidden" name="sort" value="<?= View::escape($sort) ?>"><input type="hidden" name="direction" value="<?= View::escape($sortDirection) ?>"><?php endif; ?>
        <?php foreach ($selectedFilters as $filterName => $filterValue): ?><input type="hidden" name="<?= View::escape((string) $filterName) ?>" value="<?= View::escape((string) $filterValue) ?>"><?php endforeach; ?>
        <label for="table-per-page" class="text-sm text-slate-300">Rows per page</label>
        <select id="table-per-page" name="per_page" onchange="this.form.submit()" aria-label="Rows per page" class="min-w-[110px] rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm outline-none focus:border-teal-400">
            <?php foreach ($perPageOptions as $option): ?>
                <option value="<?= (int) $option ?>"<?= $perPage === (int) $option ? ' selected' : '' ?>><?= (int) $option ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <?php else: ?><span></span><?php endif; ?>
    <?php if ($pages > 1): ?>
    <nav class="flex items-center gap-3 text-sm" aria-label="Pagination">
        <span class="text-slate-500">Page <?= (int) $page ?> of <?= (int) $pages ?></span>
        <?php if ($page > 1): ?>
            <a href="<?= Url::to($module['route'] . '?' . $paginationQuery . '&page=' . ($page - 1)) ?>" class="rounded-lg border border-slate-700 px-4 py-2 hover:border-teal-400">← Previous</a>
        <?php else: ?><span></span><?php endif; ?>
        <?php if ($page < $pages): ?>
            <a href="<?= Url::to($module['route'] . '?' . $paginationQuery . '&page=' . ($page + 1)) ?>" class="rounded-lg border border-slate-700 px-4 py-2 hover:border-teal-400">Next →</a>
        <?php else: ?><span></span><?php endif; ?>
    </nav>
    <?php elseif ($showBottomPerPage): ?><span class="text-sm text-slate-500">Page 1 of 1</span><?php endif; ?>
</div>
<?php endif; ?>
<?php endif; ?>
