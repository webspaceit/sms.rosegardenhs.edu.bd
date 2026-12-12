<?php
/**
 * The teacher allocation matrix.
 *
 * @var array<int, array<string, mixed>> $rows
 * @var array<int, string> $classes
 * @var array<int, string> $availableSubjects
 * @var array<int, array{name: string, employee_id: string, designation: string, department: string, photo: string, label: string}> $teachers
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
                    <span role="button" tabindex="0" data-allocation-drag-handle aria-label="Drag to reorder <?= View::escape((string) $row['subject_name']) ?>" title="Drag to reorder" class="shrink-0 cursor-grab select-none touch-none px-1 py-2 text-lg leading-none text-slate-400 hover:text-white active:cursor-grabbing">⠿</span>
                    <span class="w-64 shrink-0 whitespace-nowrap">
                        <span class="block font-medium"><?= View::escape((string) $row['subject_name']) ?></span>
                        <span class="font-mono text-[10px] text-slate-500"><?= View::escape((string) ($row['code'] ?? $row['catalog_code'] ?? '')) ?></span>
                    </span>
                    <label class="sr-only" for="subject-code-<?= (int) $row['subject_id'] ?>">Numeric code for <?= View::escape((string) $row['subject_name']) ?></label>
                    <input id="subject-code-<?= (int) $row['subject_id'] ?>" name="subject_codes[<?= (int) $row['subject_id'] ?>]" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="20" value="<?= View::escape((string) ($row['code'] ?? '')) ?>" placeholder="Numeric code" title="Numbers only; must be unique in this campus" data-subject-code-input data-subject-id="<?= (int) $row['subject_id'] ?>" data-class-id="<?= (int) $classId ?>" class="w-32 shrink-0 rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                    <label class="sr-only" for="category-<?= (int) $row['subject_id'] ?>">Category for <?= View::escape((string) $row['subject_name']) ?></label>
                    <select id="category-<?= (int) $row['subject_id'] ?>" name="assignment_categories[<?= (int) $row['subject_id'] ?>]" class="w-40 shrink-0 rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                        <?php foreach ($assignmentCategories as $category): ?>
                            <option value="<?= View::escape($category) ?>"<?= (string) ($row['assignment_category'] ?? 'Main Subject') === $category ? ' selected' : '' ?>><?= View::escape($category) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label class="sr-only" for="teacher-<?= (int) $row['subject_id'] ?>">Teacher for <?= View::escape((string) $row['subject_name']) ?></label>
                    <?php $selectedTeacher = $teachers[(int) ($row['teacher_id'] ?? 0)] ?? null; ?>
                    <div class="relative w-72 shrink-0" data-allocation-teacher-picker="<?= (int) $row['subject_id'] ?>">
                        <input type="hidden" id="teacher-<?= (int) $row['subject_id'] ?>" name="subjects[<?= (int) $row['subject_id'] ?>]" value="<?= $selectedTeacher !== null ? (int) ($row['teacher_id'] ?? 0) : 0 ?>" data-allocation-teacher-value>
                        <button type="button" aria-haspopup="listbox" aria-expanded="false" aria-label="Choose teacher for <?= View::escape((string) $row['subject_name']) ?>" data-allocation-teacher-toggle class="allocation-teacher-toggle flex w-full items-center gap-2.5 rounded-lg border border-emerald-200/15 bg-[#082f2a] px-3 py-2 text-left text-sm text-slate-100 transition hover:border-emerald-200/35 hover:bg-[#0a3931] focus-visible:outline focus-visible:outline-2 focus-visible:outline-emerald-300">
                            <span aria-hidden="true" class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-emerald-300/10 text-emerald-200">
                                <svg viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4"><path d="M10 10a3.25 3.25 0 1 0 0-6.5A3.25 3.25 0 0 0 10 10Zm0 1.5c-3.03 0-5.5 1.57-5.5 3.5v.5h11v-.5c0-1.93-2.47-3.5-5.5-3.5Z"/></svg>
                            </span>
                            <span data-allocation-teacher-label class="min-w-0 flex-1 truncate font-medium"><?= View::escape($selectedTeacher['label'] ?? 'Unassigned') ?></span>
                            <span class="ml-auto flex shrink-0 items-center gap-2">
                                <span data-allocation-teacher-pending hidden class="rounded-full border border-amber-200/20 bg-amber-300/10 px-2 py-0.5 text-[10px] font-semibold tracking-wide text-amber-100">Unsaved</span>
                                <span aria-hidden="true" class="grid h-6 w-6 place-items-center rounded-md border border-emerald-100/10 bg-black/10 text-emerald-100/70 transition">
                                    <svg viewBox="0 0 20 20" fill="none" class="h-3.5 w-3.5"><path d="m5.5 7.5 4.5 4.5 4.5-4.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </span>
                            </span>
                        </button>
                        <div aria-label="Choose teacher for <?= View::escape((string) $row['subject_name']) ?>" data-allocation-teacher-list data-allocation-subject-id="<?= (int) $row['subject_id'] ?>" hidden class="z-[110] w-[min(24rem,85vw)] rounded-xl border border-emerald-200/20 bg-[#082f2a] p-1.5 shadow-xl">
                            <input type="search" aria-label="Search teachers" placeholder="Search by name or ID…" autocomplete="off" data-allocation-teacher-search class="mb-1.5 w-full rounded-lg border border-emerald-200/15 bg-[#062722] px-3 py-2 text-sm text-slate-100 placeholder:text-slate-400 focus:border-emerald-300/50 focus:outline-none focus:ring-2 focus:ring-emerald-300/10">
                            <div role="listbox" aria-label="Teachers" data-allocation-teacher-options class="max-h-64 overflow-y-auto">
                            <button type="button" role="option" aria-selected="<?= $selectedTeacher === null ? 'true' : 'false' ?>" data-allocation-teacher-option data-teacher-value="0" data-teacher-label="Unassigned" class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm text-slate-300 hover:bg-emerald-300/10 focus:bg-emerald-300/10 focus:outline-none"><span>Unassigned</span><span data-teacher-option-check<?= $selectedTeacher === null ? '' : ' hidden' ?> aria-hidden="true" class="text-emerald-200">✓</span></button>
                            <?php foreach ($teachers as $id => $teacher): ?>
                                <?php $photoUrl = $teacher['photo'] !== '' ? Url::to('/uploads/file?path=' . rawurlencode($teacher['photo'])) : ''; ?>
                                <button type="button" role="option" aria-selected="<?= (int) ($row['teacher_id'] ?? 0) === (int) $id ? 'true' : 'false' ?>" data-allocation-teacher-option data-teacher-value="<?= (int) $id ?>" data-teacher-label="<?= View::escape($teacher['label']) ?>" data-teacher-name="<?= View::escape($teacher['name']) ?>" data-teacher-employee-id="<?= View::escape($teacher['employee_id']) ?>" data-teacher-designation="<?= View::escape($teacher['designation']) ?>" data-teacher-department="<?= View::escape($teacher['department']) ?>" data-teacher-photo="<?= View::escape($photoUrl) ?>" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left hover:bg-emerald-300/10 focus:bg-emerald-300/10 focus:outline-none" tabindex="-1">
                                    <?php if ($photoUrl !== ''): ?>
                                        <img src="<?= View::escape($photoUrl) ?>" alt="" loading="lazy" class="h-8 w-8 shrink-0 rounded-full border border-white/10 object-cover">
                                    <?php else: ?>
                                        <span aria-hidden="true" class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-emerald-300/10 text-xs font-semibold text-emerald-100"><?= View::escape(mb_strtoupper(mb_substr($teacher['name'], 0, 1))) ?></span>
                                    <?php endif; ?>
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm text-slate-100"><?= View::escape($teacher['name']) ?></span>
                                        <span class="block truncate text-[11px] text-slate-400"><?= View::escape($teacher['employee_id']) ?></span>
                                    </span>
                                    <span data-teacher-option-check<?= (int) ($row['teacher_id'] ?? 0) === (int) $id ? '' : ' hidden' ?> aria-hidden="true" class="ml-auto text-emerald-200">✓</span>
                                </button>
                            <?php endforeach; ?>
                            <p data-allocation-teacher-empty hidden class="px-3 py-3 text-sm text-slate-400">No teachers match your search.</p>
                            </div>
                        </div>
                    </div>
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
<script src="<?= Url::to('/assets/allocation-teachers.js?v=20261212-picker-scroll-anchor') ?>" defer></script>
