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
$schoolName = trim((string) ($schoolSettings['id_card_school_name'] ?? ''))
    ?: (trim((string) ($schoolSettings['school_name'] ?? '')) ?: 'WSIT School');
$logoPath = trim((string) ($schoolSettings['id_card_logo'] ?? ''));
if ($logoPath === '') {
    $logoPath = trim((string) ($schoolSettings['school_logo'] ?? ''));
}
$logoUrl = $logoPath !== '' ? Url::to('/uploads/file?path=' . rawurlencode($logoPath)) : Url::to('/favicon.png');
$signaturePath = trim((string) ($schoolSettings['principal_signature'] ?? ''));
$templateColors = IdCardDesign::colorsFor($template, $schoolSettings);
$primary = $templateColors['primary'];
$accent = $templateColors['accent'];
$ink = $templateColors['text'];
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
$onColor = static function (string $color) use ($luminance): string {
    $light = $luminance($color);
    return ($light + 0.05) / 0.05 >= 1.05 / ($light + 0.05) ? '#000000' : '#ffffff';
};
$staffClassicColor = static function (string $key, string $fallback) use ($schoolSettings): string {
    $value = (string) ($schoolSettings[$key] ?? '');
    return preg_match('/^#[0-9a-f]{6}$/i', $value) ? $value : $fallback;
};
$staffClassicPrimary = $staffClassicColor('id_card_staff_classic_primary_color', '#6c2164');
$staffClassicAccent = $staffClassicColor('id_card_staff_classic_accent_color', '#fec810');
$staffClassicPaper = $staffClassicColor('id_card_staff_classic_paper_color', '#ffffff');
$staffClassicPhotoBorder = $staffClassicColor('id_card_staff_classic_photo_border_color', '#ffffff');
$staffClassicPhotoWidth = $schoolSettings['id_card_staff_classic_photo_border_width'] ?? '0.75';
$staffClassicPhotoWidth = is_numeric($staffClassicPhotoWidth) ? max(0, min(3, (float) $staffClassicPhotoWidth)) : 0.75;
$staffPrimaryLight = $luminance($staffClassicPrimary);
$staffPaperLight = $luminance($staffClassicPaper);
$staffContrast = (max($staffPrimaryLight, $staffPaperLight) + 0.05) / (min($staffPrimaryLight, $staffPaperLight) + 0.05);
$staffClassicHeading = $staffContrast >= 4.5 ? $staffClassicPrimary : $onColor($staffClassicPaper);
$staffClassicOnPrimary = $onColor($staffClassicPrimary);
$readableOnWhite = static function (string $color) use ($luminance): string {
    while (1.05 / ($luminance($color) + 0.05) < 4.5) {
        $channels = array_map('hexdec', str_split(substr($color, 1), 2));
        $color = sprintf('#%02x%02x%02x', ...array_map(static fn ($v) => (int) floor($v * 0.9), $channels));
    }
    return $color;
};
$cardInk = $readableOnWhite($ink);
$cardTitle = $readableOnWhite($templateColors['student_name']);
$idBadgeInk = $onColor($templateColors['id_badge']);
$titleInk = $onColor($templateColors['card_title']);
$sealInk = $onColor($templateColors['seal']);
$footerInk = $onColor($templateColors['footer']);
$textLength = static fn (string $text): int => function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
$schoolSize = max(3.1, min(5.1, 185 / max(1, $textLength($schoolName))));
$schoolTypography = \App\Core\IdCardTypography::style($schoolSettings, $schoolSize);
$campusSize = max(3.2, min(4.8, 150 / max(1, $textLength((string) ($campusName ?? '')))));
$cardLabel = ucfirst($cardType ?? 'student');
$cardTypeTitle = $cardLabel . ' ID Card';
?>
<link rel="stylesheet" href="<?= Url::to('/assets/id-cards.css?v=' . (string) @filemtime(__DIR__ . '/../../../public/assets/id-cards.css')) ?>">
<div id="student-id-cards">
    <div class="id-card-screen-controls flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-semibold"><?= View::escape($cardLabel) ?> ID cards</h1>
            <p class="mt-1 text-sm text-white">Preview and print <?= View::escape(strtolower($cardLabel)) ?> identity cards.</p>
        </div>
        <button type="button" onclick="window.print()" class="id-card-screen-controls form-action-button">Print ID cards</button>
    </div>
    <nav class="id-card-screen-controls mt-4 flex flex-wrap gap-2" aria-label="ID card type">
        <?php foreach (['student' => ['/id-cards', 'Student'], 'teacher' => ['/teacher-id-cards', 'Teacher'], 'staff' => ['/staff-id-cards', 'Staff']] as $type => [$url, $label]): ?>
            <?php if (($type === 'teacher' && !\App\Core\Guard::can('teachers.view')) || ($type === 'staff' && !\App\Core\Guard::can('staff.view'))) continue; ?>
            <a class="rounded-lg border border-green-700 px-4 py-2 text-sm <?= $cardType === $type ? 'bg-emerald-700 text-white' : 'text-emerald-100' ?>" href="<?= Url::to($url) ?>"<?= $cardType === $type ? ' aria-current="page"' : '' ?>><?= View::escape($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <form method="get" action="<?= Url::to(match ($cardType) { 'teacher' => '/teacher-id-cards', 'staff' => '/staff-id-cards', default => '/id-cards' }) ?>" class="id-card-screen-controls id-card-filters mt-7 grid gap-3 rounded-2xl border border-green-900/60 bg-[#0b3425]/80 p-4 sm:grid-cols-2">
        <div class="flex flex-wrap items-center gap-3 sm:col-span-2 xl:col-span-4">
            <span class="text-sm">Card template: <?= sprintf('%02d', $template) ?> · <?= View::escape($templates[$template]) ?></span>
            <?php if ($canSaveTemplate): ?>
                <div class="flex flex-wrap gap-3 text-sm">
                    <a class="text-emerald-200 underline" href="<?= Url::to('/settings/display') ?><?= $template === 1 && in_array($cardType, ['teacher', 'staff'], true) ? '#teacher-staff-classic-curve' : '' ?>">Change in Display Preferences</a>
                    <?php if ($template === 21 && $hasCustomTemplate): ?><a class="text-emerald-200 underline" href="<?= Url::to('/id-cards/custom-layout') ?>">Position custom fields</a><?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php if ($cardType === 'student'): ?>
        <label class="text-sm">
            <span class="mb-1.5 block text-slate-300">Class</span>
            <select name="class_id" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm">
                <option value="0">Select a class</option>
                <?php foreach ($classes as $id => $name): ?>
                    <option value="<?= (int) $id ?>"<?= $classId === (int) $id ? ' selected' : '' ?>><?= View::escape($name) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php else: ?>
        <label class="text-sm">
            <span class="mb-1.5 block text-slate-300"><?= View::escape($cardLabel) ?></span>
            <select name="person_id" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm">
                <option value="0">All <?= View::escape(strtolower($cardLabel)) ?>s</option>
                <?php foreach ($peopleOptions as $id => $name): ?><option value="<?= (int) $id ?>"<?= $personId === (int) $id ? ' selected' : '' ?>><?= View::escape($name) ?></option><?php endforeach; ?>
            </select>
        </label>
        <?php endif; ?>
        <?php if ($cardType === 'student'): ?>
        <label class="text-sm">
            <span class="mb-1.5 block text-slate-300">Section</span>
            <select name="section_id" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm">
                <option value="0">All sections</option>
                <?php foreach ($sections as $id => $name): ?>
                    <option value="<?= (int) $id ?>"<?= $sectionId === (int) $id ? ' selected' : '' ?>><?= View::escape($name) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php endif; ?>
        <label class="text-sm">
            <span class="mb-1.5 block text-slate-300">Academic year</span>
            <select name="academic_year_id" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm">
                <?php foreach ($years as $year): ?>
                    <option value="<?= (int) $year['id'] ?>"<?= $yearId === (int) $year['id'] ? ' selected' : '' ?>><?= View::escape((string) $year['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php if ($cardType === 'student'): ?>
        <label class="text-sm">
            <span class="mb-1.5 block text-slate-300">Shift</span>
            <select name="shift" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm">
                <option value="">All shifts</option>
                <?php foreach (['Morning', 'Day'] as $option): ?>
                    <option value="<?= $option ?>"<?= $shift === $option ? ' selected' : '' ?>><?= $option ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php endif; ?>
        <div class="flex items-end">
            <button class="w-full rounded-lg border border-slate-700 px-4 py-2.5 text-sm font-medium hover:border-teal-400">Preview cards</button>
        </div>
    </form>

    <div class="student-id-card-grid mt-6 grid gap-6 sm:grid-cols-1 xl:grid-cols-2">
    <?php if ($students === []): ?>
        <p class="rounded-2xl border border-dashed border-slate-700 p-10 text-center text-sm text-slate-500 sm:col-span-2 xl:col-span-3"><?= $cardType === 'student' ? 'Choose a class to print its identity cards.' : 'No matching records found.' ?></p>
    <?php else: foreach ($students as $student): ?>
        <div class="student-id-card-pair">
        <?php $cardDetails = $cardType === 'student' ? [
            'Class' => $student['class_name'] ?? '', 'Section' => $student['section_name'] ?? '',
            'Shift' => $student['shift'] ?? '', 'Roll' => $student['roll_no'] ?? '',
            'Blood' => $student['blood_group'] ?? '', 'Mobile' => ($student['mobile_number'] ?? '') ?: ($student['guardian_phone'] ?? ''),
        ] : [
            'Designation' => $student['designation'] ?? '', 'Department' => $student['department'] ?? '', 'Shift' => $student['shift'] ?? '',
            'Blood' => $student['blood_group'] ?? '', 'Mobile' => $student['mobile_number'] ?? '',
            'Joined' => $student['joining_date'] ?? '',
        ]; ?>
        <?php if ($template === 21): require __DIR__ . '/id-card-custom.php'; require __DIR__ . '/id-card-back.php'; ?></div><?php continue; endif; ?>
        <?php [$layout, $variant] = IdCardDesign::layout($template); ?>
        <?php
        $sideName = in_array($layout, [3, 4, 7], true);
        $nameSize = max(3.5, min($sideName ? 5.2 : 6, ($sideName ? 65 : 110) / max(1, $textLength((string) $student['name']))));
        $compact = $textLength($schoolName) > 65 || $textLength((string) $student['name']) > 45
            || $textLength((string) ($student['class_name'] ?? '')) > 25 || $textLength((string) ($student['section_name'] ?? '')) > 20;
        $artId = 'card-' . (int) $student['id'] . '-' . $template;
        $foil = $templateColors['decoration'];
        $deep = IdCardDesign::mix($primary, '#08121f', .64);
        $mid = IdCardDesign::mix($deep, $primary, .08);
        $pale = $templateColors['paper'];
        ?>
        <article class="student-id-card<?= $compact ? ' card-compact' : '' ?><?= $template >= 30 ? ' card-ornament' : '' ?><?= $template === 1 && $cardType !== 'student' ? ' staff-classic-front' : '' ?>" data-layout="<?= $layout ?>" data-variant="<?= $variant ?>" style="
            --card-primary:<?= $primary ?>;--card-accent:<?= $accent ?>;--card-readable-ink:<?= $cardInk ?>;
            --card-readable-title:<?= $cardTitle ?>;--card-on-primary:<?= $onPrimary ?>;
            --staff-classic-primary:<?= $staffClassicPrimary ?>;--staff-classic-accent:<?= $staffClassicAccent ?>;
            --staff-classic-paper:<?= $staffClassicPaper ?>;--staff-classic-heading:<?= $staffClassicHeading ?>;
            --staff-classic-on-primary:<?= $staffClassicOnPrimary ?>;
            --staff-classic-photo-border:<?= $staffClassicPhotoBorder ?>;--staff-classic-photo-border-width:<?= $staffClassicPhotoWidth ?>cqw;
            --card-id-badge:<?= $templateColors['id_badge'] ?>;--card-id-ink:<?= $idBadgeInk ?>;
            --card-title-badge:<?= $templateColors['card_title'] ?>;--card-title-ink:<?= $titleInk ?>;
            --card-footer:<?= $templateColors['footer'] ?>;--card-footer-ink:<?= $footerInk ?>;
            --school-size:<?= $schoolSize ?>cqw;--campus-size:<?= $campusSize ?>cqw;--name-size:<?= $nameSize ?>cqw;
            --card-foil:<?= $foil ?>;--card-deep:<?= $deep ?>;--card-mid:<?= $mid ?>;--card-pale:<?= $pale ?>">
            <?php if ($template === 1 && $cardType !== 'student'): ?>
                <?php require __DIR__ . '/id-card-staff-classic.php'; ?>
            <?php else: ?>
            <?php require __DIR__ . ($template >= 30 ? '/id-card-ornament-art.php' : ($layout >= 5 ? '/id-card-premium-art.php' : '/id-card-art.php')); ?>
            <header class="card-heading">
                <?php require __DIR__ . ($template >= 30 ? '/id-card-ornament-heading.php' : ($layout >= 5 ? '/id-card-premium-heading.php' : '/id-card-heading-art.php')); ?>
                <img class="card-logo" src="<?= View::escape($logoUrl) ?>" alt="">
                <div class="card-school" style="<?= View::escape($schoolTypography) ?>"><?= View::escape($schoolName) ?></div>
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
                <?php foreach ($cardDetails as $label => $value): ?>
                    <div><dt><?= View::escape($label) ?></dt><span>:</span><dd><?= View::escape(trim((string) $value) !== '' ? (string) $value : '—') ?></dd></div>
                <?php endforeach; ?>
            </dl>
            <div class="card-type"><?= View::escape($cardTypeTitle) ?></div>
            </div>
            <div class="card-signatures">
                <div><span><?= preg_match('/^\d{4}$/', (string) ($student['academic_year'] ?? '')) ? '31 December, ' . View::escape((string) $student['academic_year']) : View::escape((string) ($student['academic_year'] ?? '—')) ?></span></div>
                <div><?php if ($signaturePath !== ''): ?><img src="<?= Url::to('/uploads/file?path=' . rawurlencode($signaturePath)) ?>" alt="Principal signature"><?php else: ?><span>Authorized</span><?php endif; ?></div>
            </div>
            <div class="card-footer"><span>Validity Year</span><span>Verified By</span></div>
            <svg class="card-seal" viewBox="0 0 48 52" aria-hidden="true">
                <path d="M13 29 7 48l10-5 5 7 5-18M35 29l6 19-10-5-5 7-5-18" fill="<?= $templateColors['seal'] ?>" stroke="<?= $sealInk ?>" stroke-width="1.3" stroke-linejoin="round"/>
                <circle cx="24" cy="22" r="20" fill="<?= $templateColors['seal'] ?>" stroke="<?= $sealInk ?>" stroke-width="1.5"/>
                <circle cx="24" cy="22" r="14.5" fill="none" stroke="<?= $sealInk ?>" stroke-width="1.3"/>
                <path d="m17 22 5 5 10-11" fill="none" stroke="<?= $sealInk ?>" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <?php endif; ?>
        </article>
        <?php require __DIR__ . '/id-card-back.php'; ?>
        </div>
    <?php endforeach; endif; ?>
    </div>
</div>
