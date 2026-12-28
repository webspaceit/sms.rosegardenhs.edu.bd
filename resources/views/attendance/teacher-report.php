<?php
use App\Core\Url;
use App\Core\View;

$start = DateTimeImmutable::createFromFormat('!H:i', (string) ($rules['teacher_attendance_start'] ?? '09:00')) ?: new DateTimeImmutable('today 09:00');
$end = DateTimeImmutable::createFromFormat('!H:i', (string) ($rules['teacher_attendance_end'] ?? '16:00')) ?: new DateTimeImmutable('today 16:00');
$clockSeconds = static function (?string $value): ?int {
    if (!is_string($value) || !preg_match('/^(\d{2}):(\d{2})(?::(\d{2}))?$/', trim($value), $parts)) return null;
    return (int) $parts[1] * 3600 + (int) $parts[2] * 60 + (int) ($parts[3] ?? 0);
};
$formatTime = static function (?string $value): string {
    if (!is_string($value) || trim($value) === '') return '—';
    $time = DateTimeImmutable::createFromFormat('!H:i:s', strlen($value) === 5 ? $value . ':00' : $value);
    return $time ? $time->format('g:i:s A') : '—';
};
$duration = static function (int $seconds): string {
    if ($seconds <= 0) return '—';
    $minutes = intdiv($seconds, 60);
    $remainingSeconds = $seconds % 60;
    return $minutes . ' min' . ($remainingSeconds > 0 ? ' ' . $remainingSeconds . ' sec' : '');
};
$startSeconds = ((int) $start->format('G') * 3600) + ((int) $start->format('i') * 60);
$endSeconds = ((int) $end->format('G') * 3600) + ((int) $end->format('i') * 60);
$schoolName = trim((string) ($schoolSettings['school_name'] ?? '')) ?: 'School';
$personLabel = trim((string) ($personLabel ?? 'Teacher')) ?: 'Teacher';
$isStudentReport = !empty($studentReport);
$nameHeader = trim((string) ($nameHeader ?? ($personLabel . ' Name'))) ?: ($personLabel . ' Name');
$peopleLabel = $personLabel === 'Staff' ? 'Staff' : ($personLabel === 'Student' ? 'Students' : $personLabel . 's');
$generatedAt = new DateTimeImmutable();
$pdfDocumentTitle = trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '_', $schoolName . '_' . $personLabel . '_Attendance_' . $date . '_' . $generatedAt->format('Y-m-d_H-i-s')), '_');
$schoolLogo = trim((string) ($schoolSettings['school_logo'] ?? ''));
$counts = ['present' => 0, 'late' => 0, 'half_day' => 0, 'absent' => 0, 'leave' => 0];
foreach ($records as $record) {
    $status = (string) ($record['status'] ?? 'absent');
    if (isset($counts[$status])) $counts[$status]++;
}
$lateReferenceSeconds = $startSeconds + ($isStudentReport ? max(0, (int) ($rules['teacher_attendance_grace'] ?? 10)) * 60 : 0);
$lateReference = new DateTimeImmutable('today');
$lateReference = $lateReference->setTime(intdiv($lateReferenceSeconds, 3600), intdiv($lateReferenceSeconds % 3600, 60));
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= View::escape($pdfDocumentTitle) ?></title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #e9eeeb; color: #111; font: 13px/1.35 Arial, Helvetica, sans-serif; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; gap: 12px; max-width: 1200px; margin: 18px auto; padding: 0 14px; }
        .toolbar a, .toolbar button { border: 1px solid #718078; border-radius: 6px; background: #fff; color: #111; padding: 9px 13px; text-decoration: none; font: inherit; cursor: pointer; }
        .paper { max-width: 1200px; margin: 0 auto 22px; padding: 22px; background: #fff; box-shadow: 0 2px 16px #0002; }
        .school-head { display: flex; align-items: center; justify-content: center; gap: 14px; text-align: center; border-bottom: 2px solid #166534; padding-bottom: 12px; }
        .school-head img { width: 64px; height: 64px; object-fit: contain; }
        .school-head h1 { margin: 0; font-size: 22px; }
        .school-head p { margin: 3px 0; color: #333; }
        .report-title { margin: 15px 0 5px; text-align: center; font-size: 18px; }
        .report-date { text-align: center; margin: 0 0 14px; color: #333; }
        .totals { display: flex; flex-wrap: wrap; gap: 8px; margin: 12px 0 14px; }
        .totals span { border: 1px solid #b9c9bf; border-radius: 5px; padding: 5px 8px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 1050px; }
        .print-table-top-space { display: none; }
        th, td { border: 1px solid #87958c; padding: 7px 6px; text-align: left; vertical-align: middle; }
        th { background: #e5eee8; font-size: 10px; text-transform: uppercase; letter-spacing: .03em; }
        td.time, td.duration { text-align: center; white-space: nowrap; }
        td.status { text-transform: capitalize; white-space: nowrap; }
        .note { margin-top: 12px; color: #444; font-size: 11px; }
        @page { size: A4 landscape; margin: 10mm 8mm 2mm; }
        @page :first { margin-top: 2mm; }
        @media print {
            body { background: #fff; font-size: 9pt; }
            .toolbar { display: none; }
            .paper { max-width: none; margin: 0; padding: 6mm 8mm; box-shadow: none; }
            .school-head { padding-bottom: 7px; }
            .school-head img { width: 48px; height: 48px; }
            .school-head h1 { font-size: 16pt; }
            .report-title { font-size: 12pt; margin-top: 9px; }
            .report-date { margin-bottom: 8px; }
            .totals { gap: 5px; margin: 7px 0 8px; }
            .totals span { padding: 3px 5px; font-size: 8pt; }
            .table-wrap { overflow: visible; }
            table { min-width: 0; font-size: 7.3pt; }
            thead { display: table-header-group; }
            .print-table-top-space { display: table-row; height: 8mm; }
            .print-table-top-space th { height: 8mm; padding: 0; border: 0 !important; background: #fff !important; }
            th, td { padding: 4px 3px; }
            th { font-size: 6.6pt; }
            .note { font-size: 7pt; margin-top: 8px; }
            tr { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <nav class="toolbar"><a href="<?= Url::to($isStudentReport ? '/student-attendances?attendance_date=' . rawurlencode($date) : '/' . strtolower($personLabel) . '-attendances?register_date=' . rawurlencode($date)) ?>">← Back to <?= View::escape(strtolower($personLabel)) ?> attendance</a><button type="button" onclick="window.print()">Print / Save as PDF</button></nav>
    <main class="paper">
        <header class="school-head">
            <?php if ($schoolLogo !== ''): ?><img src="<?= Url::to('/uploads/file?path=' . rawurlencode($schoolLogo)) ?>" alt="School logo"><?php endif; ?>
            <div><h1><?= View::escape($schoolName) ?></h1><?php if (!empty($schoolSettings['school_address'])): ?><p><?= View::escape($schoolSettings['school_address']) ?></p><?php endif; ?><?php if (!empty($schoolSettings['school_phone']) || !empty($schoolSettings['school_email'])): ?><p><?= View::escape(implode(' · ', array_filter([$schoolSettings['school_phone'] ?? '', $schoolSettings['school_email'] ?? '']))) ?></p><?php endif; ?></div>
        </header>
        <h2 class="report-title"><?= View::escape($personLabel) ?> Attendance Report</h2>
        <p class="report-date">Date: <?= View::escape(date('F j, Y', strtotime($date))) ?><?php if ($isStudentReport): ?> · Late after: <?= View::escape($lateReference->format('g:i A')) ?><?php else: ?> · In time: <?= View::escape($start->format('g:i A')) ?> · Out time: <?= View::escape($end->format('g:i A')) ?><?php endif; ?></p>
        <div class="totals"><span><?= View::escape($peopleLabel) ?>: <b><?= count($records) ?></b></span><span>Present: <b><?= $counts['present'] ?></b></span><span>Late: <b><?= $counts['late'] ?></b></span><span>Half day: <b><?= $counts['half_day'] ?></b></span><span>Absent: <b><?= $counts['absent'] ?></b></span><span>Leave: <b><?= $counts['leave'] ?></b></span></div>
        <div class="table-wrap"><table>
            <thead><tr class="print-table-top-space" aria-hidden="true"><th colspan="<?= $isStudentReport ? 10 : 11 ?>"></th></tr><tr><?php if ($isStudentReport): ?><th>Sl.</th><th>Student ID</th><th><?= View::escape($nameHeader) ?></th><th>Class</th><th>Section</th><th>Roll</th><th>Device check-in</th><th>Device check-out</th><th>Late</th><th>Status</th><?php else: ?><th>Sl.</th><th>Emp. ID</th><th><?= View::escape($nameHeader) ?></th><th>Designation</th><th>In Time</th><th>Check in</th><th>Out Time</th><th>Check Out</th><th>Late Entry</th><th>Status</th><th>Over Time</th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($records as $index => $record): ?>
                <?php
                $checkIn = $clockSeconds($record['check_in'] ?? null);
                $checkOut = $clockSeconds($record['check_out'] ?? null);
                $status = (string) ($record['status'] ?? 'absent');
                $lateEntry = $status === 'late' && $checkIn !== null ? $duration($checkIn - $lateReferenceSeconds) : '—';
                $overTime = $checkIn !== null && $checkOut !== null && $checkOut >= $checkIn ? $duration($checkOut - $endSeconds) : '—';
                ?>
                <?php if ($isStudentReport): ?><tr><td><?= $index + 1 ?></td><td><?= View::escape($record['student_id'] ?? '—') ?></td><td><?= View::escape($record['name']) ?></td><td><?= View::escape($record['class_name'] ?? '—') ?></td><td><?= View::escape($record['section_name'] ?? '—') ?></td><td><?= View::escape($record['roll_no'] ?? '—') ?></td><td class="time"><?= View::escape($formatTime($record['check_in'] ?? null)) ?></td><td class="time"><?= View::escape($formatTime($record['check_out'] ?? null)) ?></td><td class="duration"><?= View::escape($lateEntry) ?></td><td class="status"><?= View::escape(str_replace('_', ' ', $status)) ?></td></tr><?php else: ?><tr><td><?= $index + 1 ?></td><td><?= View::escape($record['employee_id'] ?? '—') ?></td><td><?= View::escape($record['name']) ?></td><td><?= View::escape($record['designation'] ?: '—') ?></td><td class="time"><?= View::escape($start->format('g:i A')) ?></td><td class="time"><?= View::escape($formatTime($record['check_in'] ?? null)) ?></td><td class="time"><?= View::escape($end->format('g:i A')) ?></td><td class="time"><?= View::escape($formatTime($record['check_out'] ?? null)) ?></td><td class="duration"><?= View::escape($lateEntry) ?></td><td class="status"><?= View::escape(str_replace('_', ' ', $status)) ?></td><td class="duration"><?= View::escape($overTime) ?></td></tr><?php endif; ?>
            <?php endforeach; ?>
            <?php if ($records === []): ?><tr><td colspan="<?= $isStudentReport ? 10 : 11 ?>" style="text-align:center">No <?= View::escape(strtolower($peopleLabel)) ?> are registered in this campus.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
        <p class="note"><?= $isStudentReport ? 'Late time is measured from the configured school start time plus grace period.' : 'Late entry is measured from the scheduled in time. Overtime is calculated when check-out is later than the scheduled out time.' ?></p>
    </main>
</body>
</html>
