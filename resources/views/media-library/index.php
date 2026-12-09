<?php
/** @var list<array{path:string,folder:string,name:string,extension:string,mime:string,size:int,modified:int,in_use:bool}> $files */
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;

$returnQuery = http_build_query(['q' => $query, 'type' => $type, 'folder' => $folder, 'per_page' => $perPage, 'page' => $page]);
$formatSize = static function (int $bytes): string {
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024) return number_format($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
};
?>
<div class="mx-auto max-w-7xl space-y-5">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-3xl font-semibold">Media Library</h1>
            <p class="mt-1 text-sm text-slate-400">Browse files stored on the server. Files linked to school records are protected from deletion.</p>
        </div>
        <div class="rounded-xl border border-green-800/70 bg-[#0b3425]/70 px-4 py-2 text-sm text-slate-300">
            <?= number_format((int) $totalFiles) ?> server file<?= (int) $totalFiles === 1 ? '' : 's' ?>
        </div>
    </header>

    <form method="get" action="<?= Url::to('/media-library') ?>" class="grid gap-3 rounded-2xl border border-green-900/60 bg-[#0b3425]/80 p-4 md:grid-cols-[minmax(12rem,1fr)_10rem_minmax(10rem,14rem)_8rem_auto]">
        <input type="search" name="q" value="<?= View::escape($query) ?>" placeholder="Search file name or folder" aria-label="Search media files" class="min-w-0 rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2.5 text-sm">
        <select name="type" aria-label="File type" class="rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2.5 text-sm">
            <?php foreach (['all' => 'All types', 'images' => 'Images', 'documents' => 'Documents', 'videos' => 'Videos', 'other' => 'Other files'] as $value => $label): ?>
                <option value="<?= View::escape($value) ?>" <?= $type === $value ? 'selected' : '' ?>><?= View::escape($label) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="folder" aria-label="Upload folder" class="rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2.5 text-sm">
            <option value="all">All folders</option>
            <?php foreach ($folders as $folderOption): ?>
                <option value="<?= View::escape($folderOption) ?>" <?= $folder === $folderOption ? 'selected' : '' ?>><?= View::escape($folderOption) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="per_page" aria-label="Rows per page" class="rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2.5 text-sm">
            <?php foreach ($perPageOptions as $option): ?><option value="<?= (int) $option ?>" <?= $perPage === $option ? 'selected' : '' ?>><?= (int) $option ?> per page</option><?php endforeach; ?>
        </select>
        <button class="form-action-button justify-center">Filter</button>
    </form>

    <section class="overflow-hidden rounded-2xl border border-green-900/60 bg-[#0b3425]/80">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-green-900/60 px-4 py-3">
            <div class="font-semibold">Server files</div>
            <div class="flex flex-wrap items-center gap-3">
                <div class="text-sm text-slate-400">Showing <?= $filteredTotal > 0 ? (($page - 1) * $perPage + 1) : 0 ?>–<?= min($page * $perPage, $filteredTotal) ?> of <?= number_format((int) $filteredTotal) ?></div>
                <form id="media-bulk-delete" method="post" action="<?= Url::to('/media-library/delete-selected') ?>" data-no-ajax data-confirm="Permanently delete the selected files from the server? This cannot be undone.">
                    <?= Csrf::field() ?><input type="hidden" name="return_query" value="<?= View::escape($returnQuery) ?>">
                </form>
                <button id="media-delete-selected" type="submit" form="media-bulk-delete" disabled class="rounded-lg border border-rose-400/30 bg-rose-500/10 px-3 py-2 text-xs font-semibold text-rose-100 hover:bg-rose-500/20 disabled:cursor-not-allowed disabled:opacity-40">Delete selected</button>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] border-collapse text-left text-sm">
                <thead><tr class="bg-emerald-800 text-xs uppercase tracking-wide text-emerald-50"><th class="w-10 px-3 py-3"><input id="media-select-all" type="checkbox" aria-label="Select all unused files on this page" class="rounded border-green-700 bg-[#062f2d] text-rose-400"></th><th class="px-3 py-3">Preview</th><th class="px-3 py-3">File</th><th class="px-3 py-3">Folder</th><th class="px-3 py-3">Type</th><th class="px-3 py-3 text-right">Size</th><th class="px-3 py-3">Last modified</th><th class="px-3 py-3">Status</th><th class="px-3 py-3 text-right">Actions</th></tr></thead>
                <tbody>
                <?php if ($files === []): ?>
                    <tr><td colspan="9" class="px-4 py-12 text-center text-slate-400">No files match these filters.</td></tr>
                <?php else: foreach ($files as $file): $fileUrl = Url::to('/uploads/file?path=' . rawurlencode($file['path'])); ?>
                    <tr class="border-t border-green-900/50 hover:bg-green-100/5">
                        <td class="px-3 py-2"><?php if (!$file['in_use']): ?><input type="checkbox" name="paths[]" value="<?= View::escape($file['path']) ?>" form="media-bulk-delete" data-media-file-checkbox class="rounded border-green-700 bg-[#062f2d] text-rose-400" aria-label="Select <?= View::escape($file['name']) ?>"><?php endif; ?></td>
                        <td class="w-16 px-3 py-2">
                            <?php if (str_starts_with($file['mime'], 'image/')): ?><a href="<?= View::escape($fileUrl) ?>" target="_blank" rel="noopener" aria-label="Open <?= View::escape($file['name']) ?>"><img src="<?= View::escape($fileUrl) ?>" alt="" loading="lazy" class="h-10 w-10 rounded border border-green-100/20 bg-white object-contain p-0.5"></a>
                            <?php elseif ($file['mime'] === 'application/pdf'): ?><span class="inline-flex h-10 w-10 items-center justify-center rounded border border-rose-300/20 bg-rose-500/10 text-[10px] font-bold text-rose-200">PDF</span>
                            <?php else: ?><span class="inline-flex h-10 w-10 items-center justify-center rounded border border-green-100/20 bg-[#062f2d] text-[10px] font-semibold text-slate-300"><?= View::escape(strtoupper(substr($file['extension'] ?: 'FILE', 0, 4))) ?></span><?php endif; ?>
                        </td>
                        <td class="max-w-[22rem] px-3 py-2"><a href="<?= View::escape($fileUrl) ?>" target="_blank" rel="noopener" class="block break-all font-medium text-emerald-100 hover:underline"><?= View::escape($file['name']) ?></a><span class="break-all text-xs text-slate-500"><?= View::escape($file['path']) ?></span></td>
                        <td class="px-3 py-2 text-slate-300"><?= View::escape($file['folder']) ?></td>
                        <td class="px-3 py-2 text-slate-300"><?= View::escape($file['mime']) ?></td>
                        <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-slate-300"><?= View::escape($formatSize((int) $file['size'])) ?></td>
                        <td class="whitespace-nowrap px-3 py-2 text-slate-300"><?= View::escape(date('d-M-Y H:i', (int) $file['modified'])) ?></td>
                        <td class="px-3 py-2"><?php if ($file['in_use']): ?><span class="rounded-full bg-amber-300/10 px-2.5 py-1 text-xs text-amber-200">In use</span><?php else: ?><span class="rounded-full bg-green-300/10 px-2.5 py-1 text-xs text-green-200">Unused</span><?php endif; ?></td>
                        <td class="whitespace-nowrap px-3 py-2 text-right">
                            <?php if (!$file['in_use']): ?>
                                <form method="post" action="<?= Url::to('/media-library/delete') ?>" data-no-ajax data-confirm="Permanently delete this file from the server? This cannot be undone." class="inline">
                                    <?= Csrf::field() ?><input type="hidden" name="path" value="<?= View::escape($file['path']) ?>"><input type="hidden" name="return_query" value="<?= View::escape($returnQuery) ?>">
                                    <button class="rounded-lg border border-rose-400/30 bg-rose-500/10 px-3 py-2 text-xs font-semibold text-rose-200 hover:bg-rose-500/20">Delete</button>
                                </form>
                            <?php else: ?><span class="text-xs text-slate-500" title="Referenced by one or more records">Protected</span><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($pageCount > 1): ?>
            <nav aria-label="Media pages" class="flex items-center justify-end gap-2 border-t border-green-900/60 px-4 py-3 text-sm">
                <?php $pageUrl = static fn (int $number): string => Url::to('/media-library?' . http_build_query(['q' => $query, 'type' => $type, 'folder' => $folder, 'per_page' => $perPage, 'page' => $number])); ?>
                <?php if ($page > 1): ?><a class="rounded-lg border border-green-800/80 px-3 py-2 hover:bg-green-100/5" href="<?= View::escape($pageUrl($page - 1)) ?>">Previous</a><?php endif; ?>
                <span class="px-2 text-slate-400">Page <?= (int) $page ?> of <?= (int) $pageCount ?></span>
                <?php if ($page < $pageCount): ?><a class="rounded-lg border border-green-800/80 px-3 py-2 hover:bg-green-100/5" href="<?= View::escape($pageUrl($page + 1)) ?>">Next</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
</div>
