<?php
/**
 * Printable identity cards.
 *
 * @var array<int, array<string, mixed>> $students
 * @var array<int, string> $classes
 * @var array<int, string> $sections
 */
use App\Core\Url;
use App\Core\View;
use App\Core\IdCardDesign;
$schoolName = trim((string) ($schoolSettings['school_name'] ?? '')) ?: 'WSIT School';
$logoPath = trim((string) ($schoolSettings['id_card_logo'] ?? ''));
if ($logoPath === '') {
    $logoPath = trim((string) ($schoolSettings['school_logo'] ?? ''));
}
$logoUrl = $logoPath !== '' ? Url::to('/uploads/file?path=' . rawurlencode($logoPath)) : Url::to('/favicon.png');
$signaturePath = trim((string) ($schoolSettings['principal_signature'] ?? ''));
$cardColor = static fn (string $key, string $default): string => preg_match('/^#[0-9a-f]{6}$/i', (string) ($schoolSettings[$key] ?? '')) ? (string) $schoolSettings[$key] : $default;
$primary = $cardColor('id_card_primary_color', '#285b36');
$accent = $cardColor('id_card_accent_color', '#163c24');
$ink = $cardColor('id_card_text_color', '#17251c');
$luminance = static function (string $hex): float {
    $channels = array_map('hexdec', str_split(substr($hex, 1), 2));
    $channels = array_map(static function ($value): float {
        $value /= 255;
        return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    }, $channels);
    return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
};
$primaryLuminance = $luminance($primary);
$onPrimary = ($primaryLuminance + 0.05) / 0.05 >= 1.05 / ($primaryLuminance + 0.05) ? '#000000' : '#ffffff';
$readableOnWhite = static function (string $color) use ($luminance): string {
    while (1.05 / ($luminance($color) + 0.05) < 4.5) {
        $channels = array_map('hexdec', str_split(substr($color, 1), 2));
        $color = sprintf('#%02x%02x%02x', ...array_map(static fn ($v) => (int) floor($v * 0.9), $channels));
    }
    return $color;
};
$cardInk = $readableOnWhite($ink);
$cardTitle = $readableOnWhite($primary);
$textLength = static fn (string $text): int => function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
$schoolSize = max(3.1, min(5.1, 185 / max(1, $textLength($schoolName))));
$campusSize = max(3.2, min(4.8, 150 / max(1, $textLength((string) ($campusName ?? '')))));
?>
<link rel="stylesheet" href="<?= Url::to('/assets/id-cards.css?v=' . (string) @filemtime(__DIR__ . '/../../../public/assets/id-cards.css')) ?>">
<div id="student-id-cards">
    <div class="id-card-screen-controls flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-semibold">ID cards</h1>
            <p class="mt-1 text-sm text-white">Printable identity cards for the students of a class.</p>
        </div>
        <button type="button" onclick="window.print()" class="id-card-screen-controls form-action-button">Print ID cards</button>
    </div>

    <form method="get" action="<?= Url::to('/id-cards') ?>" class="id-card-screen-controls id-card-filters mt-7 grid gap-3 rounded-2xl border border-green-900/60 bg-[#0b3425]/80 p-4 sm:grid-cols-2">
        <div class="grid gap-2 rounded-xl border border-emerald-300/25 bg-[#062f2d] p-4 sm:col-span-2 xl:col-span-4">
            <label for="id-card-template" class="text-base font-semibold text-white">Card template</label>
            <p class="text-sm text-slate-300">Choose a design, then click Preview cards below.</p>
            <?php if ($canSaveTemplate): ?>
                <div class="flex flex-wrap gap-3 text-sm">
                    <a class="text-emerald-200 underline" href="<?= Url::to('/settings/display') ?>">Upload a custom template</a>
                    <?php if ($hasCustomTemplate): ?><a class="text-emerald-200 underline" href="<?= Url::to('/id-cards/custom-layout') ?>">Position custom fields</a><?php endif; ?>
                </div>
            <?php endif; ?>
            <select id="id-card-template" name="template" class="w-full max-w-xl rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm">
                <?php foreach (['Classic designs' => [1, 20], 'Uploaded design' => [21, 21], 'Decorative designs' => [22, 29], 'Decorative collection II' => [30, 51]] as $group => [$first, $last]): ?>
                    <?php $options = array_filter($templates, static fn ($number) => $number >= $first && $number <= $last, ARRAY_FILTER_USE_KEY); ?>
                    <?php if ($options === []) continue; ?>
                    <optgroup label="<?= View::escape($group) ?>">
                    <?php foreach ($options as $number => $name): ?>
                        <option value="<?= $number ?>"<?= $template === $number ? ' selected' : '' ?>><?= sprintf('%02d', $number) ?> · <?= View::escape($name) ?></option>
                    <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
        </div>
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
            <span class="mb-1.5 block text-slate-300">Academic year</span>
            <select name="academic_year_id" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm">
                <?php foreach ($years as $year): ?>
                    <option value="<?= (int) $year['id'] ?>"<?= $yearId === (int) $year['id'] ? ' selected' : '' ?>><?= View::escape((string) $year['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="text-sm">
            <span class="mb-1.5 block text-slate-300">Shift</span>
            <select name="shift" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm">
                <option value="">All shifts</option>
                <?php foreach (['Morning', 'Day'] as $option): ?>
                    <option value="<?= $option ?>"<?= $shift === $option ? ' selected' : '' ?>><?= $option ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="flex items-end">
            <button class="w-full rounded-lg border border-slate-700 px-4 py-2.5 text-sm font-medium hover:border-teal-400">Preview cards</button>
        </div>
    </form>
    <?php if ($canSaveTemplate && $yearId > 0): ?>
        <form method="post" action="<?= Url::to('/id-cards/template') ?>" class="id-card-screen-controls mt-3 flex flex-wrap items-center gap-3">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="academic_year_id" value="<?= $yearId ?>">
            <input type="hidden" name="template" value="<?= $template ?>">
            <input type="hidden" name="class_id" value="<?= $classId ?>">
            <input type="hidden" name="section_id" value="<?= $sectionId ?>">
            <input type="hidden" name="shift" value="<?= View::escape($shift) ?>">
            <button class="form-action-button" type="submit">Save template for this year</button>
            <span class="text-sm">Saved design: <?= sprintf('%02d', $savedTemplate) ?> · <?= View::escape($templates[$savedTemplate]) ?></span>
        </form>
    <?php endif; ?>

    <div class="student-id-card-grid mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    <?php if ($students === []): ?>
        <p class="rounded-2xl border border-dashed border-slate-700 p-10 text-center text-sm text-slate-500 sm:col-span-2 xl:col-span-3">Choose a class to print its identity cards.</p>
    <?php else: foreach ($students as $student): ?>
        <?php if ($template === 21): require __DIR__ . '/id-card-custom.php'; continue; endif; ?>
        <?php [$layout, $variant] = IdCardDesign::layout($template); ?>
        <?php
        $sideName = in_array($layout, [3, 4, 7], true);
        $nameSize = max(3.5, min($sideName ? 5.2 : 6, ($sideName ? 65 : 110) / max(1, $textLength((string) $student['name']))));
        $compact = $textLength($schoolName) > 65 || $textLength((string) $student['name']) > 45
            || $textLength((string) ($student['class_name'] ?? '')) > 25 || $textLength((string) ($student['section_name'] ?? '')) > 20;
        $artId = 'card-' . (int) $student['id'] . '-' . $template;
        $foil = [22 => '#d7b56d', 23 => '#b8c7dc', 24 => '#a8c98e', 25 => '#db9caa',
            26 => '#61c9d0', 27 => '#b9a6ef', 28 => '#d7b56d', 29 => '#b8c7dc'][$template]
            ?? ($template >= 30 ? \App\Core\IdCardOrnament::design($template)[3] : '#d7b56d');
        $deep = IdCardDesign::mix($primary, '#08121f', .64);
        $mid = IdCardDesign::mix($deep, $primary, .08);
        $pale = IdCardDesign::mix($primary, '#ffffff', .93);
        ?>
        <article class="student-id-card<?= $compact ? ' card-compact' : '' ?><?= $template >= 30 ? ' card-ornament' : '' ?>" data-layout="<?= $layout ?>" data-variant="<?= $variant ?>" style="--card-primary:<?= $primary ?>;--card-accent:<?= $accent ?>;--card-readable-ink:<?= $cardInk ?>;--card-readable-title:<?= $cardTitle ?>;--card-on-primary:<?= $onPrimary ?>;--school-size:<?= $schoolSize ?>cqw;--campus-size:<?= $campusSize ?>cqw;--name-size:<?= $nameSize ?>cqw;--card-foil:<?= $foil ?>;--card-deep:<?= $deep ?>;--card-mid:<?= $mid ?>;--card-pale:<?= $pale ?>">
            <?php require __DIR__ . ($template >= 30 ? '/id-card-ornament-art.php' : ($layout >= 5 ? '/id-card-premium-art.php' : '/id-card-art.php')); ?>
            <header class="card-heading">
                <?php require __DIR__ . ($template >= 30 ? '/id-card-ornament-heading.php' : ($layout >= 5 ? '/id-card-premium-heading.php' : '/id-card-heading-art.php')); ?>
                <img class="card-logo" src="<?= View::escape($logoUrl) ?>" alt="">
                <div class="card-school"><?= View::escape($schoolName) ?></div>
                <div class="card-campus"><?= View::escape($campusName ?: 'Main Campus') ?></div>
            </header>
            <div class="card-content">
            <div class="card-identity">
            <?php if (!empty($student['photo'])): ?>
                <img class="card-photo" src="<?= Url::to('/uploads/file?path=' . rawurlencode((string) $student['photo'])) ?>" alt="<?= View::escape((string) $student['name']) ?>">
            <?php else: ?>
                <span class="card-photo"><?= View::escape(strtoupper(substr((string) $student['name'], 0, 1))) ?></span>
            <?php endif; ?>
            <div class="card-name"><?= View::escape((string) $student['name']) ?></div>
            <div class="card-id"><?= View::escape((string) $student['student_id']) ?></div>
            </div>
            <dl class="card-details">
                <?php foreach ([
                    'Class' => $student['class_name'] ?? '',
                    'Section' => $student['section_name'] ?? '',
                    'Shift' => $student['shift'] ?? '',
                    'Roll' => $student['roll_no'] ?? '',
                    'Blood' => $student['blood_group'] ?? '',
                    'Mobile' => $student['mobile_number'] ?: ($student['guardian_phone'] ?? ''),
                ] as $label => $value): ?>
                    <div><dt><?= View::escape($label) ?></dt><span>:</span><dd><?= View::escape(trim((string) $value) !== '' ? (string) $value : '—') ?></dd></div>
                <?php endforeach; ?>
            </dl>
            <div class="card-type">Student ID Card</div>
            </div>
            <div class="card-signatures">
                <div><span><?= preg_match('/^\d{4}$/', (string) ($student['academic_year'] ?? '')) ? '31 December, ' . View::escape((string) $student['academic_year']) : View::escape((string) ($student['academic_year'] ?? '—')) ?></span></div>
                <div><?php if ($signaturePath !== ''): ?><img src="<?= Url::to('/uploads/file?path=' . rawurlencode($signaturePath)) ?>" alt="Principal signature"><?php else: ?><span>Authorized</span><?php endif; ?></div>
            </div>
            <div class="card-footer"><span>Validity Year</span><span>Verified By</span></div>
            <svg class="card-seal" viewBox="0 0 48 52" aria-hidden="true">
                <path d="M13 29 7 48l10-5 5 7 5-18M35 29l6 19-10-5-5 7-5-18" fill="<?= $primary ?>" stroke="<?= $onPrimary ?>" stroke-width="1.3" stroke-linejoin="round"/>
                <circle cx="24" cy="22" r="20" fill="<?= $primary ?>" stroke="<?= $onPrimary ?>" stroke-width="1.5"/>
                <circle cx="24" cy="22" r="14.5" fill="none" stroke="<?= $onPrimary ?>" stroke-width="1.3"/>
                <path d="m17 22 5 5 10-11" fill="none" stroke="<?= $onPrimary ?>" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </article>
    <?php endforeach; endif; ?>
    </div>
</div>
