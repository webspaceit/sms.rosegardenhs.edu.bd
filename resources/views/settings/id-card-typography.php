<?php
use App\Core\View;
$prefix = (string) ($field['prefix'] ?? 'id_card_school');
$nameField = (string) ($field['nameField'] ?? ($prefix === 'id_card_school' ? 'id_card_school_name' : ''));
$previewFallback = (string) ($field['preview'] ?? (trim((string) ($values['school_name'] ?? '')) ?: 'WSIT School'));
$previewName = $nameField !== '' && trim((string) ($values[$nameField] ?? '')) !== ''
    ? trim((string) $values[$nameField])
    : (in_array($prefix, ['id_card_school', 'id_card_back_school'], true) ? (trim((string) ($values['id_card_school_name'] ?? $values['school_name'] ?? '')) ?: $previewFallback) : $previewFallback);
$fallbackOnEmpty = in_array($prefix, ['id_card_school', 'id_card_back_school', 'id_card_back_footer', 'id_card_back_footer_address'], true);
$defaultWeight = match ($prefix) {
    'id_card_back_terms' => '400',
    'id_card_back_heading', 'id_card_back_signature' => '700',
    'id_card_back_footer', 'id_card_back_footer_address' => '600',
    default => '800',
};
$defaultTransform = in_array($prefix, ['id_card_school', 'id_card_back_school', 'id_card_back_heading'], true) ? 'uppercase' : 'none';
$defaultLineHeight = match ($prefix) {
    'id_card_back_terms' => 1.17,
    'id_card_back_signature' => 1.12,
    'id_card_back_footer', 'id_card_back_footer_address' => 1.15,
    'id_card_back_heading' => 1.1,
    default => 1.14,
};
$defaultFontSize = match ($prefix) {
    'id_card_back_terms' => 11,
    'id_card_back_heading' => 13,
    'id_card_back_signature', 'id_card_back_footer', 'id_card_back_footer_address' => 9,
    default => 14,
};
$families = ['dm-sans' => "'DM Sans', sans-serif", 'system' => 'system-ui, sans-serif', 'arial' => 'Arial, sans-serif', 'georgia' => 'Georgia, serif', 'verdana' => 'Verdana, sans-serif', 'monospace' => 'ui-monospace, monospace'];
$choices = [
    'font_family' => ['Family', array_combine(array_keys($families), ['DM Sans', 'System UI', 'Arial', 'Georgia', 'Verdana', 'Monospace']), 'dm-sans'],
    'font_weight' => ['Weight', array_combine(['300','400','500','600','700','800','900'], ['Light','Regular','Medium','Semibold','Bold','Extra bold','Black']), $defaultWeight],
    'text_transform' => ['Transform', ['none' => 'Default', 'uppercase' => 'Uppercase', 'lowercase' => 'Lowercase', 'capitalize' => 'Capitalize'], $defaultTransform],
    'font_style' => ['Style', ['normal' => 'Normal', 'italic' => 'Italic', 'oblique' => 'Oblique'], 'normal'],
    'text_decoration' => ['Decoration', ['none' => 'None', 'underline' => 'Underline', 'overline' => 'Overline', 'line-through' => 'Line through'], 'none'],
];
$metrics = [
    'font_size' => ['Font size', 8, 32, 1, $defaultFontSize, 'px'],
    'line_height' => ['Line height', .8, 2.5, .01, $defaultLineHeight, ''],
    'letter_spacing' => ['Letter spacing', -2, 12, .1, 0, 'px'],
    'word_spacing' => ['Word spacing', -2, 20, .1, 0, 'px'],
];
$fallback = $previewName;
?>
<div class="contents" data-typography-control data-typography-prefix="<?= View::escape($prefix) ?>" data-typography-name="<?= View::escape($nameField) ?>" data-typography-fallback="<?= View::escape($fallback) ?>" data-typography-fallback-on-empty="<?= $fallbackOnEmpty ? 'true' : 'false' ?>">
    <div class="min-w-0 mt-0">
        <div class="flex min-w-0 items-center gap-2">
            <div data-typography-preview class="inline-flex min-h-10 min-w-0 flex-1 items-center overflow-hidden rounded-xl border border-green-800 bg-[#062f2d] px-3 py-2 text-green-100">
                <span data-typography-preview-text class="min-w-0 break-words"><?= View::escape($previewName) ?></span>
            </div>
            <button type="button" data-typography-toggle aria-expanded="false" aria-label="Open typography settings" title="Edit typography" class="grid h-10 w-10 shrink-0 place-items-center rounded-lg border border-green-800 bg-[#062f2d] text-green-100 hover:border-emerald-400">
                <span aria-hidden="true" class="font-serif text-base font-bold tracking-tight">Aa</span>
            </button>
        </div>
        <?php if ($prefix !== 'id_card_back_signature'): ?><p class="mt-1 text-xs text-slate-500">Customize this text on printed ID cards.</p><?php endif; ?>
    </div>
    <div data-typography-panel hidden class="mt-3 rounded-xl border border-green-800 bg-[#062f2d] p-4 sm:col-span-2">
        <div class="grid min-w-0 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($choices as $suffix => [$label, $options, $default]): $name = $prefix . '_' . $suffix; ?>
                <label class="grid min-w-0 gap-1 text-sm text-slate-300">
                    <?= View::escape($label) ?>
                    <select name="<?= $name ?>" class="rounded-lg border border-green-800 bg-[#0b3425] px-3 py-2 text-white">
                        <?php foreach ($options as $value => $text): ?>
                            <option value="<?= View::escape((string) $value) ?>"<?= ($values[$name] ?? $default) === (string) $value ? ' selected' : '' ?>><?= View::escape($text) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endforeach; ?>
            <?php foreach ($metrics as $suffix => [$label, $min, $max, $step, $default, $unit]): $name = $prefix . '_' . $suffix;
                $raw = $values[$name] ?? '';
                $value = is_numeric(str_replace('px', '', (string) $raw)) ? (float) str_replace('px', '', (string) $raw) : $default;
                $value = min($max, max($min, $value)); ?>
                <label class="grid min-w-0 gap-1 text-sm text-slate-300">
                    <?= View::escape($label) ?>
                    <span class="grid min-w-0 items-center gap-2" style="grid-template-columns:minmax(0,1fr) minmax(0,4.75rem)">
                        <input type="range" min="<?= $min ?>" max="<?= $max ?>" step="<?= $step ?>" value="<?= $value ?>" data-typography-range="<?= $name ?>" class="w-full min-w-0 accent-emerald-400">
                        <span class="flex min-w-0 items-center rounded border border-green-800 bg-[#0b3425] pr-1.5">
                            <input type="number" name="<?= $name ?>" min="<?= $min ?>" max="<?= $max ?>" step="<?= $step ?>" value="<?= $value ?>" class="w-full min-w-0 bg-transparent px-1.5 py-1 text-white" style="appearance:textfield">
                            <?php if ($unit !== ''): ?><span class="shrink-0 text-xs text-slate-400"><?= View::escape($unit) ?></span><?php endif; ?>
                        </span>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
        <p class="mt-3 text-xs text-slate-400">Font size is scaled to the printed card width.</p>
    </div>
</div>
