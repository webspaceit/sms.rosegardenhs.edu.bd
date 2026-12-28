<?php
use App\Core\Url;
use App\Core\View;
?>
<div class="flex flex-wrap items-start justify-between gap-4">
    <div>
        <h1 class="text-3xl font-semibold">Staff attendance logs</h1>
        <p class="mt-1 text-sm text-green-50/65">Review saved attendance records and their remarks.</p>
    </div>
    <a href="<?= View::escape(Url::to('/staff-attendances')) ?>" class="rounded-lg border border-green-100/20 px-4 py-2 text-sm">Back to attendance</a>
</div>
<form method="get" action="<?= View::escape(Url::to('/staff-attendances/history')) ?>" class="mt-5 flex flex-wrap gap-2">
    <input type="search" name="q" value="<?= View::escape($search) ?>" placeholder="Search staff, ID or remarks" aria-label="Search staff attendance logs" class="min-w-0 flex-1 rounded-lg border border-green-800 bg-[#062f2d] px-3 py-2 text-sm">
    <button class="rounded-lg border border-green-100/20 px-4 py-2 text-sm">Search</button>
</form>
<div class="mt-5 overflow-x-auto rounded-xl border border-green-900/60">
    <table class="w-full min-w-[680px] text-left text-sm">
        <thead class="bg-emerald-700/80 text-xs uppercase text-green-50">
            <tr><?php foreach (['Date', 'Employee ID', 'Staff', 'Check in', 'Check out', 'Status', 'Remarks'] as $label): ?><th class="px-3 py-3"><?= View::escape($label) ?></th><?php endforeach; ?></tr>
        </thead>
        <tbody class="divide-y divide-green-900/60">
        <?php if ($records === []): ?>
            <tr><td colspan="7" class="p-6 text-center">No attendance records found.</td></tr>
        <?php else: foreach ($records as $record): ?>
            <tr>
                <?php foreach (['date', 'person_code', 'person_name', 'check_in', 'check_out', 'status', 'remarks'] as $key): ?>
                    <td class="px-3 py-3"><?= View::escape(($record[$key] ?? '') !== '' ? $record[$key] : '—') ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
<div class="mt-4 flex flex-wrap items-center justify-between gap-2 text-sm">
    <span><?= (int) $total ?> records · Page <?= (int) $page ?> of <?= (int) $pages ?></span>
    <div class="flex gap-2">
        <?php foreach (['Previous' => $page - 1, 'Next' => $page + 1] as $label => $target): ?>
            <?php if ($target >= 1 && $target <= $pages): ?>
                <a class="rounded-lg border border-green-100/20 px-3 py-2" href="<?= View::escape(Url::to('/staff-attendances/history?' . http_build_query(['q' => $search, 'page' => $target]))) ?>"><?= View::escape($label) ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</div>
