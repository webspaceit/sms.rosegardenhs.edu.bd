<?php
use App\Core\Url;
use App\Core\View;
$backgroundUrl = Url::to('/uploads/file?path=' . rawurlencode((string) $schoolSettings['id_card_custom_background']));
$customText = [
    'school' => $schoolName, 'campus' => $campusName ?: 'Main Campus',
    'id' => (string) $student['student_id'], 'name' => (string) $student['name'],
    'type' => 'Student ID Card', 'validity' => (string) ($student['academic_year'] ?? '—'),
];
$customImages = [
    'logo' => $logoUrl,
    'photo' => !empty($student['photo']) ? Url::to('/uploads/file?path=' . rawurlencode((string) $student['photo'])) : '',
    'signature' => $signaturePath !== '' ? Url::to('/uploads/file?path=' . rawurlencode($signaturePath)) : '',
];
$customDetails = [
    'Class' => $student['class_name'] ?? '', 'Section' => $student['section_name'] ?? '',
    'Shift' => $student['shift'] ?? '', 'Roll' => $student['roll_no'] ?? '',
    'Blood' => $student['blood_group'] ?? '', 'Mobile' => $student['mobile_number'] ?: ($student['guardian_phone'] ?? ''),
];
?>
<article class="student-id-card custom-id-card" style="--custom-ink:<?= $ink ?>">
    <img class="custom-card-background" src="<?= View::escape($backgroundUrl) ?>" alt="">
    <?php foreach ($customLayout as $field => $position): if (!$position['visible']) continue; ?>
        <div class="custom-card-field custom-field-<?= View::escape($field) ?>" style="left:<?= $position['x'] ?>%;top:<?= $position['y'] ?>%;width:<?= $position['w'] ?>%;height:<?= $position['h'] ?>%;font-size:<?= $position['font'] ?>cqw<?= $field === 'school' ? ';' . \App\Core\IdCardTypography::style($schoolSettings, (float) $position['font']) : '' ?>">
            <?php if (array_key_exists($field, $customImages)): ?>
                <?php if ($customImages[$field] !== ''): ?><img src="<?= View::escape($customImages[$field]) ?>" alt="<?= View::escape($field) ?>"><?php endif; ?>
            <?php elseif ($field === 'details'): ?>
                <?php foreach ($customDetails as $label => $value): ?><div><?= View::escape($label) ?>: <?= View::escape(trim((string) $value) !== '' ? (string) $value : '—') ?></div><?php endforeach; ?>
            <?php else: ?>
                <?= View::escape($customText[$field] ?? '') ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</article>
