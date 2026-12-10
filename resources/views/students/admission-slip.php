<?php
/** @var array<string, mixed> $student */
/** @var array<string, string> $schoolSettings */
/** @var array<string, mixed> $admissionFee */
/** @var bool $admissionFeeInvoiced */
use App\Core\DateFormatter;
use App\Core\Url;
use App\Core\View;

$schoolName = trim((string) ($schoolSettings['school_name'] ?? '')) ?: 'WSIT School';
$schoolLogo = trim((string) ($schoolSettings['school_logo'] ?? ''));
$schoolLogoUrl = $schoolLogo !== ''
    ? Url::to('/uploads/file?path=' . rawurlencode($schoolLogo))
    : Url::to('/favicon.png');
$admissionDate = !empty($student['admission_date']) ? DateFormatter::format((string) $student['admission_date']) : DateFormatter::format((string) $student['created_at']);
$field = static fn (mixed $value): string => ($value !== null && trim((string) $value) !== '') ? View::escape($value) : '—';
?>
<style>
    .admission-slip-page{max-width:900px;margin:0 auto;color:#e2f5ec}
    .admission-slip-actions{display:flex;justify-content:space-between;align-items:center;gap:1rem;margin-bottom:1.25rem}
    .admission-slip-paper{background:#fff;color:#17211c;border:1px solid #aab8b0;border-radius:12px;padding:34px;box-shadow:0 18px 48px rgba(0,0,0,.2)}
    .admission-slip-paper,.admission-slip-paper *{color:#17211c!important}
    .dashboard-shell[data-dashboard-theme="custom"] main .admission-slip-paper :not(svg):not(path):not(input):not(select):not(textarea):not(option){color:#17211c!important}
    .admission-slip-paper .admission-slip-school h2,.admission-slip-paper .admission-slip-table .admission-slip-table-section th{color:#064e3b!important}
    .dashboard-shell[data-dashboard-theme="custom"] main .admission-slip-paper .admission-slip-school h2,.dashboard-shell[data-dashboard-theme="custom"] main .admission-slip-paper .admission-slip-table .admission-slip-table-section th{color:#064e3b!important}
    .admission-slip-paper .admission-slip-table .admission-slip-table-section span{color:#fff!important}
    .dashboard-shell[data-dashboard-theme="custom"] main .admission-slip-paper .admission-slip-table .admission-slip-table-section span{color:#fff!important}
    .admission-slip-school{display:flex;align-items:center;gap:18px;text-align:center;border-bottom:2px solid #0b6d50;padding-bottom:18px}
    .admission-slip-school img{width:70px;height:70px;object-fit:contain;flex:none}
    .admission-slip-school-copy{flex:1}.admission-slip-school h2{font-size:25px;line-height:1.2;font-weight:800;color:#064e3b}.admission-slip-school p{margin-top:4px;font-size:12px;color:#475569}
    .admission-slip-title{text-align:center;margin:22px 0 18px}.admission-slip-title h1{font-size:21px;font-weight:800;letter-spacing:.1em;text-transform:uppercase}.admission-slip-title p{margin-top:4px;font-size:12px;color:#52625a}
    .admission-slip-meta{display:flex;justify-content:space-between;gap:1rem;margin-bottom:16px;padding:10px 12px;border:1px solid #cbd5d1;border-radius:7px;background:#f6faf8;font-size:12px}
    .admission-slip-table{width:100%;border:1px solid #d7e2db;border-collapse:separate;border-spacing:0;border-radius:10px;overflow:hidden;background:#fff}.admission-slip-table th,.admission-slip-table td{border-right:1px solid #e2e9e4;border-bottom:1px solid #e2e9e4;padding:12px 14px;text-align:left;font-size:13px;line-height:1.4}.admission-slip-table tr:last-child th,.admission-slip-table tr:last-child td{border-bottom:0}.admission-slip-table tr th:last-child,.admission-slip-table tr td:last-child{border-right:0}.admission-slip-table th{width:19%;background:#f3f8f5;color:#52675b;font-size:11px;font-weight:700;letter-spacing:.045em;text-transform:uppercase}.admission-slip-table td{width:31%;color:#152b20;font-weight:600}.admission-slip-table tbody tr:not(.admission-slip-table-section):nth-child(odd) td{background:#fbfdfb}.admission-slip-table .admission-slip-table-section th{width:auto;border-right:0;border-bottom:1px solid #d7e2db;background:#e8f3ed;color:#07543e;padding:10px 14px;font-size:11px;letter-spacing:.11em}.admission-slip-table .admission-slip-table-section span{display:inline-grid;width:22px;height:22px;margin-right:8px;place-items:center;border-radius:50%;background:#0b7654;color:#fff;font-size:10px;letter-spacing:0}
    .admission-slip-signatures{display:grid;grid-template-columns:1fr 1fr;gap:50px;margin-top:65px;text-align:center;font-size:12px}.admission-slip-signatures span{border-top:1px solid #334155;padding-top:7px}
    .admission-slip-footer{margin-top:25px;text-align:center;font-size:10px;color:#64748b}
    @media(max-width:600px){.admission-slip-paper{padding:18px}.admission-slip-school{gap:10px}.admission-slip-school img{width:52px;height:52px}.admission-slip-school h2{font-size:18px}.admission-slip-table th,.admission-slip-table td{padding:8px;font-size:11px}.admission-slip-signatures{gap:20px;margin-top:45px}}
    .admission-slip-page .admission-slip-paper .admission-slip-table tbody tr,
    .admission-slip-page .admission-slip-paper .admission-slip-table tbody tr:nth-child(odd),
    .admission-slip-page .admission-slip-paper .admission-slip-table tbody tr:nth-child(even),
    .admission-slip-page .admission-slip-paper .admission-slip-table th,
    .admission-slip-page .admission-slip-paper .admission-slip-table td{background-color:#FBFDFB!important;color:#152b20!important}
    .admission-slip-page .admission-slip-paper .admission-slip-table th{background-color:#FBFDFB!important;color:#152b20!important}
    .admission-slip-page .admission-slip-paper .admission-slip-table .admission-slip-table-section th{background-color:#FBFDFB!important;color:#152b20!important}
    .admission-slip-page .admission-slip-paper .admission-slip-table .admission-slip-table-section span{background-color:#64748b!important;color:#fff!important}
    .admission-slip-page .admission-slip-note{margin-top:5px;font-size:12px;line-height:1.4;color:#152b20}
    @media print{@page{size:A4 landscape;margin:3mm}html,body{margin:0!important;min-height:0!important;background:#fff!important;color:#111!important}body:has(.admission-slip-page) *{visibility:hidden!important}body:has(.admission-slip-page) .admission-slip-page,body:has(.admission-slip-page) .admission-slip-page *{visibility:visible!important}body:has(.admission-slip-page) .admission-slip-page{position:absolute!important;top:0!important;left:0!important;width:100%!important;max-width:none!important;margin:0!important;padding:0!important;color:#111!important}.admission-slip-actions{display:none!important}.admission-slip-paper{border:1px solid #64748b!important;border-radius:0!important;padding:12mm!important;box-shadow:none!important;break-inside:avoid}.admission-slip-table{border:1px solid #000!important;border-collapse:collapse!important;border-spacing:0!important;border-radius:0!important}.admission-slip-table th,.admission-slip-table td{border:1px solid #000!important}.dashboard-shell main table.admission-slip-table tbody tr,.dashboard-shell main table.admission-slip-table tbody tr:nth-child(even),.dashboard-shell main table.admission-slip-table tbody tr:nth-child(odd),body:has(.admission-slip-page) .admission-slip-table th,body:has(.admission-slip-page) .admission-slip-table td{background:#fff!important;color:#111!important;-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}.dashboard-shell main table.admission-slip-table .admission-slip-table-section th,body:has(.admission-slip-page) .admission-slip-table .admission-slip-table-section th{background:#f1f5f9!important;color:#111!important}.admission-slip-table th{font-weight:700!important}.admission-slip-table .admission-slip-table-section span{background:#64748b!important;color:#fff!important;-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}.admission-slip-school img{-webkit-print-color-adjust:exact;print-color-adjust:exact}.admission-slip-note{background:#fffaeb!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}}
    .admission-slip-copy{display:none}
    .admission-slip-copy-label{display:none}
    @media print{
        .admission-slip-print-sheet{display:flex!important;flex-direction:row;gap:2mm;height:204mm;width:100%;box-sizing:border-box}
        .admission-slip-paper,.admission-slip-copy{display:block!important;flex:0 0 calc((100% - 2mm)/2);width:calc((100% - 2mm)/2);height:100%;min-height:0;box-sizing:border-box;overflow:hidden;padding:5mm!important}
        .admission-slip-copy-label{display:block;margin:-2mm 0 2mm;text-align:right;font-size:8px;font-weight:700;letter-spacing:.08em;text-transform:uppercase}
        .admission-slip-school{gap:8px;padding-bottom:5px}
        .admission-slip-school img{width:38px;height:38px}
        .admission-slip-school h2{font-size:16px;line-height:1.1}
        .admission-slip-school p{margin-top:2px;font-size:8px;line-height:1.2}
        .admission-slip-title{margin:6px 0}
        .admission-slip-title h1{font-size:14px}
        .admission-slip-title p,.admission-slip-meta{font-size:8px}
        .admission-slip-meta{margin-bottom:5px;padding:4px 6px}
        .admission-slip-table th,.admission-slip-table td{padding:4px 6px!important;font-size:8px!important;line-height:1.15!important}
        .admission-slip-table .admission-slip-table-section th{padding:4px 6px!important;font-size:8px!important}
        .admission-slip-table .admission-slip-table-section span{width:15px;height:15px;margin-right:4px;font-size:7px}
        .admission-slip-note{margin-top:3px!important;font-size:8px!important;line-height:1.2!important}
        .admission-slip-signatures{gap:24px;margin-top:14px;font-size:8px}
        .admission-slip-signatures span{padding-top:4px}
        .admission-slip-footer{margin-top:5px;font-size:7px}
    }
</style>
<div class="admission-slip-page">
    <div class="admission-slip-actions">
        <div><a href="<?= Url::to('/students/view?id=' . (int) $student['id']) ?>" class="text-sm text-green-200 hover:text-white">← Student details</a><p class="mt-2 text-sm text-green-100/70">Choose Print or Save as PDF in the print dialog.</p></div>
        <div class="flex flex-wrap gap-2"><?php if (\App\Core\Guard::can('fees.manage') && (!$admissionFeeInvoiced || (float) ($admissionFee['due'] ?? 0) > 0)): ?><a href="<?= Url::to('/fees/collect?student_id=' . (int) $student['id']) ?>" class="rounded-lg border border-green-100/20 px-4 py-2.5 text-sm">Collect admission fee</a><?php endif; ?><a href="<?= Url::to('/students/view?id=' . (int) $student['id']) ?>" class="rounded-lg border border-green-100/20 px-4 py-2.5 text-sm">Student details</a><button type="button" onclick="window.print()" class="rounded-lg border border-green-100/20 px-4 py-2.5 text-sm">Print admission slip</button><button type="button" onclick="window.print()" class="form-action-button">Save as PDF</button></div>
    </div>
    <div class="admission-slip-print-sheet">
    <?php for ($copyIndex = 0; $copyIndex < 2; $copyIndex++): ?>
    <main class="admission-slip-paper<?= $copyIndex === 1 ? ' admission-slip-copy' : '' ?>">
        <header class="admission-slip-school">
            <img src="<?= View::escape($schoolLogoUrl) ?>" alt="School logo">
            <div class="admission-slip-school-copy"><h2><?= View::escape($schoolName) ?></h2><?php if (!empty($schoolSettings['school_name_bn'])): ?><p><?= View::escape($schoolSettings['school_name_bn']) ?></p><?php endif; ?><p><?= $field($schoolSettings['school_address'] ?? '') ?><?= !empty($schoolSettings['school_phone']) ? ' · ' . View::escape($schoolSettings['school_phone']) : '' ?></p></div>
        </header>
        <div class="admission-slip-title"><h1>Student Admission Slip</h1><p>Keep this slip for your admission record.</p></div>
        <div class="admission-slip-meta"><span>Admission No: <strong><?= View::escape($student['student_id']) ?></strong></span><span>Admission date: <strong><?= View::escape($admissionDate) ?></strong></span></div>
        <div class="admission-slip-copy-label"><?= $copyIndex === 0 ? 'Office Copy' : 'Guardian Copy' ?></div>
        <table class="admission-slip-table"><tbody>
            <tr class="admission-slip-table-section"><th colspan="4"><span>01</span>Student information</th></tr>
            <tr><th>Student name</th><td colspan="3"><?= $field($student['name']) ?></td></tr>
            <tr><th>Class</th><td><?= $field($student['class_name']) ?></td><th>Section</th><td><?= $field($student['section_name']) ?></td></tr>
            <tr><th>Roll number</th><td><?= sprintf('%03d', (int) $student['roll_no']) ?></td><th>Shift</th><td><?= $field($student['shift'] ?? '') ?></td></tr>
            <tr><th>Academic year</th><td><?= $field($student['year_name']) ?></td><th>Date of birth</th><td><?= !empty($student['date_of_birth']) ? View::escape(DateFormatter::format((string) $student['date_of_birth'])) : '—' ?></td></tr>
            <?php if (!empty($student['academic_group'])): ?><tr><th>Academic group</th><td colspan="3"><?= View::escape($student['academic_group']) ?></td></tr><?php endif; ?>
            <tr class="admission-slip-table-section"><th colspan="4"><span>02</span>Parent / guardian</th></tr>
            <tr><th>Guardian name</th><td><?= $field($student['guardian_name'] ?? '') ?></td><th>Relation</th><td><?= $field($student['guardian_relation'] ?? '') ?></td></tr>
            <tr><th>Guardian phone</th><td colspan="3"><?= $field($student['guardian_phone'] ?? '') ?></td></tr>
        </tbody></table>
        <?php if (($student['registration_status'] ?? '') === 'pending'): ?><p class="admission-slip-note"><strong>Registration is incomplete.</strong> Please contact the school office to provide any remaining documents and complete the full student registration.</p><?php endif; ?>
        <div class="admission-slip-signatures"><span>Parent / Guardian signature</span><span>Authorized school signature</span></div>
        <p class="admission-slip-footer">Generated on <?= View::escape(DateFormatter::format('now')) ?></p>
    </main>
    <?php endfor; ?>
    </div>
</div>
