<?php
/**
 * The teacher allocation matrix.
 *
 * @var array<int, array<string, mixed>> $rows
 * @var array<int, string> $classes
 * @var array<int, string> $availableSubjects
 * @var array<int, string> $teachers
 * @var array<int, string> $assignmentCategories
 */
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;
?>
<div class="w-full min-w-0">
    <h1 class="text-3xl font-semibold">Subject and teacher allocation</h1>
    <p class="mt-1 text-sm text-white">Choose each class subject’s workbook category and assign its teacher.</p>

    <div class="mt-7 grid min-w-0 items-center gap-5 rounded-2xl border border-green-900/60 bg-[#0b3425]/80 p-4 xl:grid-cols-[minmax(16rem,0.8fr)_minmax(0,3.2fr)]">
        <form method="get" action="<?= Url::to('/allocation-matrix') ?>" class="flex min-w-0 items-center xl:border-r xl:border-green-900/60 xl:pr-5">
            <label class="w-full text-sm">
                <span class="mb-1.5 block text-slate-300">Class</span>
                <select name="class_id" onchange="this.form.submit()" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm">
                    <?php foreach ($classes as $id => $name): ?>
                        <option value="<?= (int) $id ?>"<?= $classId === (int) $id ? ' selected' : '' ?>><?= View::escape($name) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </form>

        <form method="post" action="<?= Url::to('/allocation-matrix/assign') ?>" class="grid min-w-0 items-center gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(20rem,1fr)]">
            <?= Csrf::field() ?>
            <input type="hidden" name="class_id" value="<?= (int) $classId ?>">
            <label class="block min-w-0 text-sm">
                <span class="mb-1.5 block text-slate-300">Add subjects to this class</span>
                <input type="search" data-subject-search="allocation-subject-options" placeholder="Search subjects…" autocomplete="off" class="mb-2 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                <select id="allocation-subject-options" name="subject_ids[]" multiple size="5" required class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                    <?php foreach ($availableSubjects as $id => $name): ?>
                        <option value="<?= (int) $id ?>"><?= View::escape($name) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="mt-1 block text-xs text-slate-500">Use Ctrl or Command to select multiple subjects.</span>
            </label>
            <div class="grid min-w-0 grid-cols-[minmax(0,1fr)_auto] items-end gap-3">
                <label class="block min-w-0 text-sm">
                    <span class="mb-1.5 block text-slate-300">Class category</span>
                    <select name="assignment_category" required class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm">
                        <?php foreach ($assignmentCategories as $category): ?>
                            <option value="<?= View::escape($category) ?>"><?= View::escape($category) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit"<?= $availableSubjects === [] ? ' disabled' : '' ?> class="whitespace-nowrap rounded-lg bg-teal-400 px-5 py-2.5 text-sm font-semibold text-slate-950 hover:bg-teal-300 disabled:cursor-not-allowed disabled:opacity-50">Add to class</button>
            </div>
            <?php if ($availableSubjects === []): ?><p class="text-xs text-slate-500 lg:col-span-2">All active subjects are already assigned to this class.</p><?php endif; ?>
        </form>
    </div>

    <form method="post" action="<?= Url::to('/allocation-matrix/update') ?>" class="mt-5" data-allocation-code-form data-allocation-sort-form data-existing-subject-codes="<?= View::escape((string) json_encode($usedSubjectCodes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
        <?= Csrf::field() ?>
        <input type="hidden" name="class_id" value="<?= (int) $classId ?>">

        <section class="overflow-hidden rounded-2xl border border-green-900/60 bg-[#0b3425]/80">
            <div class="border-b border-green-900/60 px-5 py-4">
                <h2 class="font-semibold"><?= count($rows) ?> subject(s)</h2>
                <p class="mt-1 text-xs text-slate-500">Drag subjects into your preferred order. Save allocation to keep the order, category, codes, and teacher assignments. Codes must be unique across this campus. Assessment subjects are excluded from scored totals.</p>
            </div>
            <div class="divide-y divide-green-900/50" data-allocation-sort-list>
            <?php if ($rows === []): ?>
                <p class="px-5 py-10 text-center text-sm text-slate-500">No subjects have been mapped to this class yet.</p>
            <?php else: foreach ($rows as $loopIndex => $row): ?>
                <div class="flex flex-nowrap items-center gap-3 overflow-x-auto px-5 py-3" data-allocation-sort-row data-subject-id="<?= (int) $row['subject_id'] ?>">
                    <input type="hidden" name="subject_order[]" value="<?= (int) $row['subject_id'] ?>">
                    <span data-allocation-order-number class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-teal-400/10 font-mono text-xs text-teal-200"><?= (int) $loopIndex + 1 ?></span>
                    <button type="button" data-allocation-drag-handle aria-label="Drag to reorder <?= View::escape((string) $row['subject_name']) ?>" title="Drag to reorder" class="shrink-0 cursor-grab touch-none rounded-md px-2 py-2 text-lg leading-none text-slate-400 hover:bg-white/5 hover:text-white active:cursor-grabbing">⠿</button>
                    <span class="w-64 shrink-0 whitespace-nowrap">
                        <span class="block font-medium"><?= View::escape((string) $row['subject_name']) ?></span>
                        <span class="font-mono text-[10px] text-slate-500"><?= View::escape((string) ($row['code'] ?? $row['catalog_code'] ?? '')) ?></span>
                    </span>
                    <label class="sr-only" for="subject-code-<?= (int) $row['subject_id'] ?>">Numeric code for <?= View::escape((string) $row['subject_name']) ?></label>
                    <input id="subject-code-<?= (int) $row['subject_id'] ?>" name="subject_codes[<?= (int) $row['subject_id'] ?>]" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="20" value="<?= View::escape((string) ($row['code'] ?? '')) ?>" placeholder="Numeric code" title="Numbers only; must be unique in this campus" data-subject-code-input data-subject-id="<?= (int) $row['subject_id'] ?>" data-class-id="<?= (int) $classId ?>" class="w-40 shrink-0 rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                    <label class="sr-only" for="category-<?= (int) $row['subject_id'] ?>">Category for <?= View::escape((string) $row['subject_name']) ?></label>
                    <select id="category-<?= (int) $row['subject_id'] ?>" name="assignment_categories[<?= (int) $row['subject_id'] ?>]" class="w-48 shrink-0 rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                        <?php foreach ($assignmentCategories as $category): ?>
                            <option value="<?= View::escape($category) ?>"<?= (string) ($row['assignment_category'] ?? 'Main Subject') === $category ? ' selected' : '' ?>><?= View::escape($category) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label class="sr-only" for="teacher-<?= (int) $row['subject_id'] ?>">Teacher for <?= View::escape((string) $row['subject_name']) ?></label>
                    <select id="teacher-<?= (int) $row['subject_id'] ?>" name="subjects[<?= (int) $row['subject_id'] ?>]" class="min-w-[220px] flex-1 rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                        <option value="0">Unassigned</option>
                        <?php foreach ($teachers as $id => $name): ?>
                            <option value="<?= (int) $id ?>"<?= (int) ($row['teacher_id'] ?? 0) === (int) $id ? ' selected' : '' ?>><?= View::escape($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ((int) ($row['is_class_teacher'] ?? 0) === 1): ?>
                        <span class="rounded-full bg-teal-400/10 px-2.5 py-1 text-xs text-teal-200">Class teacher</span>
                    <?php endif; ?>
                </div>
            <?php endforeach; endif; ?>
            </div>
            <div class="flex justify-end border-t border-slate-800 px-5 py-4">
                <button class="rounded-lg bg-teal-400 px-5 py-2.5 text-sm font-semibold text-slate-950 hover:bg-teal-300">Save allocation</button>
            </div>
        </section>
    </form>
</div>
