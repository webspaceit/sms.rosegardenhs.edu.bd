<?php
use App\Core\Url;
use App\Core\View;

require BASE_PATH . '/resources/views/results/partials/class-name-word.php';
$photo = trim((string) ($student['photo'] ?? ''));
$photoUrl = $photo !== '' ? Url::to('/uploads/file?path=' . rawurlencode($photo)) : '';
$signatureUrl = static fn (string $key): string => trim((string) ($schoolSettings[$key] ?? '')) !== ''
    ? Url::to('/uploads/file?path=' . rawurlencode((string) $schoolSettings[$key]))
    : '';
$schoolName = trim((string) ($schoolSettings['school_name'] ?? '')) ?: 'WSIT School';
$examTitle = trim($examName . ' ' . (string) ($student['year_name'] ?? ''));
$examDate = $schedule !== [] ? \App\Core\DateFormatter::format((string) $schedule[0]['date']) : '—';
$studentGroup = trim((string) ($student['academic_group'] ?? ''));
$studentSession = trim((string) ($student['year_name'] ?? ''));
?>
<style>
    .admit-card-compact-sheet{box-sizing:border-box;width:100%;max-width:1000px;min-height:390px;margin:1.5rem auto;padding:1rem;border:2px solid #475569;background:#fff;color:#111827;box-shadow:0 18px 45px rgba(0,0,0,.2)}
    .admit-card-compact-head{display:grid;grid-template-columns:80px minmax(0,1fr) 64px;align-items:center;gap:.8rem;text-align:center}
    .admit-card-compact-logo{width:76px;height:76px;object-fit:contain}
    .admit-card-compact-photo{width:54px;height:62px;object-fit:cover;border:1px solid #64748b;background:#fff}
    .admit-card-compact-school{margin:0;font-size:1.3rem;font-weight:800;line-height:1.1;color:#111827}
    .admit-card-compact-address{margin:.15rem 0;color:#111827;font-size:.72rem;line-height:1.3}
    .admit-card-compact-title-row{display:grid;grid-template-columns:1fr auto 1fr;align-items:center;gap:.5rem;margin:.3rem 0 .5rem;font-size:.7rem;font-weight:600;color:#111827}
    .admit-card-compact-title{margin:0;border:1px solid #1f2937;border-radius:999px;background:#285d35;padding:.2rem 1rem;color:#fff;font-size:.9rem;font-weight:800;letter-spacing:.06em;white-space:nowrap}
    .admit-card-compact-meta{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin:.2rem 0 .65rem;font-size:.7rem;font-weight:600;color:#111827}
    .admit-card-compact-info{position:relative;display:grid;grid-template-columns:1fr 1fr;gap:.15rem 1.5rem;min-height:105px;padding:.15rem 0 .5rem}
    .admit-card-compact-watermark{position:absolute;top:50%;left:50%;width:105px;height:105px;object-fit:contain;opacity:.18;transform:translate(-50%,-50%);pointer-events:none}
    .admit-card-compact-row{position:relative;z-index:1;display:grid;grid-template-columns:minmax(82px,1fr) 12px minmax(0,1.25fr);align-items:baseline;gap:.15rem;padding:.13rem 0;font-size:.83rem;line-height:1.2;color:#111827}
    .admit-card-compact-row span,.admit-card-compact-row strong{font-weight:700;overflow-wrap:anywhere}
    .admit-card-compact-signatures{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));align-items:end;gap:1.3rem;margin:1rem .5rem 0;text-align:center}
    .admit-card-compact-signature{display:flex;min-width:0;min-height:29px;flex-direction:column;align-items:center;justify-content:flex-end;font-size:.68rem;font-weight:600;color:#111827}
    .admit-card-compact-signature img{display:block;width:auto;max-width:min(100%,30mm);height:auto;max-height:8mm;object-fit:contain;margin:0 auto .7mm}
    .admit-card-compact-signature span{display:block;width:100%;border-top:1px solid #334155;padding-top:.2rem}
    @media(max-width:640px){.admit-card-compact-sheet{padding:.7rem}.admit-card-compact-head{grid-template-columns:48px minmax(0,1fr) 38px;gap:.4rem}.admit-card-compact-logo{width:46px;height:52px}.admit-card-compact-photo{width:34px;height:42px}.admit-card-compact-school{font-size:.95rem}.admit-card-compact-address{font-size:.58rem}.admit-card-compact-title-row{gap:.25rem;font-size:.57rem}.admit-card-compact-title{padding:.2rem .55rem;font-size:.72rem}.admit-card-compact-info{gap:.1rem .55rem}.admit-card-compact-row{grid-template-columns:minmax(55px,.9fr) 8px minmax(0,1.1fr);font-size:.66rem}.admit-card-compact-signatures{gap:.6rem;margin:1rem .1rem 0}.admit-card-compact-signature{font-size:.58rem}}
    @media print{
        @page{size:A4 landscape;margin:10mm}
        body:has(#admit-cards-print.admit-card-compact-print) #admit-cards-print.admit-card-compact-print{position:absolute!important;inset:0 auto auto 0!important;display:flex!important;align-items:center!important;justify-content:center!important;width:277mm!important;height:190mm!important;max-width:none!important;margin:0!important;padding:0!important;box-sizing:border-box!important}
        body:has(#admit-cards-print.admit-card-compact-print) .admit-card-compact-sheet{width:277mm!important;max-width:none!important;min-height:125mm!important;margin:0!important;padding:6mm!important;border:1px solid #334155!important;box-shadow:none!important;break-inside:avoid!important;page-break-inside:avoid!important;print-color-adjust:exact;-webkit-print-color-adjust:exact}
        body:has(#admit-cards-print.admit-card-compact-print) .admit-card-compact-head{grid-template-columns:22mm minmax(0,1fr) 16mm!important;gap:4mm!important}
        body:has(#admit-cards-print.admit-card-compact-print) .admit-card-compact-logo{width:21mm!important;height:21mm!important}
        body:has(#admit-cards-print.admit-card-compact-print) .admit-card-compact-photo{width:15mm!important;height:17mm!important}
        body:has(#admit-cards-print.admit-card-compact-print) .admit-card-compact-school{font-size:19pt!important}
        body:has(#admit-cards-print.admit-card-compact-print) .admit-card-compact-address{font-size:8pt!important}
        body:has(#admit-cards-print.admit-card-compact-print) .admit-card-compact-title-row{margin:2mm 0 3mm!important;font-size:8pt!important}
        body:has(#admit-cards-print.admit-card-compact-print) .admit-card-compact-title{padding:1mm 5mm!important;font-size:12pt!important}
        body:has(#admit-cards-print.admit-card-compact-print) .admit-card-compact-meta{margin:1mm 0 3mm!important;font-size:8pt!important}
        body:has(#admit-cards-print.admit-card-compact-print) .admit-card-compact-info{grid-template-columns:1fr 1fr!important;gap:1mm 10mm!important;min-height:34mm!important}
        body:has(#admit-cards-print.admit-card-compact-print) .admit-card-compact-watermark{width:30mm!important;height:30mm!important}
        body:has(#admit-cards-print.admit-card-compact-print) .admit-card-compact-row{grid-template-columns:42mm 4mm minmax(0,1fr)!important;gap:1mm!important;padding:1mm 0!important;font-size:11pt!important}
        body:has(#admit-cards-print.admit-card-compact-print) .admit-card-compact-signatures{gap:18mm!important;margin:10mm 6mm 0!important}
        body:has(#admit-cards-print.admit-card-compact-print) .admit-card-compact-signature{font-size:8pt!important}
    }
</style>
<div class="admit-card-toolbar mx-auto flex w-full max-w-5xl flex-wrap items-center justify-between gap-3 px-2 pt-4">
    <a class="admit-print-back" href="<?= Url::to('/admit-cards') ?>">← Back to admit cards</a>
    <div class="flex flex-wrap items-center gap-2">
        <a class="admit-print-back" href="<?= Url::to('/admit-cards/print?id=' . (int) $student['id'] . '&format=existing') ?>">Existing format</a>
        <a class="admit-print-back" href="<?= Url::to('/admit-cards/print?id=' . (int) $student['id'] . '&format=new') ?>">New format</a>
        <button type="button" class="form-action-button" onclick="window.print()">Print admit card</button>
    </div>
</div>
<div id="admit-cards-print" class="admit-card-compact-print">
    <article class="admit-card-compact-sheet">
        <header class="admit-card-compact-head">
            <img class="admit-card-compact-logo" src="<?= Url::to('/favicon.png') ?>" alt="School logo">
            <div>
                <h2 class="admit-card-compact-school"><?= View::escape($schoolName) ?></h2>
                <?php if (trim((string) ($schoolSettings['school_name_bn'] ?? '')) !== ''): ?><p class="admit-card-compact-address"><?= View::escape((string) $schoolSettings['school_name_bn']) ?></p><?php endif; ?>
                <p class="admit-card-compact-address">Main Campus: <?= View::escape(trim((string) ($schoolSettings['school_address'] ?? ''))) ?></p>
                <p class="admit-card-compact-address">Email: <?= View::escape(trim((string) ($schoolSettings['school_email'] ?? ''))) ?><?php if (trim((string) ($schoolSettings['school_phone'] ?? '')) !== ''): ?>, Phone: <?= View::escape(trim((string) $schoolSettings['school_phone'])) ?><?php endif; ?></p>
            </div>
            <?php if ($photoUrl !== ''): ?><img class="admit-card-compact-photo" src="<?= View::escape($photoUrl) ?>" alt="Student photo"><?php else: ?><div class="admit-card-compact-photo" aria-label="Student photo not provided"></div><?php endif; ?>
        </header>
        <div class="admit-card-compact-title-row"><span>Student: <?= View::escape((string) $student['student_id']) ?></span><h1 class="admit-card-compact-title">ADMIT CARD</h1><span>Exam Date: <?= View::escape($examDate) ?></span></div>
        <div class="admit-card-compact-meta"><span>Payment: All Clear</span><span><?= View::escape($examTitle) ?></span></div>
        <div class="admit-card-compact-info">
            <img class="admit-card-compact-watermark" src="<?= Url::to('/favicon.png') ?>" alt="" aria-hidden="true">
            <div class="admit-card-compact-row"><span>Student Name</span><b>:</b><strong><?= View::escape((string) $student['name']) ?></strong></div>
            <div class="admit-card-compact-row"><span>Student ID</span><b>:</b><strong><?= View::escape((string) $student['student_id']) ?></strong></div>
            <?php if (trim((string) ($student['father_name'] ?? '')) !== ''): ?><div class="admit-card-compact-row"><span>Father's Name</span><b>:</b><strong><?= View::escape((string) $student['father_name']) ?></strong></div><?php endif; ?>
            <?php if (trim((string) ($student['mother_name'] ?? '')) !== ''): ?><div class="admit-card-compact-row"><span>Mother's Name</span><b>:</b><strong><?= View::escape((string) $student['mother_name']) ?></strong></div><?php endif; ?>
            <div class="admit-card-compact-row"><span>Class</span><b>:</b><strong><?= View::escape($formatClassName($student['class_name'])) ?></strong></div>
            <div class="admit-card-compact-row"><span>Section</span><b>:</b><strong><?= View::escape((string) $student['section_name']) ?></strong></div>
            <?php if ($studentGroup !== ''): ?><div class="admit-card-compact-row"><span>Group</span><b>:</b><strong><?= View::escape($studentGroup) ?></strong></div><?php endif; ?>
            <div class="admit-card-compact-row"><span>Roll</span><b>:</b><strong><?= (int) $student['roll_no'] ?></strong></div>
            <?php if ($studentSession !== ''): ?><div class="admit-card-compact-row"><span>Session</span><b>:</b><strong><?= View::escape($studentSession) ?></strong></div><?php endif; ?>
            <div class="admit-card-compact-row"><span>Exam Name</span><b>:</b><strong><?= View::escape($examName) ?></strong></div>
        </div>
        <div class="admit-card-compact-signatures">
            <div class="admit-card-compact-signature"><?php if (($signature = $signatureUrl('class_teacher_signature')) !== ''): ?><img src="<?= View::escape($signature) ?>" alt="Class teacher signature"><?php endif; ?><span>Class Teacher Signature</span></div>
            <div class="admit-card-compact-signature"><?php if (($signature = $signatureUrl('head_teacher_signature')) !== ''): ?><img src="<?= View::escape($signature) ?>" alt="Authorized signature"><?php endif; ?><span>Authorized Signature</span></div>
            <div class="admit-card-compact-signature"><?php if (($signature = $signatureUrl('principal_signature')) !== ''): ?><img src="<?= View::escape($signature) ?>" alt="Principal signature"><?php endif; ?><span>Principal Signature</span></div>
        </div>
    </article>
</div>
