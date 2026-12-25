<?php
use App\Core\IdCardDesign;
use App\Core\Url;
use App\Core\View;

$frontColorLabels = [
    'primary' => 'Primary color', 'accent' => 'Accent color', 'text' => 'Details text color',
    'id_badge' => 'ID badge', 'student_name' => 'Name', 'card_title' => 'ID card badge',
    'seal' => 'Seal icon', 'footer' => 'Footer background', 'decoration' => 'Pattern and border', 'paper' => 'Card background',
];
?>
<?php foreach (['student' => 'Student', 'teacher' => 'Teacher', 'staff' => 'Staff'] as $type => $label): ?>
    <?php
    $typeTemplate = (int) ($values[IdCardDesign::typeTemplateKey($type)] ?? $paletteTemplate);
    if (!IdCardDesign::valid($typeTemplate) || !isset($baseColors[$typeTemplate])) $typeTemplate = 1;
    if ($typeTemplate === 21 && empty($values['id_card_custom_background'])) $typeTemplate = 1;
    $typeColors = array_replace($baseColors[$typeTemplate], $overrides[$typeTemplate] ?? []);
    $backDefaults = IdCardDesign::backColorDefaults($typeTemplate, $values, $type);
    ?>
    <section class="grid min-w-0 gap-3 rounded-xl border border-green-800/70 p-3" data-type-color-pair="<?= $type ?>">
        <h3 class="text-sm font-semibold text-emerald-100"><?= View::escape($label) ?> ID card</h3>
        <label class="grid gap-1 text-sm text-slate-300"><?= View::escape($label) ?> card template
            <select name="<?= View::escape(IdCardDesign::typeTemplateKey($type)) ?>" data-palette-template data-card-type-template="<?= $type ?>" class="w-full rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2.5 text-sm text-white">
                <?php foreach (IdCardDesign::templateGroups() as $groupLabel => $groupTemplates): ?>
                    <?php if (isset($groupTemplates[21]) && empty($values['id_card_custom_background'])) continue; ?>
                    <optgroup label="<?= View::escape($groupLabel) ?>">
                        <?php foreach ($groupTemplates as $number => $name): ?>
                            <option value="<?= $number ?>"<?= $number === $typeTemplate ? ' selected' : '' ?>><?= sprintf('%02d', $number) ?> · <?= View::escape($name) ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="grid min-w-0 items-start gap-4 lg:grid-cols-2">
            <div class="min-w-0 rounded-lg border border-green-800/60 bg-[#062f2d]/45 p-3">
                <h4 class="mb-3 text-sm font-semibold"><?= View::escape($label) ?> front colors</h4>
                <div data-palette-controls class="grid gap-3 sm:grid-cols-2"<?= $typeTemplate === 21 ? ' style="display:none"' : '' ?>>
                    <?php foreach ($frontColorLabels as $color => $colorLabel): ?>
                        <label class="grid min-w-0 gap-1 text-sm text-slate-300"><?= View::escape($colorLabel) ?>
                            <input type="color" data-palette-color="<?= $color ?>" value="<?= View::escape($typeColors[$color]) ?>" class="h-11 w-full cursor-pointer rounded-lg border border-green-800/80 bg-[#062f2d] p-1.5">
                        </label>
                    <?php endforeach; ?>
                </div>
                <button type="button" data-palette-reset class="mt-3 rounded-lg border border-green-800 px-3 py-2 text-sm"<?= $typeTemplate === 21 ? ' style="display:none"' : '' ?>>Reset front colors</button>
            </div>
            <div id="<?= $type ?>-back-colors" class="min-w-0 scroll-mt-6 rounded-lg border border-green-800/60 bg-[#062f2d]/45 p-3">
                <h4 class="mb-3 text-sm font-semibold"><?= View::escape($label) ?> back colors</h4>
                <label class="mb-3 flex items-center gap-2 text-sm text-slate-300">
                    <input type="checkbox" name="id_card_<?= $type ?>_back_custom_colors" value="1"<?= ($values["id_card_{$type}_back_custom_colors"] ?? '0') === '1' ? ' checked' : '' ?>>
                    Use custom back colors
                </label>
                <div class="grid gap-3 sm:grid-cols-2">
                    <?php foreach (($groups['id_cards_back']['fields'] ?? []) as $backKey => $backField): ?>
                        <?php if (($backField['backColorType'] ?? '') !== $type) continue; ?>
                        <?php $part = $backField['backColorPart']; $backValue = $values[$backKey] ?? $backDefaults[$part]; ?>
                        <div class="min-w-0">
                            <div class="mb-1 flex flex-wrap items-center justify-between gap-1">
                                <label for="setting-<?= View::escape($backKey) ?>" class="text-sm text-slate-300"><?= View::escape($backField['label']) ?></label>
                                <button type="button" data-restore-display-color data-restore-url="<?= View::escape(Url::to('/settings/display/restore-color')) ?>" data-color-setting="<?= View::escape($backKey) ?>" class="rounded border border-green-800 px-2 py-1 text-xs">Restore</button>
                            </div>
                            <input id="setting-<?= View::escape($backKey) ?>" type="color" name="<?= View::escape($backKey) ?>" value="<?= View::escape($backValue) ?>" data-back-color-type="<?= $type ?>" data-back-color-part="<?= $part ?>" data-back-color-saved="<?= isset($values[$backKey]) ? '1' : '0' ?>" class="h-11 w-full cursor-pointer rounded-lg border border-green-800/80 bg-[#062f2d] p-1.5">
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
<?php endforeach; ?>
