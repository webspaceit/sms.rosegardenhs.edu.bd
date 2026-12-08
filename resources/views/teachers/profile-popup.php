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
    .teacher-reference-layout{grid-template-columns:17rem minmax(0,1fr)}
    @media(max-width:900px){.teacher-reference-layout{grid-template-columns:14rem minmax(0,1fr)}}
    @media(max-width:640px){.teacher-reference-layout{grid-template-columns:minmax(0,1fr)}}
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
        body:has(#teacher-detail-print) #teacher-detail-print .student-reference-panel[hidden]{display:block!important}
        body:has(#teacher-detail-print) #teacher-detail-print .student-reference-panel[data-teacher-panel="documents"]{display:none!important}
        body:has(#teacher-detail-print) #teacher-detail-print .student-reference-panel{min-height:0!important}
        body:has(#teacher-detail-print) #teacher-detail-print .student-reference-layout{gap:2mm!important}
        body:has(#teacher-detail-print) #teacher-detail-print .student-reference-identity{padding:3mm!important}
        body:has(#teacher-detail-print) #teacher-detail-print .student-reference-facts>div{gap:1mm!important;padding:1.3mm 2mm!important;font-size:8pt!important}
        body:has(#teacher-detail-print) #teacher-detail-print .student-reference-panel-heading{padding:2mm 3mm!important}
        body:has(#teacher-detail-print) #teacher-detail-print .student-reference-panel-heading p{display:none!important}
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

    <div class="student-reference-layout teacher-reference-layout">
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
                <button type="button" role="tab" id="teacher-tab-profile" aria-controls="teacher-panel-profile" aria-selected="true" tabindex="0" data-teacher-tab="profile">Profile</button>
                <button type="button" role="tab" id="teacher-tab-address" aria-controls="teacher-panel-address" aria-selected="false" tabindex="-1" data-teacher-tab="address">Address</button>
                <button type="button" role="tab" id="teacher-tab-signatures" aria-controls="teacher-panel-signatures" aria-selected="false" tabindex="-1" data-teacher-tab="signatures">Signatures</button>
                <button type="button" role="tab" id="teacher-tab-documents" aria-controls="teacher-panel-documents" aria-selected="false" tabindex="-1" data-teacher-tab="documents">Documents</button>
            </nav>
            <div class="student-reference-panel" role="tabpanel" id="teacher-panel-profile" aria-labelledby="teacher-tab-profile" data-teacher-panel="profile">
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
                </div>
            </div>
            <div class="student-reference-panel" role="tabpanel" id="teacher-panel-address" aria-labelledby="teacher-tab-address" data-teacher-panel="address" hidden>
                <div class="student-reference-panel-heading"><h2>Address</h2><p>Contact address for this teacher</p></div>
                <div class="student-reference-rows"><div class="student-reference-row<?= trim((string) ($teacher['address'] ?? '')) === '' ? ' teacher-print-hide' : '' ?>"><span class="teacher-print-hide">Address</span><strong><?= nl2br($value($teacher['address'] ?? null)) ?></strong></div></div>
            </div>
            <div class="student-reference-panel" role="tabpanel" id="teacher-panel-signatures" aria-labelledby="teacher-tab-signatures" data-teacher-panel="signatures" hidden>
                <div class="student-reference-panel-heading"><h2>Signatures</h2><p>Teacher and assigned class signatures</p></div>
                <div class="student-reference-rows">
                    <div class="student-reference-row<?= empty($teacher['teacher_signature']) ? ' teacher-print-hide' : '' ?>"><span class="teacher-print-hide">Teacher signature</span><strong>
                        <?php if (!empty($teacher['teacher_signature'])): ?><a href="<?= View::escape($fileUrl($teacher['teacher_signature'])) ?>" target="_blank" rel="noopener"><img src="<?= View::escape($fileUrl($teacher['teacher_signature'])) ?>" alt="Signature of <?= $value($teacher['name'] ?? 'teacher') ?>" class="student-reference-photo" style="width:10rem;height:3.5rem;object-fit:contain;background:#fff"></a>
                        <?php else: ?>—<?php endif; ?>
                    </strong></div>
                    <?php foreach ($classSignatures as $signature): ?>
                        <div class="student-reference-row"><span class="teacher-print-hide"><?= View::escape((string) ($signature['class_name'] ?? 'Class')) ?> teacher signature</span><strong><a href="<?= View::escape($fileUrl($signature['signature'])) ?>" target="_blank" rel="noopener"><img src="<?= View::escape($fileUrl($signature['signature'])) ?>" alt="Class teacher signature for <?= View::escape((string) ($signature['class_name'] ?? 'class')) ?>" class="student-reference-photo" style="width:10rem;height:3.5rem;object-fit:contain;background:#fff"></a></strong></div>
                    <?php endforeach; ?>
                    <?php if ($classSignatures === []): ?><div class="student-reference-row teacher-print-hide"><span>Class teacher signatures</span><strong>—</strong></div><?php endif; ?>
                </div>
            </div>
            <div class="student-reference-panel" role="tabpanel" id="teacher-panel-documents" aria-labelledby="teacher-tab-documents" data-teacher-panel="documents" hidden>
                <div class="student-reference-panel-heading"><h2>Documents</h2><p>Files attached to this teacher record</p></div>
                <div class="student-reference-table-wrap">
                    <table><thead><tr><th>Document</th><th>File type</th><th>Action</th></tr></thead><tbody>
                        <?php if (!empty($teacher['teacher_cv'])): ?><tr><td>Curriculum vitae</td><td>PDF</td><td><a href="<?= View::escape($fileUrl($teacher['teacher_cv'])) ?>" target="_blank" rel="noopener">View CV</a></td></tr>
                        <?php else: ?><tr><td colspan="3" class="student-reference-empty">No documents uploaded.</td></tr><?php endif; ?>
                    </tbody></table>
                </div>
            </div>
        </section>
    </div>
</div>
<script>
(() => {
    const tabs = document.querySelectorAll('[data-teacher-tab]');
    const panels = document.querySelectorAll('[data-teacher-panel]');
    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const selected = tab.dataset.teacherTab;
            tabs.forEach((item) => {
                const active = item === tab;
                item.setAttribute('aria-selected', active ? 'true' : 'false');
                item.tabIndex = active ? 0 : -1;
            });
            panels.forEach((panel) => { panel.hidden = panel.dataset.teacherPanel !== selected; });
        });
        tab.addEventListener('keydown', (event) => {
            if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
            event.preventDefault();
            const list = Array.from(tabs);
            const offset = event.key === 'ArrowRight' ? 1 : -1;
            list[(list.indexOf(tab) + offset + list.length) % list.length].focus();
        });
    });
})();
</script>
