<?php
use App\Core\Url;
use App\Core\View;

$value = static fn (mixed $input): string => ($input !== null && trim((string) $input) !== '') ? View::escape($input) : '—';
$date = static function (mixed $input): string {
    if ($input === null || trim((string) $input) === '') return '—';
    try { return (new DateTimeImmutable((string) $input))->format('d-F-Y'); }
    catch (Throwable) { return (string) $input; }
};
$fileUrl = static fn (mixed $path): string => $path ? Url::to('/uploads/file?path=' . rawurlencode((string) $path)) : '';
$classSignatures = array_values(array_filter($signatures, static fn (array $signature): bool => !empty($signature['signature'])));
$photoUrl = $fileUrl($teacher['photo'] ?? null);
$experience = null;
if (!empty($teacher['joining_date'])) {
    try {
        $joined = new DateTimeImmutable((string) $teacher['joining_date']);
        $today = new DateTimeImmutable('today');
        if ($joined <= $today) {
            $elapsed = $joined->diff($today);
            $experience = $elapsed->y . ' years, ' . $elapsed->m . ' months, ' . $elapsed->d . ' days';
        }
    } catch (Throwable) {}
}
?>
<style>
    .teacher-detail-tabs [role=tab]{display:block;padding:.9rem .8rem .75rem;border-bottom:2px solid transparent;color:#bbf7d0;font-size:.84rem;white-space:nowrap}
    .teacher-detail-tabs [aria-selected=true]{border-bottom-color:#4ade80;color:#86efac}
    @page{size:A4 portrait;margin:10mm}
    @media print{
        body:has(#teacher-detail-print) *{visibility:hidden!important}
        body:has(#teacher-detail-print) #teacher-detail-print,body:has(#teacher-detail-print) #teacher-detail-print *{visibility:visible!important}
        body:has(#teacher-detail-print) #teacher-detail-print{position:absolute!important;top:0!important;left:0!important;width:100%!important;max-width:none!important;padding:0!important;background:#fff!important;color:#111827!important}
        body:has(#teacher-detail-print) #teacher-detail-print *{color:#111827!important;box-shadow:none!important}
        body:has(#teacher-detail-print) #teacher-detail-print .student-reference-topline,body:has(#teacher-detail-print) #teacher-detail-print .teacher-detail-actions{display:none!important}
        body:has(#teacher-detail-print) #teacher-detail-print .teacher-print-hide{display:none!important}
        body:has(#teacher-detail-print) #teacher-detail-print .student-reference-layout{grid-template-columns:55mm minmax(0,1fr)!important;gap:5mm!important}
        body:has(#teacher-detail-print) #teacher-detail-print .student-reference-card,body:has(#teacher-detail-print) #teacher-detail-print .student-reference-details{border:1px solid #cbd5e1!important;border-radius:3mm!important;background:#fff!important}
        body:has(#teacher-detail-print) #teacher-detail-print .student-reference-tabs{display:none!important}
        body:has(#teacher-detail-print) #teacher-detail-print .student-reference-row{min-height:0!important;padding:2mm 3mm!important;border-color:#cbd5e1!important;font-size:9pt!important}
        body:has(#teacher-detail-print) #teacher-detail-print .student-reference-row.student-reference-group{background:#ecfdf5!important}
        body:has(#teacher-detail-print) #teacher-detail-print .student-reference-identity{break-inside:avoid!important}
        body:has(#teacher-detail-print) #teacher-detail-print .student-reference-avatar{width:30mm!important;height:30mm!important}
        body:has(#teacher-detail-print) #teacher-detail-print .student-reference-facts>div{display:grid!important;grid-template-columns:minmax(0,1fr)!important;gap:1mm!important;min-width:0!important}
        body:has(#teacher-detail-print) #teacher-detail-print .student-reference-facts dt,body:has(#teacher-detail-print) #teacher-detail-print .student-reference-facts dd{min-width:0!important;text-align:left!important;overflow-wrap:anywhere!important;word-break:break-word!important}
    }
</style>
<div id="teacher-detail-print" class="mx-auto max-w-6xl">
    <header class="student-detail-web-header flex flex-wrap items-end justify-between gap-4">
        <div>
            <a href="<?= Url::to('/teachers') ?>" class="teacher-print-hide text-sm text-green-200/75 hover:text-green-100">← Teachers</a>
            <h1 class="mt-2 text-3xl font-semibold">Teacher details</h1>
            <p class="teacher-print-hide mt-1 text-sm text-white">Staff information and signatures</p>
        </div>
        <div class="teacher-detail-actions flex flex-wrap gap-2">
            <button type="button" class="form-action-button" onclick="window.print()">Print details</button>
            <button type="button" class="form-action-button" onclick="window.print()" title="Choose Save as PDF in the print dialog">Save as PDF</button>
            <a href="<?= Url::to('/teachers/edit?id=' . (int) $teacher['id']) ?>" class="form-action-button">Edit teacher</a>
            <a href="<?= Url::to('/teachers') ?>" class="rounded-lg border border-green-100/20 px-4 py-2.5 text-sm text-green-50/80 hover:border-green-200/40">Back to teachers</a>
        </div>
    </header>

    <div class="student-reference-topline">
        <div><a href="<?= Url::to('/teachers') ?>">Teachers</a><span>›</span><strong>Details</strong></div>
        <span class="student-reference-year">Employee ID: <?= $value($teacher['employee_id'] ?? null) ?></span>
    </div>

    <div class="student-reference-layout">
        <aside class="student-reference-card" aria-label="Teacher summary">
            <div class="student-reference-identity">
                <?php if ($photoUrl !== ''): ?>
                    <img src="<?= View::escape($photoUrl) ?>" alt="Photo of <?= $value($teacher['name'] ?? 'teacher') ?>" class="student-reference-avatar">
                <?php else: ?>
                    <div class="student-reference-avatar student-reference-initial"><?= View::escape(strtoupper(substr((string) ($teacher['name'] ?? 'T'), 0, 1))) ?></div>
                <?php endif; ?>
                <h2><?= $value($teacher['name'] ?? null) ?></h2>
                <p><?= $value($teacher['designation_name'] ?? null) ?></p>
                <p>Employee ID <strong><?= $value($teacher['employee_id'] ?? null) ?></strong></p>
            </div>
            <dl class="student-reference-facts">
                <div><dt>Department</dt><dd><?= $value($teacher['department_name'] ?? null) ?></dd></div>
                <div><dt>Shift</dt><dd><?= $value($teacher['shift_name'] ?? null) ?></dd></div>
                <div><dt>Gender</dt><dd><?= $value($teacher['gender'] ?? null) ?></dd></div>
                <div><dt>Phone</dt><dd><?= $value($teacher['phone'] ?? null) ?></dd></div>
                <div><dt>Email</dt><dd><?= $value($teacher['email'] ?? null) ?></dd></div>
            </dl>
        </aside>

        <section class="student-reference-details" aria-label="Teacher information">
            <nav class="student-reference-tabs teacher-detail-tabs" aria-label="Teacher record sections">
                <span role="tab" aria-selected="true">Profile</span>
            </nav>
            <div class="student-reference-panel">
                <div class="student-reference-rows">
                    <div class="student-reference-row student-reference-group"><strong>Personal and employment details</strong></div>
                    <?php foreach ([
                        'Employee ID' => $teacher['employee_id'] ?? null,
                        'Full name' => $teacher['name'] ?? null,
                        'National ID (NID)' => $teacher['nid'] ?? null,
                        'Designation' => $teacher['designation_name'] ?? null,
                        'Department' => $teacher['department_name'] ?? null,
                        'Shift' => $teacher['shift_name'] ?? null,
                        'Phone' => $teacher['phone'] ?? null,
                        'Email' => $teacher['email'] ?? null,
                        'Gender' => $teacher['gender'] ?? null,
                        'Date of birth' => $date($teacher['date_of_birth'] ?? null),
                        'B.Group' => $teacher['blood_group'] ?? null,
                        'Qualification' => $teacher['qualification'] ?? null,
                        'Experience' => $experience,
                        'Joining date' => $date($teacher['joining_date'] ?? null),
                    ] as $label => $detail): ?>
                        <div class="student-reference-row"><span><?= View::escape($label) ?></span><strong><?= $value($detail) ?></strong></div>
                    <?php endforeach; ?>
                    <div class="student-reference-row student-reference-group"><strong>Address</strong></div>
                    <div class="student-reference-row"><span>Address</span><strong><?= nl2br($value($teacher['address'] ?? null)) ?></strong></div>

                    <div class="student-reference-row student-reference-group" id="teacher-signatures"><strong>Signatures</strong></div>
                    <div class="student-reference-row"><span>Teacher signature</span><strong>
                        <?php if (!empty($teacher['teacher_signature'])): ?><a href="<?= View::escape($fileUrl($teacher['teacher_signature'])) ?>" target="_blank" rel="noopener"><img src="<?= View::escape($fileUrl($teacher['teacher_signature'])) ?>" alt="Signature of <?= $value($teacher['name'] ?? 'teacher') ?>" class="student-reference-photo" style="width:10rem;height:3.5rem;object-fit:contain;background:#fff"></a>
                        <?php else: ?>—<?php endif; ?>
                    </strong></div>
                    <?php foreach ($classSignatures as $signature): ?>
                        <div class="student-reference-row"><span><?= View::escape((string) ($signature['class_name'] ?? 'Class')) ?> teacher signature</span><strong><a href="<?= View::escape($fileUrl($signature['signature'])) ?>" target="_blank" rel="noopener"><img src="<?= View::escape($fileUrl($signature['signature'])) ?>" alt="Class teacher signature for <?= View::escape((string) ($signature['class_name'] ?? 'class')) ?>" class="student-reference-photo" style="width:10rem;height:3.5rem;object-fit:contain;background:#fff"></a></strong></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    </div>
</div>
