<?php
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;

$totalRows = array_sum(array_column($tableCounts, 'count'));
$sourceIsProtected = (int) ($source['is_main'] ?? 0) === 1;
?>
<section class="mx-auto max-w-5xl">
    <a href="<?= Url::to('/branches') ?>" class="text-sm text-emerald-200 hover:text-white">← Branches</a>
    <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[.16em] text-emerald-200/65">Campus data transfer</p>
            <h1 class="mt-2 text-3xl font-semibold text-white">Move existing data</h1>
            <p class="mt-2 max-w-3xl text-sm text-emerald-50/75">Move every record tagged to this campus into another active campus. The source campus remains in the system so you can delete it after the transfer.</p>
        </div>
        <span class="rounded-full border border-emerald-100/15 bg-emerald-950/50 px-3 py-1.5 text-xs font-semibold uppercase tracking-wide text-emerald-100"><?= View::escape($source['status']) ?></span>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
        <article class="rounded-2xl border border-green-900/60 bg-[#0b3425]/80 p-5">
            <h2 class="font-semibold text-white">Transfer summary</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex items-center justify-between gap-4"><dt class="text-emerald-100/60">From</dt><dd class="font-semibold text-white"><?= View::escape($source['name']) ?></dd></div>
                <div class="flex items-center justify-between gap-4"><dt class="text-emerald-100/60">Records to move</dt><dd class="font-semibold text-white"><?= number_format($totalRows) ?></dd></div>
            </dl>
            <div class="mt-5 rounded-xl border border-amber-200/15 bg-amber-950/20 p-4 text-sm text-amber-50/80">
                <p class="font-semibold text-amber-100">Before you continue</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    <li>All records assigned to this campus will be reassigned to the destination.</li>
                    <li>Academic groups, academic years, teacher designations, and compatible fee heads with matching names are merged into the destination. Different fee settings or class amounts must be reconciled first; any conflict cancels the whole transfer.</li>
                    <li>The campus itself will not be deleted. You can delete it separately after the move succeeds.</li>
                </ul>
            </div>
        </article>

        <article class="rounded-2xl border border-green-900/60 bg-[#0b3425]/80 p-5">
            <h2 class="font-semibold text-white">Choose a destination</h2>
            <?php if ($sourceIsProtected): ?>
                <p class="mt-3 rounded-xl border border-rose-200/20 bg-rose-950/25 p-4 text-sm text-rose-100">The main campus is protected and its data cannot be moved.</p>
            <?php elseif ($source['status'] !== 'inactive'): ?>
                <p class="mt-3 rounded-xl border border-amber-200/15 bg-amber-950/20 p-4 text-sm text-amber-50/80">Deactivate this campus first so new records are not added while you move its data.</p>
                <a href="<?= Url::to('/branches/edit?id=' . (int) $source['id']) ?>" class="mt-4 inline-flex rounded-lg border border-green-100/20 px-4 py-2.5 text-sm font-semibold text-white hover:bg-white/5">Edit campus status</a>
            <?php elseif ($targets === []): ?>
                <p class="mt-3 rounded-xl border border-amber-200/15 bg-amber-950/20 p-4 text-sm text-amber-50/80">There is no other active campus to receive these records.</p>
            <?php else: ?>
                <form method="post" action="<?= Url::to('/branches/transfer') ?>" data-no-ajax data-confirm="Move all records from <?= View::escape($source['name']) ?> to the selected campus? The entire transfer will roll back if a conflict is found." class="mt-4 space-y-4">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="source_id" value="<?= (int) $source['id'] ?>">
                    <label class="block text-sm font-medium text-emerald-50" for="branch-transfer-target">Destination campus
                        <select id="branch-transfer-target" name="target_id" required class="mt-2 w-full rounded-lg border border-green-800 bg-[#062f2d] px-3 py-2.5 text-sm text-white">
                            <option value="">Select an active campus</option>
                            <?php foreach ($targets as $target): ?><option value="<?= (int) $target['id'] ?>"><?= View::escape($target['name']) ?></option><?php endforeach; ?>
                        </select>
                    </label>
                    <label class="flex items-start gap-3 rounded-xl border border-green-100/10 p-3 text-sm text-emerald-50/75">
                        <input type="checkbox" name="confirm_move" value="1" required class="mt-1 accent-emerald-400">
                        <span>I understand all records assigned to <strong class="text-white"><?= View::escape($source['name']) ?></strong> will be reassigned to the selected campus.</span>
                    </label>
                    <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-amber-200/25 bg-amber-400/10 px-4 py-2.5 text-sm font-semibold text-amber-50 transition hover:border-amber-200/50 hover:bg-amber-400/15">
                        Move all campus data
                    </button>
                </form>
            <?php endif; ?>
        </article>
    </div>

    <article class="mt-5 overflow-hidden rounded-2xl border border-green-900/60 bg-[#0b3425]/80">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-green-900/60 px-5 py-4">
            <div><h2 class="font-semibold text-white">Records included</h2><p class="mt-1 text-xs text-emerald-100/55">This list is generated from the tables that track a campus ID.</p></div>
            <span class="rounded-full bg-emerald-400/10 px-3 py-1 text-xs font-semibold text-emerald-100"><?= count($tableCounts) ?> record groups · <?= number_format($totalRows) ?> total</span>
        </div>
        <?php if ($tableCounts === []): ?>
            <p class="px-5 py-6 text-sm text-emerald-100/60">No campus-assigned records were found. You can return to Branches and delete the empty campus.</p>
        <?php else: ?>
            <div class="grid gap-px bg-green-900/50 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($tableCounts as $item): ?>
                    <div class="flex items-center justify-between gap-4 bg-[#0b3425] px-5 py-3 text-sm"><span class="capitalize text-emerald-50/80"><?= View::escape(str_replace('_', ' ', $item['table'])) ?></span><span class="font-semibold tabular-nums text-white"><?= number_format($item['count']) ?></span></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>
</section>
