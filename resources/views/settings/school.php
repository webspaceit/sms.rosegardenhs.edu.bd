<?php
/**
 * School settings form.
 *
 * @var array<string, array<string, mixed>> $groups
 * @var array<string, string> $values
 */
use App\Core\Url;
use App\Core\View;
?>
<div class="<?= !empty($wideLayout) ? 'w-full' : 'mx-auto max-w-3xl' ?>">
    <h1 class="text-3xl font-semibold"><?= View::escape($title ?? 'School Settings') ?></h1>
    <p class="mt-1 text-sm text-white"><?= View::escape($pageDescription ?? 'Manage school-wide settings.') ?></p>

    <form method="post" enctype="multipart/form-data" action="<?= Url::to($formAction ?? '/settings/school') ?>" class="mt-7">
        <?= \App\Core\Csrf::field() ?>

        <div class="<?= !empty($wideLayout) ? 'grid gap-6 lg:grid-cols-2' : 'space-y-6' ?>">
        <?php foreach ($groups as $groupKey => $group): ?>
            <section class="rounded-2xl border border-green-900/60 bg-[#0b3425]/80 p-5 sm:p-6 <?= !empty($wideLayout) && (count($groups) === 1 || in_array($groupKey, ['print_signatures', 'sidebar'], true)) ? 'lg:col-span-2' : '' ?>">
                <h2 class="font-semibold"><?= View::escape($group['title']) ?></h2>
                <p class="mt-1 text-sm text-slate-500"><?= View::escape($group['hint']) ?></p>

                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <?php foreach ($group['fields'] as $key => $field): ?>
                        <?php if (($field['type'] ?? 'text') === 'file'): ?>
                            <?php $existingSettingFile = (string) ($values[$key] ?? ''); ?>
                            <div data-setting-file-control data-current-src="<?= View::escape($existingSettingFile !== '' ? Url::to('/uploads/file?path=' . rawurlencode($existingSettingFile)) : '') ?>">
                                <label for="setting-<?= View::escape($key) ?>" class="mb-1.5 block text-sm text-slate-300"><?= View::escape($field['label']) ?></label>
                                <input id="setting-<?= View::escape($key) ?>" type="file" name="<?= View::escape($key) ?>" accept="<?= View::escape((string) ($field['accept'] ?? 'image/jpeg,image/png,image/webp')) ?>" data-setting-file-input class="w-full rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2.5 text-sm">
                                <p class="mt-1 text-xs text-slate-500"><?= View::escape((string) ($field['hint'] ?? 'JPG, PNG, or WebP · maximum 2 MB')) ?></p>
                                <div data-setting-file-preview <?= $existingSettingFile === '' ? 'hidden' : '' ?> class="mt-2 flex items-center gap-3">
                                    <img data-setting-preview <?= $existingSettingFile !== '' ? 'src="' . View::escape(Url::to('/uploads/file?path=' . rawurlencode($existingSettingFile))) . '"' : '' ?> alt="Current <?= View::escape($field['label']) ?>" class="h-12 max-w-40 rounded border border-green-800/80 bg-white object-contain p-1">
                                    <input type="checkbox" name="remove_<?= View::escape($key) ?>" value="1" class="hidden" data-remove-setting-value>
                                    <button type="button" data-remove-setting-image <?= $existingSettingFile === '' ? 'hidden' : '' ?> class="student-photo-delete-icon grid h-10 w-10 shrink-0 place-items-center rounded-lg border border-red-400 text-red-200 transition hover:bg-red-700" style="background-color:#dc2626!important;border-color:#f87171!important;color:#fff!important" title="<?= View::escape((string) ($field['removeLabel'] ?? 'Remove current image')) ?>" aria-label="<?= View::escape((string) ($field['removeLabel'] ?? 'Remove current image')) ?>">
                                            <svg aria-hidden="true" viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M5 7l1 13h12l1-13M9 7V4h6v3" /></svg>
                                        </button>
                                </div>
                            </div>
                        <?php elseif (($field['type'] ?? 'text') === 'checkbox'): ?>
                            <label class="flex items-center gap-3 rounded-lg border border-green-800/80 bg-[#062f2d] px-4 py-3 text-sm text-slate-300">
                                <input type="checkbox" name="<?= View::escape($key) ?>" value="1" <?= ($values[$key] ?? '1') === '1' ? 'checked' : '' ?> class="h-4 w-4 rounded border-green-700 bg-[#062f2d] text-teal-400 focus:ring-teal-400">
                                <span><?= View::escape($field['label']) ?></span>
                            </label>
                        <?php elseif (($field['type'] ?? 'text') === 'select'): ?>
                            <div>
                                <label for="setting-<?= View::escape($key) ?>" class="mb-1.5 block text-sm text-slate-300"><?= View::escape($field['label']) ?></label>
                                <select id="setting-<?= View::escape($key) ?>" name="<?= View::escape($key) ?>" class="w-full rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2.5 text-sm text-white outline-none focus:border-teal-400">
                                    <?php foreach (($field['options'] ?? []) as $optionValue => $optionLabel): ?>
                                        <option value="<?= View::escape($optionValue) ?>" <?= ($values[$key] ?? (string) ($field['default'] ?? '')) === (string) $optionValue ? 'selected' : '' ?>><?= View::escape($optionLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php elseif (($field['type'] ?? 'text') === 'color'): ?>
                            <div>
                                <?php $defaultColor = (string) ($field['default'] ?? '#34d399'); ?>
                                <div class="mb-1.5 flex items-center justify-between gap-3">
                                    <label for="setting-<?= View::escape($key) ?>" class="block text-sm text-slate-300"><?= View::escape($field['label']) ?></label>
                                    <button type="button" data-restore-display-color data-restore-url="<?= View::escape(Url::to('/settings/display/restore-color')) ?>" data-color-setting="<?= View::escape($key) ?>" class="shrink-0 rounded-md border border-green-100/15 px-2.5 py-1 text-xs font-medium text-green-100/75 transition hover:border-emerald-300/40 hover:bg-emerald-300/10 hover:text-white">Restore default</button>
                                </div>
                                <input id="setting-<?= View::escape($key) ?>" type="color" name="<?= View::escape($key) ?>" value="<?= View::escape($values[$key] ?? $defaultColor) ?>" class="h-11 w-full cursor-pointer rounded-lg border border-green-800/80 bg-[#062f2d] p-1.5">
                                <p class="mt-1 text-xs text-slate-500"><?= View::escape((string) ($field['hint'] ?? 'Choose a color.')) ?></p>
                            </div>
                        <?php else: ?>
                            <div class="<?= (int) ($field['max'] ?? 0) > 150 ? 'sm:col-span-2' : '' ?>">
                                <label for="setting-<?= View::escape($key) ?>" class="mb-1.5 block text-sm text-slate-300"><?= View::escape($field['label']) ?></label>
                                <?php $isPhone = str_contains(strtolower($key), 'phone') || str_contains(strtolower($key), 'mobile'); ?>
                                <input id="setting-<?= View::escape($key) ?>" name="<?= View::escape($key) ?>" type="<?= $isPhone ? 'tel' : 'text' ?>" value="<?= View::escape($values[$key] ?? (string) ($field['default'] ?? '')) ?>" maxlength="<?= $isPhone ? 14 : (int) ($field['max'] ?? 0) ?>"<?= $isPhone ? ' inputmode="tel" pattern="(?:\+?88)?01[3-9][0-9]{8}" title="Enter a valid Bangladesh mobile number, e.g. 01712345678 or +8801712345678." placeholder="01XXXXXXXXX or +8801XXXXXXXXX"' : '' ?> class="w-full rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2.5 text-sm outline-none focus:border-teal-400">
                                <?php if (!empty($field['hint'])): ?><p class="mt-1 text-xs text-slate-500"><?= View::escape((string) $field['hint']) ?></p><?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php if ($groupKey === 'print_signatures'): ?>
                    <div class="rounded-xl border border-green-800/60 bg-[#062f2d]/60 p-4 sm:col-start-2">
                        <p class="text-sm font-medium text-slate-300">Head teacher signature</p>
                        <?php if (!empty($values['head_teacher_signature'])): ?>
                            <img src="<?= Url::to('/uploads/file?path=' . rawurlencode((string) $values['head_teacher_signature'])) ?>" alt="Current Head Teacher signature" class="mt-2 h-14 max-w-48 rounded border border-green-800/80 bg-white object-contain p-1">
                            <p class="mt-2 text-xs text-slate-500">Synced from the teacher record designated as Head Teacher.</p>
                        <?php else: ?>
                            <p class="mt-1 text-xs text-slate-500">No signature uploaded on the Head Teacher record yet. Upload it from Teachers.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                </div>
            </section>
        <?php endforeach; ?>
        </div>

        <div class="mt-6 flex justify-end gap-3">
            <a href="<?= Url::to('/dashboard') ?>" class="rounded-lg border border-slate-700 px-4 py-2.5 text-sm text-slate-300 hover:border-slate-500">Cancel</a>
            <button class="rounded-lg bg-teal-400 px-5 py-2.5 text-sm font-semibold text-slate-950 hover:bg-teal-300">Save settings</button>
        </div>
    </form>
</div>
