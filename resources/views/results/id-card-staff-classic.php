<?php
use App\Core\Url;
use App\Core\View;
$personName = (string) $student['name'];
$initial = function_exists('mb_substr') ? mb_substr($personName, 0, 1, 'UTF-8') : substr($personName, 0, 1);
$staffSchoolTypography = \App\Core\IdCardTypography::style($schoolSettings, max(3.1, min(6.2, 215 / max(1, $textLength($schoolName)))));
?>
<svg class="staff-classic-curve" viewBox="0 0 200 300" preserveAspectRatio="none" aria-hidden="true">
    <path d="M0 149 Q100 213 200 149 V300 H0Z" fill="var(--staff-classic-accent)"/>
    <path d="M0 156 Q100 220 200 156 V300 H0Z" fill="var(--staff-classic-primary)"/>
</svg>
<header class="staff-classic-heading">
    <img class="staff-classic-logo" src="<?= View::escape($logoUrl) ?>" alt="School logo">
    <div class="staff-classic-school" style="<?= View::escape($staffSchoolTypography) ?>"><?= View::escape($schoolName) ?></div>
    <div class="staff-classic-campus"><?= View::escape($campusName ?: 'Main Campus') ?></div>
    <div class="staff-classic-badge"><?= $cardType === 'teacher' ? 'Teachers ID Card' : 'Staff ID Card' ?></div>
</header>
<div class="staff-classic-photo">
    <?php if (!empty($student['photo'])): ?><img src="<?= View::escape(Url::to('/uploads/file?path=' . rawurlencode((string) $student['photo']))) ?>" alt="<?= View::escape($personName) ?>">
    <?php else: ?><span><?= View::escape(strtoupper($initial)) ?></span><?php endif; ?>
</div>
<div class="staff-classic-details">
    <strong><?= View::escape($personName) ?></strong>
    <?php foreach (['designation', 'qualification'] as $field): ?>
        <?php if (trim((string) ($student[$field] ?? '')) !== ''): ?><div><?= View::escape((string) $student[$field]) ?></div><?php endif; ?>
    <?php endforeach; ?>
    <div>ID No. :- <?= View::escape((string) $student['student_id']) ?></div>
    <?php if (trim((string) ($student['blood_group'] ?? '')) !== ''): ?><div>Blood Group: <?= View::escape((string) $student['blood_group']) ?></div><?php endif; ?>
    <?php if (trim((string) ($student['mobile_number'] ?? '')) !== ''): ?><div>Mobile: <?= View::escape((string) $student['mobile_number']) ?></div><?php endif; ?>
</div>
