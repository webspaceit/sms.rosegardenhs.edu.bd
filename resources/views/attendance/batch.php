<?php
/**
 * Batch attendance marking.
 *
 * @var array<int, string> $classes
 * @var array<int, string> $sections
 * @var array<int, array<string, mixed>> $students
 * @var array<int, array<string, mixed>> $existing
 */
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;

$statuses = ['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late', 'half_day' => 'Half day', 'leave' => 'Leave'];
?>
<div class="mx-auto max-w-6xl">
    <h1 class="text-3xl font-semibold">Batch attendance</h1>
    <p class="mt-1 text-sm text-white">Pick a class and date, then mark every student in one go. Saving again for the same day updates the earlier marks.</p>

    <form method="get" action="<?= Url::to('/batch-attendance') ?>" class="mt-7 grid gap-3 rounded-2xl border border-green-900/60 bg-[#0b3425]/80 p-4 sm:grid-cols-2 xl:grid-cols-4">
        <label class="text-sm">
            <span class="mb-1.5 block text-slate-300">Class</span>
            <select name="class_id" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm">
                <option value="0">Select a class</option>
                <?php foreach ($classes as $id => $name): ?>
                    <option value="<?= (int) $id ?>"<?= $classId === (int) $id ? ' selected' : '' ?>><?= View::escape($name) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="text-sm">
            <span class="mb-1.5 block text-slate-300">Section</span>
            <select name="section_id" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm">
                <option value="0">All sections</option>
                <?php foreach ($sections as $id => $name): ?>
                    <option value="<?= (int) $id ?>"<?= $sectionId === (int) $id ? ' selected' : '' ?>><?= View::escape($name) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="text-sm">
            <span class="mb-1.5 block text-slate-300">Date</span>
            <input type="date" name="date" value="<?= View::escape($date) ?>" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm">
        </label>
        <div class="flex items-end">
            <button class="w-full rounded-lg border border-slate-700 px-4 py-2.5 text-sm font-medium hover:border-teal-400">Load students</button>
        </div>
    </form>

    <?php if ($students === []): ?>
        <div class="mt-6 rounded-2xl border border-dashed border-slate-700 p-10 text-center text-sm text-slate-500">
            Choose a class to list its students.
        </div>
    <?php else: ?>
        <form method="post" action="<?= Url::to('/batch-attendance') ?>" class="mt-6">
            <?= Csrf::field() ?>
            <input type="hidden" name="class_id" value="<?= (int) $classId ?>">
            <input type="hidden" name="section_id" value="<?= (int) $sectionId ?>">
            <input type="hidden" name="date" value="<?= View::escape($date) ?>">

            <section class="overflow-hidden rounded-2xl border border-green-900/60 bg-[#0b3425]/80" data-face-attendance-root data-roster="<?= View::escape((string) json_encode(array_values(array_map(static function (array $student): array { return ['id' => (int) $student['id'], 'name' => (string) $student['name'], 'reference' => (string) $student['student_id'], 'details' => 'Roll ' . (int) $student['roll_no'], 'photo_url' => !empty($student['photo']) ? Url::to('/uploads/file?path=' . rawurlencode((string) $student['photo'])) : '']; }, array_filter($students, static fn (array $student): bool => !empty($student['photo'])))), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>" data-model-base="<?= View::escape(Url::to('/assets/face-attendance/models/')) ?>">
                <div class="flex items-center justify-between border-b border-green-900/60 px-5 py-4">
                    <div>
                        <h2 class="font-semibold"><?= count($students) ?> student(s)</h2>
                        <p class="mt-1 text-xs text-slate-500">Attendance for <?= View::escape($date) ?></p>
                    </div>
                    <div class="flex items-center gap-2">
                        <?php if (array_filter($students, static fn (array $student): bool => !empty($student['photo'])) !== []): ?>
                            <button type="button" data-face-attendance-open class="rounded-lg border border-emerald-200/20 bg-emerald-300/10 px-3 py-2 text-xs font-semibold text-emerald-100 hover:bg-emerald-300/15">Scan face</button>
                        <?php endif; ?>
                        <button type="button" data-mark-all="present" class="rounded-lg border border-slate-700 px-3 py-2 text-xs hover:border-teal-400">Mark all present</button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="admit-list-table w-full min-w-[720px] text-left text-sm">
                        <thead class="bg-green-950/40 text-sm uppercase tracking-wide text-slate-500">
                            <tr data-attendance-student-row="<?= $studentId ?>" data-face-person-row="<?= $studentId ?>">
                                <th class="px-5 py-3 font-medium">Roll</th>
                                <th class="px-5 py-3 font-medium">Student</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium">Remarks</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-green-900/50">
                        <?php foreach ($students as $student): ?>
                            <?php
                            $studentId = (int) $student['id'];
                            $current = $existing[$studentId]['status'] ?? 'present';
                            ?>
                            <tr>
                                <td class="px-5 py-2 text-white"><?= (int) $student['roll_no'] ?></td>
                                <td class="px-5 py-2">
                                    <p class="font-medium"><?= View::escape($student['name']) ?></p>
                                    <p class="mt-0.5 text-xs text-slate-500"><?= View::escape($student['student_id']) ?></p>
                                </td>
                                <td class="px-5 py-2">
                                    <label class="sr-only" for="status-<?= $studentId ?>">Status for <?= View::escape($student['name']) ?></label>
                                    <select id="status-<?= $studentId ?>" name="status[<?= $studentId ?>]" class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                                        <?php foreach ($statuses as $value => $label): ?>
                                            <option value="<?= $value ?>"<?= $current === $value ? ' selected' : '' ?>><?= $label ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="px-5 py-2">
                                    <label class="sr-only" for="remark-<?= $studentId ?>">Remarks</label>
                                    <input id="remark-<?= $studentId ?>" name="remarks[<?= $studentId ?>]" value="<?= View::escape((string) ($existing[$studentId]['remarks'] ?? '')) ?>" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                                    <span data-face-attendance-confirmed hidden class="mt-1 inline-flex rounded-full border border-emerald-200/20 bg-emerald-300/10 px-2 py-0.5 text-[10px] font-medium text-emerald-100">Face checked</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end border-t border-slate-800 px-5 py-4">
                    <button class="rounded-lg bg-teal-400 px-5 py-2.5 text-sm font-semibold text-slate-950 hover:bg-teal-300">Save attendance</button>
                </div>
            </section>
        </form>

        <dialog data-face-attendance-dialog class="w-[min(48rem,calc(100vw-2rem))] rounded-2xl border border-emerald-200/20 bg-[#082f2a] p-0 text-white shadow-2xl backdrop:bg-slate-950/75">
            <div class="flex items-start justify-between border-b border-emerald-100/10 px-5 py-4">
                <div>
                    <h2 class="text-lg font-semibold">Face assisted attendance</h2>
                    <p class="mt-1 text-sm text-emerald-100/70">The camera stays on this device. No camera image or face template is saved.</p>
                </div>
                <button type="button" data-face-attendance-close aria-label="Close camera" class="grid h-9 w-9 place-items-center rounded-lg border border-white/10 text-white/70 hover:bg-white/5">×</button>
            </div>
            <div class="grid gap-4 p-5 md:grid-cols-[minmax(0,1.35fr)_minmax(14rem,.9fr)]">
                <div class="relative overflow-hidden rounded-xl border border-emerald-100/15 bg-black">
                    <video data-face-attendance-video autoplay muted playsinline class="aspect-video w-full object-cover"></video>
                    <div class="absolute inset-x-0 bottom-0 bg-black/60 px-3 py-2 text-xs text-white/90" data-face-attendance-status>Camera is off.</div>
                </div>
                <div class="flex min-h-48 flex-col rounded-xl border border-emerald-100/10 bg-white/[.03] p-4">
                    <p class="text-sm font-semibold">Check-in steps</p>
                    <p class="mt-2 text-xs leading-5 text-emerald-100/70">Start the camera and have one student look toward it. Check the displayed student details, then confirm before marking them present. Students without usable profile photos can still be marked manually.</p>
                    <div data-face-attendance-candidate hidden class="mt-4 rounded-lg border border-emerald-200/20 bg-emerald-300/[.06] p-3">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-emerald-200">Possible match — verify the student</p>
                        <p data-face-candidate-name class="mt-2 font-semibold"></p>
                        <p data-face-candidate-id class="mt-0.5 text-xs text-emerald-100/70"></p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <button type="button" data-face-attendance-confirm class="rounded-lg bg-emerald-300 px-3 py-2 text-xs font-semibold text-emerald-950 hover:bg-emerald-200">Confirm present</button>
                            <button type="button" data-face-attendance-reject class="rounded-lg border border-white/15 px-3 py-2 text-xs font-medium text-white/85 hover:bg-white/5">Not this student</button>
                        </div>
                    </div>
                    <button type="button" data-face-attendance-start class="mt-auto rounded-lg border border-emerald-200/20 bg-emerald-300/10 px-4 py-2.5 text-sm font-semibold text-emerald-100 hover:bg-emerald-300/15">Start camera and prepare class</button>
                </div>
            </div>
            <div class="flex items-center justify-between gap-3 border-t border-emerald-100/10 px-5 py-3 text-xs text-emerald-100/60">
                <span>Matches are suggestions. Staff must verify each student.</span>
                <button type="button" data-face-attendance-stop class="rounded-lg border border-white/10 px-3 py-2 font-medium text-white/80 hover:bg-white/5">Stop camera</button>
            </div>
        </dialog>

        <script src="<?= View::escape(Url::to('/assets/face-attendance/human.js?v=3.3.6')) ?>" defer></script>
        <script src="<?= View::escape(Url::to('/assets/face-attendance.js?v=20261213')) ?>" defer></script>

        <script>
        (() => {
            const button = document.querySelector('[data-mark-all]');
            if (!button) return;
            button.addEventListener('click', () => {
                document.querySelectorAll('select[name^="status["]').forEach((select) => {
                    select.value = button.dataset.markAll;
                });
            });
        })();
        </script>
    <?php endif; ?>
</div>
