<?php
/** @var array<int,array<string,mixed>> $children */
/** @var array<string,mixed>|null $selected */
/** @var array<string,mixed> $summary */
/** @var array<string,mixed> $monthSummary */
/** @var array<int,array<string,mixed>> $records */
/** @var string $month */
use App\Core\Url;
use App\Core\View;
?>
<div>
    <p class="font-mono text-xs uppercase tracking-[0.2em] text-green-300/80">Parent portal · Attendance</p>
    <h1 class="mt-2 text-3xl font-semibold">Attendance report</h1>
    <p class="mt-1 text-sm text-emerald-100/60">Review your child's attendance by month.</p>
</div>

<?php if ($children === [] || $selected === null): ?>
    <div class="mt-6 rounded-2xl border border-dashed border-white/10 p-10 text-center text-sm text-emerald-100/60">No student is linked to your account yet. Please contact the school office.</div>
<?php else: ?>
    <form method="get" action="<?= Url::to('/portal/parent/attendance') ?>" class="mt-6 flex flex-wrap items-end gap-3 rounded-2xl border border-white/10 bg-white/[0.03] p-4">
        <label class="text-sm"><span class="mb-1.5 block text-emerald-100/60">Child</span>
            <select name="child" onchange="this.form.submit()" class="min-w-56 rounded-lg border border-white/10 px-3 py-2.5 text-sm">
                <?php foreach ($children as $child): ?><option value="<?= (int) $child['id'] ?>"<?= (int) $selected['id'] === (int) $child['id'] ? ' selected' : '' ?>><?= View::escape((string) $child['name']) ?> — <?= View::escape((string) $child['class_name']) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label class="text-sm"><span class="mb-1.5 block text-emerald-100/60">Month</span><input type="month" name="month" value="<?= View::escape($month) ?>" onchange="this.form.submit()" class="rounded-lg border border-white/10 px-3 py-2.5 text-sm"></label>
    </form>

    <div class="mt-5 grid gap-4 sm:grid-cols-3">
        <article class="rounded-2xl border border-white/10 bg-white/[0.03] p-5"><p class="text-sm text-emerald-100/50">Selected month</p><p class="mt-2 text-3xl font-semibold text-green-200"><?= (float) ($monthSummary['percent'] ?? 0) ?>%</p><p class="mt-2 text-xs text-emerald-100/50"><?= (int) ($monthSummary['present'] ?? 0) ?> present of <?= (int) ($monthSummary['total'] ?? 0) ?> marked days</p></article>
        <article class="rounded-2xl border border-white/10 bg-white/[0.03] p-5"><p class="text-sm text-emerald-100/50">Overall attendance</p><p class="mt-2 text-3xl font-semibold text-sky-200"><?= (float) ($summary['percent'] ?? 0) ?>%</p><p class="mt-2 text-xs text-emerald-100/50"><?= (int) ($summary['total'] ?? 0) ?> recorded days</p></article>
        <article class="rounded-2xl border border-white/10 bg-white/[0.03] p-5"><p class="text-sm text-emerald-100/50">Absent / late</p><p class="mt-2 text-3xl font-semibold text-amber-200"><?= (int) ($summary['absent'] ?? 0) ?> / <?= (int) ($summary['late'] ?? 0) ?></p><p class="mt-2 text-xs text-emerald-100/50">Absences / late arrivals</p></article>
    </div>

    <section class="mt-6 overflow-hidden rounded-2xl border border-white/10 bg-white/[0.03]">
        <div class="border-b border-white/10 px-5 py-4"><h2 class="font-semibold"><?= View::escape((string) $selected['name']) ?> · Daily record</h2><p class="mt-1 text-xs text-emerald-100/50"><?= View::escape((string) $selected['student_id']) ?> · <?= View::escape((string) $selected['class_name']) ?> · <?= View::escape((string) $selected['section_name']) ?></p></div>
        <div class="overflow-x-auto"><table class="w-full min-w-[540px] text-left text-sm">
            <thead class="bg-white/[0.04] text-xs uppercase tracking-wider text-emerald-100/50"><tr><th class="px-5 py-3">Date</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Note</th></tr></thead>
            <tbody class="divide-y divide-white/5">
            <?php if ($records === []): ?><tr><td colspan="3" class="px-5 py-8 text-center text-emerald-100/50">No attendance is recorded for this month.</td></tr>
            <?php else: foreach ($records as $record): $status = (string) $record['status']; $tone = match ($status) { 'present' => 'bg-green-400/15 text-green-200', 'late' => 'bg-amber-400/15 text-amber-200', 'absent' => 'bg-rose-400/15 text-rose-200', 'half_day' => 'bg-sky-400/15 text-sky-200', default => 'bg-white/10 text-emerald-100/70' }; ?>
                <tr><td class="px-5 py-3"><?= View::escape(date('d M Y', strtotime((string) $record['date']))) ?></td><td class="px-5 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-semibold <?= $tone ?>"><?= View::escape(ucfirst(str_replace('_', ' ', $status))) ?></span></td><td class="px-5 py-3 text-emerald-100/60"><?= View::escape((string) ($record['remarks'] ?? '')) ?: '—' ?></td></tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table></div>
    </section>
<?php endif; ?>
