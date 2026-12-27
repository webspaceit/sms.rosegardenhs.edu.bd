<?php
/**
 * Tabs shared by the student, teacher and staff attendance registers.
 *
 * @var string $activeRegister students|teachers|staff
 */
use App\Core\Url;

$registerTabs = [
    'students' => ['label' => 'Students', 'url' => '/attendance-register'],
    'teachers' => ['label' => 'Teachers', 'url' => '/teacher-attendances'],
    'staff' => ['label' => 'Staff', 'url' => '/staff-attendances'],
];
?>
<nav class="mt-5 flex flex-wrap gap-2" aria-label="Attendance registers">
    <?php foreach ($registerTabs as $key => $tab): ?>
        <a href="<?= Url::to($tab['url']) ?>" class="rounded-lg border px-4 py-2 text-sm font-medium <?= $activeRegister === $key ? 'border-teal-400 bg-teal-400/15 text-teal-100' : 'border-green-900/60 text-slate-300 hover:border-teal-400/60' ?>"><?= $tab['label'] ?></a>
    <?php endforeach; ?>
</nav>
