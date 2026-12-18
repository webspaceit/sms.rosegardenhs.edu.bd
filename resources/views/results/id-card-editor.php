<?php
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;
?>
<link rel="stylesheet" href="<?= Url::to('/assets/id-cards.css?v=' . (string) @filemtime(__DIR__ . '/../../../public/assets/id-cards.css')) ?>">
<script src="<?= Url::to('/assets/id-card-editor.js?v=' . (string) @filemtime(__DIR__ . '/../../../public/assets/id-card-editor.js')) ?>" defer></script>
<div class="w-full">
    <a href="<?= Url::to('/id-cards') ?>" class="text-sm text-emerald-200 underline">← ID Cards</a>
    <h1 class="mt-3 text-3xl font-semibold">Custom ID card layout</h1>
    <p class="mt-1 text-sm text-white">Drag fields on the card or enter their positions as percentages. Resize a field with its corner handle.</p>
    <form method="post" action="<?= Url::to('/id-cards/custom-layout') ?>" data-id-card-editor class="mt-6 grid items-start gap-6 lg:grid-cols-[minmax(0,360px)_minmax(0,1fr)]">
        <?= Csrf::field() ?>
        <div class="custom-card-editor-preview" data-editor-preview>
            <img class="custom-card-background" src="<?= View::escape(Url::to('/uploads/file?path=' . rawurlencode($background))) ?>" alt="Custom card background">
            <?php foreach ($fields as $key => $field): $p = $positions[$key]; ?>
                <div class="custom-editor-box" data-editor-box="<?= View::escape($key) ?>" <?= !$p['visible'] ? 'hidden' : '' ?>
                    style="left:<?= $p['x'] ?>%;top:<?= $p['y'] ?>%;width:<?= $p['w'] ?>%;height:<?= $p['h'] ?>%">
                    <?= View::escape($field[0]) ?>
                    <span class="custom-editor-resize" data-editor-resize aria-hidden="true"></span>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="space-y-3">
            <?php foreach ($fields as $key => $field): $p = $positions[$key]; ?>
                <fieldset class="rounded-xl border border-green-900/60 bg-[#0b3425]/80 p-3">
                    <legend class="px-1 text-sm font-semibold"><?= View::escape($field[0]) ?></legend>
                    <label class="mb-2 flex items-center gap-2 text-sm">
                        <input type="checkbox" name="positions[<?= $key ?>][visible]" value="1" data-position-field="<?= $key ?>" data-position-property="visible" <?= $p['visible'] ? 'checked' : '' ?>> Show field
                    </label>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-5">
                        <?php foreach (['x' => 'Left %', 'y' => 'Top %', 'w' => 'Width %', 'h' => 'Height %', 'font' => 'Font %'] as $property => $label): ?>
                            <label class="text-xs">
                                <span class="mb-1 block"><?= $label ?></span>
                                <input type="number" step=".1" min="0" max="<?= $property === 'font' ? '15' : '100' ?>"
                                    name="positions[<?= $key ?>][<?= $property ?>]" value="<?= $p[$property] ?>"
                                    data-position-field="<?= $key ?>" data-position-property="<?= $property ?>"
                                    class="w-full rounded-lg border border-green-800 bg-[#062f2d] px-2 py-1.5 text-sm">
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            <?php endforeach; ?>
            <button type="submit" class="form-action-button">Save field positions</button>
        </div>
    </form>
</div>
