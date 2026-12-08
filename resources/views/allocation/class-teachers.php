<?php
/**
 * Who is in charge of each class.
 *
 * @var array<int, array<string, mixed>> $classes
 * @var array<int, string> $teachers
 */
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;
?>
<div class="w-full max-w-none">
    <h1 class="text-3xl font-semibold">Class teachers</h1>
    <p class="mt-1 text-sm text-white">Assign one teacher to each class. The signature is synced from the teacher record and used on result sheets.</p>

    <section class="mt-7 overflow-hidden rounded-2xl border border-green-900/60 bg-[#0b3425]/80">
        <div class="overflow-x-auto">
            <table class="admit-list-table w-full min-w-[560px] text-left text-sm">
                <thead class="bg-green-950/40 text-sm uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Class</th>
                        <th class="px-5 py-3 font-medium">Current teacher</th>
                        <th class="px-5 py-3 font-medium">Class teacher and signature</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-green-900/50">
                <?php if ($classes === []): ?>
                    <tr><td colspan="3" class="px-5 py-10 text-center text-slate-500">No classes have been set up yet.</td></tr>
                <?php else: foreach ($classes as $row): ?>
                    <tr>
                        <td class="px-5 py-2">
                            <p class="font-medium"><?= View::escape((string) $row['class_name']) ?></p>
                            <p class="mt-0.5 text-xs text-slate-500">Level <?= (int) $row['numeric_level'] ?></p>
                        </td>
                        <td class="px-5 py-2">
                            <?php if ((string) $row['teacher_name'] !== ''): ?>
                                <p class="text-slate-200"><?= View::escape((string) $row['teacher_name']) ?></p>
                                <?php if ((string) ($row['teacher_employee_id'] ?? '') !== ''): ?><p class="mt-0.5 text-xs text-slate-400"><?= View::escape((string) $row['teacher_employee_id']) ?></p><?php endif; ?>
                                <?php if ((string) $row['subject_name'] !== ''): ?><p class="mt-0.5 text-xs text-slate-500"><?= View::escape((string) $row['subject_name']) ?> subject assignment</p><?php endif; ?>
                            <?php else: ?>
                                <span class="text-slate-500">Not assigned</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-5 py-2">
                            <form method="post" action="<?= Url::to('/class-teachers/update') ?>" class="grid gap-3 xl:grid-cols-[minmax(220px,1fr)_minmax(170px,auto)_auto] xl:items-center">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="class_id" value="<?= (int) $row['class_id'] ?>">
                                <label class="sr-only" for="teacher-<?= (int) $row['class_id'] ?>">Class teacher for <?= View::escape((string) $row['class_name']) ?></label>
                                <select id="teacher-<?= (int) $row['class_id'] ?>" name="teacher_id" class="flex-1 rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                                    <option value="0">Nobody</option>
                                    <?php foreach ($teachers as $id => $teacher): ?>
                                        <?php $teacherSignaturePath = (string) ($teacherSignatures[$id] ?? ''); $teacherSignatureUrl = $teacherSignaturePath !== '' ? Url::to('/uploads/file?path=' . rawurlencode($teacherSignaturePath)) : ''; ?>
                                        <option value="<?= (int) $id ?>" data-signature-url="<?= View::escape($teacherSignatureUrl) ?>"<?= (int) $row['teacher_id'] === (int) $id ? ' selected' : '' ?>><?= View::escape($teacher['name']) ?><?= $teacher['employee_id'] !== '' ? ' · ' . View::escape($teacher['employee_id']) : '' ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php $signaturePath = (string) ($row['class_teacher_signature'] ?? ''); ?>
                                <div class="flex min-h-10 items-center gap-2" data-class-teacher-signature>
                                    <?php if ($signaturePath !== ''): ?>
                                        <img data-signature-preview src="<?= Url::to('/uploads/file?path=' . rawurlencode($signaturePath)) ?>" alt="Class teacher signature" title="Signature from teacher details" class="h-9 w-20 rounded border border-green-100/20 bg-white p-1 object-contain">
                                        <span data-signature-empty hidden class="text-xs text-slate-500">No signature on teacher record</span>
                                    <?php else: ?>
                                        <img data-signature-preview hidden alt="Class teacher signature" title="Signature from teacher details" class="h-9 w-20 rounded border border-green-100/20 bg-white p-1 object-contain">
                                        <span data-signature-empty class="text-xs text-amber-300">Upload signature on teacher details</span>
                                    <?php endif; ?>
                                </div>
                                <button class="rounded-lg border border-slate-700 px-3 py-2 text-xs hover:border-teal-400">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<script>
document.querySelectorAll('[data-class-teacher-signature]').forEach(preview => {
    const form = preview.closest('form');
    const select = form?.querySelector('select[name="teacher_id"]');
    const image = preview.querySelector('[data-signature-preview]');
    const empty = preview.querySelector('[data-signature-empty]');
    if (!select || !image || !empty) return;
    select.addEventListener('change', () => {
        const src = select.selectedOptions[0]?.dataset.signatureUrl || '';
        image.src = src;
        image.hidden = !src;
        empty.hidden = Boolean(src);
    });
});
</script>
