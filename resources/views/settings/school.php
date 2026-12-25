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

        <div class="<?= !empty($wideLayout) ? 'grid min-w-0 gap-6 xl:grid-cols-2' : 'space-y-6' ?>">
        <?php foreach ($groups as $groupKey => $group): ?>
            <section class="min-w-0 rounded-2xl border border-green-900/60 bg-[#0b3425]/80 p-4 sm:p-6 <?= !empty($wideLayout) && (count($groups) === 1 || in_array($groupKey, ['display', 'id_cards_front', 'id_cards_back', 'print_signatures', 'sidebar'], true)) ? 'xl:col-span-2' : '' ?>">
                <h2 class="font-semibold"><?= View::escape($group['title']) ?></h2>
                <p class="mt-1 text-sm text-slate-500"><?= View::escape($group['hint']) ?></p>
                <?php if (!empty($group['actionUrl']) && !empty($group['actionLabel'])): ?>
                    <a href="<?= Url::to((string) $group['actionUrl']) ?>" class="mt-3 inline-flex rounded-lg border border-emerald-300/30 bg-emerald-400/10 px-3 py-2 text-sm font-semibold text-emerald-100"><?= View::escape($group['actionLabel']) ?></a>
                <?php endif; ?>

                <div class="mt-5 grid min-w-0 gap-5 sm:grid-cols-2">
                    <?php
                    $settingsBlocks = [['title' => '', 'fields' => $group['fields']]];
                    if ($groupKey === 'id_cards_front') {
                        $classicFields = array_filter($group['fields'], static fn ($key) => str_starts_with((string) $key, 'id_card_staff_classic_'), ARRAY_FILTER_USE_KEY);
                        $generalFields = array_diff_key($group['fields'], $classicFields);
                        $settingsBlocks = [['title' => '', 'fields' => $generalFields]];
                        if ($classicFields !== []) $settingsBlocks[] = ['title' => 'Teacher and Staff · Classic Curve', 'fields' => $classicFields];
                    }
                    if ($groupKey === 'id_cards_back') {
                        $settingsBlocks = [];
                        foreach ([
                            'Back header identity' => ['id_card_back_school_name', 'id_card_back_school_typography', 'id_card_back_logo'],
                            'Heading' => ['id_card_back_terms_heading', 'id_card_back_heading_typography'],
                            'Terms & Conditions' => ['id_card_back_term_1', 'id_card_back_terms_typography', 'id_card_back_term_2', 'id_card_back_term_3', 'id_card_back_term_4', 'id_card_back_term_5'],
                            'Authorized signature' => ['id_card_back_signature_label', 'id_card_back_signature_typography', 'id_card_back_signature_role'],
                            'Back QR code' => ['id_card_back_qr_content', 'id_card_back_qr'],
                            'Footer campus' => ['id_card_back_footer_campus', 'id_card_back_footer_typography'],
                            'Footer contact details' => ['id_card_back_footer_contact', 'id_card_back_footer_address_typography'],
                        ] as $blockTitle => $blockKeys) {
                            $blockFields = array_intersect_key($group['fields'], array_flip($blockKeys));
                            if ($blockFields !== []) $settingsBlocks[] = ['title' => $blockTitle, 'fields' => $blockFields];
                        }
                    }
                    ?>
                    <?php foreach ($settingsBlocks as $settingsBlock): ?>
                    <?php $isCardBlock = $groupKey === 'id_cards_back' || ($groupKey === 'id_cards_front' && $settingsBlock['title'] !== ''); ?>
                    <?php $backBlockId = match ($settingsBlock['title']) {
                        'Student back colors' => 'student-back-colors',
                        'Teacher back colors' => 'teacher-back-colors',
                        'Staff back colors' => 'staff-back-colors',
                        default => '',
                    }; ?>
                    <?php if ($isCardBlock): ?>
                    <?php $classicStaffVisible = (int) ($values['id_card_teacher_design_template'] ?? $paletteTemplate ?? 1) === 1 || (int) ($values['id_card_staff_design_template'] ?? $paletteTemplate ?? 1) === 1; ?>
                    <div class="min-w-0 scroll-mt-6 sm:col-span-2 rounded-xl border border-green-800/70 bg-[#062f2d]/45 p-3 sm:p-4" data-id-card-setting-block<?= $backBlockId !== '' ? ' id="' . View::escape($backBlockId) . '"' : '' ?><?= $groupKey === 'id_cards_front' ? ' id="teacher-staff-classic-curve" data-classic-staff-settings' : '' ?><?= $groupKey === 'id_cards_front' && !$classicStaffVisible ? ' style="display:none"' : '' ?>>
                        <h3 class="text-sm font-semibold text-emerald-100"><?= View::escape($settingsBlock['title']) ?></h3>
                        <?php if ($groupKey === 'id_cards_front'): ?><p class="mt-1 text-xs text-slate-400">Front colors and photo border for teacher and staff Classic Curve cards.</p><?php endif; ?>
                        <div class="mt-3 grid min-w-0 <?= $settingsBlock['title'] === 'Authorized signature' ? 'items-end' : 'items-center' ?> gap-4 <?= $settingsBlock['title'] === 'Back colors' ? 'grid-cols-1 lg:grid-cols-2' : 'sm:grid-cols-2' ?>">
                    <?php else: ?><div class="contents"><?php endif; ?>
                    <?php foreach ($settingsBlock['fields'] as $key => $field): ?>
                        <?php if (($field['type'] ?? 'text') === 'section_title'): ?>
                            <div class="sm:col-span-2 border-b border-green-800/70 pb-2 pt-2">
                                <h3 class="text-sm font-semibold text-emerald-100"><?= View::escape((string) ($field['label'] ?? '')) ?></h3>
                                <?php if (!empty($field['hint'])): ?><p class="mt-1 text-xs text-slate-400"><?= View::escape((string) $field['hint']) ?></p><?php endif; ?>
                            </div>
                        <?php elseif (($field['type'] ?? 'text') === 'card_typography'): ?>
                            <?php require __DIR__ . '/id-card-typography.php'; ?>
                        <?php elseif (($field['type'] ?? 'text') === 'card_palette'): ?>
                            <?php
                            $paletteTemplate = $paletteTemplate ?? 1;
                            $overrides = \App\Core\IdCardDesign::colorOverrides((string) ($values[$key] ?? ''));
                            foreach (array_keys($overrides) as $number) {
                                $overrides[$number] = \App\Core\IdCardDesign::colorsFor($number, $values);
                            }
                            $baseColors = [];
                            foreach (\App\Core\IdCardDesign::templates() as $number => $name) {
                                $baseColors[$number] = \App\Core\IdCardDesign::templateDefaults($number, $values);
                            }
                            $templateBase = $baseColors[$paletteTemplate];
                            $activeColors = array_replace($templateBase, $overrides[$paletteTemplate] ?? []);
                            ?>
                            <div class="sm:col-span-2 grid gap-3" data-card-palette data-base-colors="<?= View::escape(json_encode($baseColors, JSON_THROW_ON_ERROR)) ?>">
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <?php foreach (['student' => 'Student', 'teacher' => 'Teacher', 'staff' => 'Staff'] as $type => $label): ?>
                                        <?php $templateKey = \App\Core\IdCardDesign::typeTemplateKey($type); $typeTemplate = (int) ($values[$templateKey] ?? $paletteTemplate); ?>
                                        <label class="grid gap-1 text-sm text-slate-300"><?= View::escape($label) ?> card template
                                            <select name="<?= View::escape($templateKey) ?>" data-palette-template data-card-type-template="<?= $type ?>" class="w-full rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2.5 text-sm text-white">
                                                <?php foreach (\App\Core\IdCardDesign::templateGroups() as $groupLabel => $groupTemplates): ?>
                                                    <?php if (isset($groupTemplates[21]) && empty($values['id_card_custom_background'])) continue; ?>
                                                    <optgroup label="<?= View::escape($groupLabel) ?>">
                                                    <?php foreach ($groupTemplates as $number => $name): ?>
                                                        <option value="<?= $number ?>"<?= $number === $typeTemplate ? ' selected' : '' ?>><?= sprintf('%02d', $number) ?> · <?= View::escape($name) ?></option>
                                                    <?php endforeach; ?>
                                                    </optgroup>
                                                <?php endforeach; ?>
                                            </select>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <input type="hidden" data-palette-target value="student">
                                <input type="hidden" name="<?= View::escape($key) ?>" data-palette-values value="<?= View::escape(json_encode((object) $overrides, JSON_THROW_ON_ERROR)) ?>">
                                <?php require __DIR__ . '/id-card-color-pairs.php'; ?>
                                <p class="text-xs text-slate-400">Each card type has its own template. Front colors are shared by cards using the same template. Custom back colors are saved separately for each card type.</p>
                            </div>
                        <?php elseif (($field['type'] ?? 'text') === 'file'): ?>
                            <?php $existingSettingFile = (string) ($values[$key] ?? ''); ?>
                            <div data-setting-file-control data-current-src="<?= View::escape($existingSettingFile !== '' ? Url::to('/uploads/file?path=' . rawurlencode($existingSettingFile)) : '') ?>">
                                <label for="setting-<?= View::escape($key) ?>" class="mb-1.5 block text-sm text-slate-300"><?= View::escape($field['label']) ?></label>
                                <input id="setting-<?= View::escape($key) ?>" type="file" name="<?= View::escape($key) ?>" accept="<?= View::escape((string) ($field['accept'] ?? 'image/jpeg,image/png,image/webp')) ?>" data-setting-file-input class="w-full rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2.5 text-sm">
                                <input type="hidden" name="media_path_<?= View::escape($key) ?>" value="" data-setting-media-path>
                                <p class="mt-1 text-xs text-slate-500"><?= View::escape((string) ($field['hint'] ?? 'JPG, PNG, or WebP · maximum 2 MB')) ?></p>
                                <div data-setting-file-preview <?= $existingSettingFile === '' ? 'hidden' : '' ?> class="mt-2 flex items-center gap-3">
                                    <img data-setting-preview <?= $existingSettingFile !== '' ? 'src="' . View::escape(Url::to('/uploads/file?path=' . rawurlencode($existingSettingFile))) . '"' : '' ?> alt="Current <?= View::escape($field['label']) ?>" class="h-12 max-w-40 rounded border border-green-800/80 bg-white object-contain p-1">
                                    <input type="checkbox" name="remove_<?= View::escape($key) ?>" value="1" class="hidden" data-remove-setting-value>
                                    <button type="button" data-remove-setting-image <?= $existingSettingFile === '' ? 'hidden' : '' ?> class="student-photo-delete-icon grid h-10 w-10 shrink-0 place-items-center rounded-lg border border-red-400 text-red-200 transition hover:bg-red-700" style="background-color:#dc2626!important;border-color:#f87171!important;color:#fff!important" title="<?= View::escape((string) ($field['removeLabel'] ?? 'Remove current image')) ?>" aria-label="<?= View::escape((string) ($field['removeLabel'] ?? 'Remove current image')) ?>">
                                            <svg aria-hidden="true" viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M5 7l1 13h12l1-13M9 7V4h6v3" /></svg>
                                        </button>
                                </div>
                            </div>
                        <?php elseif (($field['type'] ?? 'text') === 'typography'): ?>
                            <?php
                                $fontFamilies = ['dm-sans' => 'DM Sans', 'system' => 'System UI', 'arial' => 'Arial', 'georgia' => 'Georgia', 'verdana' => 'Verdana', 'monospace' => 'Monospace'];
                                $fontFamilyCss = ['dm-sans' => "'DM Sans', sans-serif", 'system' => 'system-ui, sans-serif', 'arial' => 'Arial, sans-serif', 'georgia' => 'Georgia, serif', 'verdana' => 'Verdana, sans-serif', 'monospace' => 'ui-monospace, monospace'];
                                $fontWeights = ['300' => '300 · Light', '400' => '400 · Regular', '500' => '500 · Medium', '600' => '600 · Semibold', '700' => '700 · Bold', '800' => '800 · Extra bold', '900' => '900 · Black'];
                                $textTransforms = ['none' => 'Default', 'uppercase' => 'Uppercase', 'lowercase' => 'Lowercase', 'capitalize' => 'Capitalize'];
                                $fontStyles = ['normal' => 'Normal', 'italic' => 'Italic', 'oblique' => 'Oblique'];
                                $decorations = ['none' => 'None', 'underline' => 'Underline', 'overline' => 'Overline', 'line-through' => 'Line through'];
                                $storedWeight = (string) ($values['sidebar_brand_font_weight'] ?? '500');
                                $storedWeight = ['regular' => '400', 'medium' => '500', 'semibold' => '600', 'bold' => '700'][$storedWeight] ?? $storedWeight;
                                $storedWeight = isset($fontWeights[$storedWeight]) ? $storedWeight : '500';
                                $storedSpacing = (string) ($values['sidebar_brand_letter_spacing'] ?? '2.9px');
                                $storedSpacing = ['tight' => '-0.2px', 'normal' => '0px', 'wide' => '2.9px', 'extra-wide' => '3.8px'][$storedSpacing] ?? $storedSpacing;
                                $storedSpacing = preg_match('/^-?\d+(?:\.\d+)?px$/', $storedSpacing) === 1 ? $storedSpacing : '2.9px';
                                $sizeValue = (float) (preg_match('/^(\d+(?:\.\d+)?)px$/', (string) ($values['sidebar_brand_font_size'] ?? ''), $sizeMatch) === 1 ? $sizeMatch[1] : 12);
                                $sizeValue = min(32, max(8, $sizeValue));
                                $spacingValue = (float) str_replace('px', '', $storedSpacing);
                                $spacingValue = min(12, max(-2, $spacingValue));
                                $wordSpacingValue = (float) (preg_match('/^-?\d+(?:\.\d+)?px$/', (string) ($values['sidebar_brand_word_spacing'] ?? ''), $wordMatch) === 1 ? $wordMatch[0] : '0px');
                                $wordSpacingValue = min(20, max(-2, $wordSpacingValue));
                                $lineHeightValue = is_numeric($values['sidebar_brand_line_height'] ?? null) ? (float) $values['sidebar_brand_line_height'] : 1.5;
                                $lineHeightValue = min(2.5, max(0.8, $lineHeightValue));
                                $storedFamily = (string) ($values['sidebar_brand_font_family'] ?? 'dm-sans');
                                $storedFamily = isset($fontFamilies[$storedFamily]) ? $storedFamily : 'dm-sans';
                                $storedTransform = (string) ($values['sidebar_brand_text_transform'] ?? 'uppercase');
                                $storedTransform = isset($textTransforms[$storedTransform]) ? $storedTransform : 'uppercase';
                                $storedStyle = (string) ($values['sidebar_brand_font_style'] ?? 'normal');
                                $storedStyle = isset($fontStyles[$storedStyle]) ? $storedStyle : 'normal';
                                $storedDecoration = (string) ($values['sidebar_brand_text_decoration'] ?? 'none');
                                $storedDecoration = isset($decorations[$storedDecoration]) ? $storedDecoration : 'none';
                            ?>
                            <div class="sm:col-span-2" data-typography-control>
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <label class="block text-sm text-slate-300">Typography</label>
                                        <p class="mt-1 text-xs text-slate-500"><?= View::escape((string) ($field['hint'] ?? 'Customize the text appearance.')) ?></p>
                                    </div>
                                    <button type="button" data-typography-toggle aria-expanded="false" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-green-800/80 bg-[#062f2d] px-3 text-sm font-medium text-green-50 transition hover:border-teal-400/60 hover:bg-emerald-900/70" aria-label="Open typography settings">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m14.2 6.2 3.6 3.6M4 20l4.2-.9L19.3 8a2.55 2.55 0 0 0-3.6-3.6L4.9 15.2 4 20Z"/><path stroke-linecap="round" d="M13 20h7"/></svg>
                                        Edit typography
                                    </button>
                                </div>

                                <div data-typography-preview class="mt-3 inline-flex min-h-12 max-w-full items-center rounded-xl border border-green-800/70 bg-[#062f2d] px-4 py-2 text-green-100" style="font-family:<?= View::escape($fontFamilyCss[$storedFamily]) ?>;font-size:<?= View::escape((string) $sizeValue) ?>px;font-weight:<?= View::escape($storedWeight) ?>;text-transform:<?= View::escape($storedTransform) ?>;font-style:<?= View::escape($storedStyle) ?>;text-decoration:<?= View::escape($storedDecoration) ?>;line-height:<?= View::escape((string) $lineHeightValue) ?>;letter-spacing:<?= View::escape((string) $spacingValue) ?>px;word-spacing:<?= View::escape((string) $wordSpacingValue) ?>px">
                                    <span data-typography-preview-text><?= View::escape((string) ($values['sidebar_brand_name'] ?? 'WSIT School')) ?></span>
                                </div>

                                <div data-typography-panel hidden class="mt-3 rounded-xl border border-green-800/70 bg-[#062f2d]/90 p-4 sm:p-5">
                                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                        <div>
                                            <label for="setting-sidebar_brand_font_family" class="mb-1.5 block text-xs font-medium text-slate-300">Family</label>
                                            <select id="setting-sidebar_brand_font_family" name="sidebar_brand_font_family" data-typography-value="family" class="w-full rounded-lg border border-green-800/80 bg-[#0b3425] px-3 py-2 text-sm text-white">
                                                <?php foreach ($fontFamilies as $value => $label): ?><option value="<?= View::escape($value) ?>" <?= $storedFamily === $value ? 'selected' : '' ?>><?= View::escape($label) ?></option><?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label for="setting-sidebar_brand_font_size" class="mb-1.5 block text-xs font-medium text-slate-300">Size</label>
                                            <div class="flex items-center gap-3">
                                                <input type="range" min="8" max="32" step="1" value="<?= View::escape((string) $sizeValue) ?>" data-typography-range="sidebar_brand_font_size" class="min-w-0 flex-1 accent-emerald-400" aria-label="Font size slider">
                                                <div class="flex w-24 shrink-0 items-center rounded-lg border border-green-800/80 bg-[#0b3425] pr-2"><input id="setting-sidebar_brand_font_size" name="sidebar_brand_font_size" type="number" min="8" max="32" step="1" value="<?= View::escape((string) $sizeValue) ?>" data-typography-value="number" class="w-full min-w-0 bg-transparent px-2 py-2 text-right text-sm text-white outline-none"><span class="text-xs text-slate-400">px</span></div>
                                            </div>
                                        </div>
                                        <div>
                                            <label for="setting-sidebar_brand_font_weight" class="mb-1.5 block text-xs font-medium text-slate-300">Weight</label>
                                            <select id="setting-sidebar_brand_font_weight" name="sidebar_brand_font_weight" data-typography-value="weight" class="w-full rounded-lg border border-green-800/80 bg-[#0b3425] px-3 py-2 text-sm text-white">
                                                <?php foreach ($fontWeights as $value => $label): ?><option value="<?= View::escape($value) ?>" <?= $storedWeight === $value ? 'selected' : '' ?>><?= View::escape($label) ?></option><?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label for="setting-sidebar_brand_text_transform" class="mb-1.5 block text-xs font-medium text-slate-300">Transform</label>
                                            <select id="setting-sidebar_brand_text_transform" name="sidebar_brand_text_transform" data-typography-value="transform" class="w-full rounded-lg border border-green-800/80 bg-[#0b3425] px-3 py-2 text-sm text-white">
                                                <?php foreach ($textTransforms as $value => $label): ?><option value="<?= View::escape($value) ?>" <?= $storedTransform === $value ? 'selected' : '' ?>><?= View::escape($label) ?></option><?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label for="setting-sidebar_brand_font_style" class="mb-1.5 block text-xs font-medium text-slate-300">Style</label>
                                            <select id="setting-sidebar_brand_font_style" name="sidebar_brand_font_style" data-typography-value="style" class="w-full rounded-lg border border-green-800/80 bg-[#0b3425] px-3 py-2 text-sm text-white">
                                                <?php foreach ($fontStyles as $value => $label): ?><option value="<?= View::escape($value) ?>" <?= $storedStyle === $value ? 'selected' : '' ?>><?= View::escape($label) ?></option><?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label for="setting-sidebar_brand_text_decoration" class="mb-1.5 block text-xs font-medium text-slate-300">Decoration</label>
                                            <select id="setting-sidebar_brand_text_decoration" name="sidebar_brand_text_decoration" data-typography-value="decoration" class="w-full rounded-lg border border-green-800/80 bg-[#0b3425] px-3 py-2 text-sm text-white">
                                                <?php foreach ($decorations as $value => $label): ?><option value="<?= View::escape($value) ?>" <?= $storedDecoration === $value ? 'selected' : '' ?>><?= View::escape($label) ?></option><?php endforeach; ?>
                                            </select>
                                        </div>
                                        <?php foreach ([
                                            ['key' => 'sidebar_brand_line_height', 'label' => 'Line height', 'min' => 0.8, 'max' => 2.5, 'step' => 0.1, 'value' => $lineHeightValue, 'unit' => 'em'],
                                            ['key' => 'sidebar_brand_letter_spacing', 'label' => 'Letter spacing', 'min' => -2, 'max' => 12, 'step' => 0.1, 'value' => $spacingValue, 'unit' => 'px'],
                                            ['key' => 'sidebar_brand_word_spacing', 'label' => 'Word spacing', 'min' => -2, 'max' => 20, 'step' => 0.1, 'value' => $wordSpacingValue, 'unit' => 'px'],
                                        ] as $metric): ?>
                                            <div>
                                                <label for="setting-<?= View::escape($metric['key']) ?>" class="mb-1.5 block text-xs font-medium text-slate-300"><?= View::escape($metric['label']) ?></label>
                                                <div class="flex items-center gap-3">
                                                    <input type="range" min="<?= View::escape((string) $metric['min']) ?>" max="<?= View::escape((string) $metric['max']) ?>" step="<?= View::escape((string) $metric['step']) ?>" value="<?= View::escape((string) $metric['value']) ?>" data-typography-range="<?= View::escape($metric['key']) ?>" class="min-w-0 flex-1 accent-emerald-400" aria-label="<?= View::escape($metric['label']) ?> slider">
                                                    <div class="flex w-24 shrink-0 items-center rounded-lg border border-green-800/80 bg-[#0b3425] pr-2"><input id="setting-<?= View::escape($metric['key']) ?>" name="<?= View::escape($metric['key']) ?>" type="number" min="<?= View::escape((string) $metric['min']) ?>" max="<?= View::escape((string) $metric['max']) ?>" step="<?= View::escape((string) $metric['step']) ?>" value="<?= View::escape((string) $metric['value']) ?>" data-typography-value="number" class="w-full min-w-0 bg-transparent px-2 py-2 text-right text-sm text-white outline-none"><span class="text-xs text-slate-400"><?= View::escape($metric['unit']) ?></span></div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <p class="mt-4 text-xs text-slate-500">Changes preview here and in the sidebar after saving.</p>
                                </div>
                            </div>
                        <?php elseif (($field['type'] ?? 'text') === 'checkbox'): ?>
                            <label class="flex items-center gap-3 rounded-lg border border-green-800/80 bg-[#062f2d] px-4 py-3 text-sm text-slate-300">
                                <input type="checkbox" name="<?= View::escape($key) ?>" value="1" <?= ($values[$key] ?? $field['default'] ?? '1') === '1' ? 'checked' : '' ?> class="h-4 w-4 rounded border-green-700 bg-[#062f2d] text-teal-400 focus:ring-teal-400">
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
                            <div class="min-w-0">
                                <?php
                                $defaultColor = isset($field['templateColor']) ? (string) (\App\Core\IdCardDesign::colorsFor((int) ($paletteTemplate ?? 1), $values)[(string) $field['templateColor']] ?? '#34d399') : (string) ($field['default'] ?? '#34d399');
                                if (isset($field['backColorType'])) {
                                    $type = $field['backColorType'];
                                    $typeTemplate = (int) ($values[\App\Core\IdCardDesign::typeTemplateKey($type)] ?? $paletteTemplate ?? 1);
                                    if (!\App\Core\IdCardDesign::valid($typeTemplate)) $typeTemplate = 1;
                                    $defaultColor = \App\Core\IdCardDesign::backColorDefaults($typeTemplate, $values, $type)[$field['backColorPart']];
                                }
                                ?>
                                <div class="mb-1.5 flex min-w-0 flex-wrap items-center justify-between gap-2">
                                    <label for="setting-<?= View::escape($key) ?>" class="min-w-0 flex-1 text-sm text-slate-300"><?= View::escape($field['label']) ?></label>
                                    <button type="button" data-restore-display-color data-restore-url="<?= View::escape(Url::to('/settings/display/restore-color')) ?>" data-color-setting="<?= View::escape($key) ?>"<?= isset($field['templateColor']) ? ' data-template-color="' . View::escape((string) $field['templateColor']) . '"' : '' ?> class="shrink-0 rounded-md border border-green-100/15 px-2.5 py-1 text-xs font-medium text-green-100/75 transition hover:border-emerald-300/40 hover:bg-emerald-300/10 hover:text-white">Restore default</button>
                                </div>
                                <?php
                                    $savedColor = strtoupper(trim((string) ($values[$key] ?? '')));
                                    $colorTemplate = (int) ($values[$key . '_template'] ?? 0);
                                    $automaticColor = $savedColor === '' || $savedColor === '#285B36';
                                    if (isset($field['templateColor']) && $colorTemplate > 0 && \App\Core\IdCardDesign::valid($colorTemplate)) {
                                        $previousTemplateColor = strtoupper((string) (\App\Core\IdCardDesign::colorsFor($colorTemplate, $values)[(string) $field['templateColor']] ?? ''));
                                        $automaticColor = $savedColor === $previousTemplateColor;
                                    }
                                    $displayColor = isset($field['templateColor']) && $automaticColor ? $defaultColor : ($values[$key] ?? $defaultColor);
                                ?>
                                <input id="setting-<?= View::escape($key) ?>" type="color" name="<?= View::escape($key) ?>" value="<?= View::escape($displayColor) ?>"<?= isset($field['backColorType']) ? ' data-back-color-type="' . View::escape($field['backColorType']) . '" data-back-color-part="' . View::escape($field['backColorPart']) . '" data-back-color-saved="' . (isset($values[$key]) ? '1' : '0') . '"' : '' ?> class="h-11 w-full cursor-pointer rounded-lg border border-green-800/80 bg-[#062f2d] p-1.5">
                                <p class="mt-1 text-xs text-slate-500"><?= View::escape((string) ($field['hint'] ?? 'Choose a color.')) ?></p>
                            </div>
                        <?php elseif (($field['type'] ?? '') === 'decimal'): ?>
                            <div class="min-w-0">
                                <label for="setting-<?= View::escape($key) ?>" class="mb-1.5 block text-sm text-slate-300"><?= View::escape($field['label']) ?></label>
                                <input id="setting-<?= View::escape($key) ?>" name="<?= View::escape($key) ?>" type="number" min="<?= View::escape((string) $field['min']) ?>" max="<?= View::escape((string) $field['max']) ?>" step="<?= View::escape((string) $field['step']) ?>" value="<?= View::escape((string) ($values[$key] ?? $field['default'])) ?>" class="w-full rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2.5 text-sm">
                                <p class="mt-1 text-xs text-slate-500"><?= View::escape((string) ($field['hint'] ?? '')) ?></p>
                            </div>
                        <?php else: ?>
                            <?php $fieldWide = (int) ($field['max'] ?? 0) > 150 && !str_starts_with((string) $key, 'id_card_back_'); ?>
                            <div class="<?= $fieldWide ? 'sm:col-span-2' : '' ?>">
                                <label for="setting-<?= View::escape($key) ?>" class="mb-1.5 block text-sm text-slate-300"><?= View::escape($field['label']) ?></label>
                                <?php if ($key === 'id_card_back_signature_label'): ?><p class="mb-1.5 text-xs text-slate-500">Customize this text on printed ID cards.</p><?php endif; ?>
                                <?php $isPhone = str_contains(strtolower($key), 'phone') || str_contains(strtolower($key), 'mobile'); ?>
                                <input id="setting-<?= View::escape($key) ?>" name="<?= View::escape($key) ?>" type="<?= $isPhone ? 'tel' : 'text' ?>" value="<?= View::escape($values[$key] ?? (string) ($field['default'] ?? '')) ?>" maxlength="<?= $isPhone ? 14 : (int) ($field['max'] ?? 0) ?>"<?= $isPhone ? ' inputmode="tel" pattern="(?:\+?88)?01[3-9][0-9]{8}" title="Enter a valid Bangladesh mobile number, e.g. 01712345678 or +8801712345678." placeholder="01XXXXXXXXX or +8801XXXXXXXXX"' : '' ?> class="w-full rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2.5 text-sm outline-none focus:border-teal-400">
                                <?php if (!empty($field['hint'])): ?><p class="mt-1 text-xs text-slate-500"><?= View::escape((string) $field['hint']) ?></p><?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if ($isCardBlock): ?></div></div><?php else: ?></div><?php endif; ?>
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
