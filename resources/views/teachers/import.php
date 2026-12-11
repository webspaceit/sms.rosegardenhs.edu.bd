<?php
/** @var array{imported:int,skipped:int,warnings?:array<int,string>,problems?:array<int,string>}|null $report */
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;
?>
<div class="mx-auto max-w-4xl">
    <a href="<?= Url::to('/teachers') ?>" class="text-sm text-teal-300 hover:text-teal-200">← Teachers</a>
    <h1 class="mt-2 text-3xl font-semibold">Import teachers</h1>
    <p class="mt-1 text-sm text-white">Import teacher records from a CSV, including Excel CSV exports with merged two-row headers. To include photos and signatures from Excel, upload a ZIP package containing the CSV and image files.</p>
    <a href="<?= Url::to('/teachers/import/example') ?>" class="form-action-button mt-3 inline-flex">Download CSV template</a>

    <section class="mt-6 rounded-2xl border border-green-900/60 dashboard-gradient p-5">
        <h2 class="font-semibold">Supported fields</h2>
        <p class="mt-1 text-sm text-white">Employee ID (optional), name, designation, department, expertise subjects, phone, email, class and section details, shift, qualification, date of birth, NID, blood group, joining date, signature, and photo.</p>
        <p class="mt-3 text-xs text-slate-400">Dates may be DD-MM-YYYY. Blank Employee IDs are generated using the Teacher ID prefix in School Settings. All imported teachers belong to the currently selected campus; the Branch column is informational. Photo and signature columns should contain image filenames; the matching files belong in a <code>media/</code> folder inside the ZIP. Photos are stored as JPG up to 300 × 300 px. A unique class name in the Class column is assigned as class teacher if that class has no existing teacher. Section details are not applied because this system assigns class teachers at class level.</p>
    </section>

    <form method="post" action="<?= Url::to('/teachers/import') ?>" enctype="multipart/form-data" class="mt-5 rounded-2xl border border-green-900/60 dashboard-gradient p-5">
        <?= Csrf::field() ?>
        <label class="block text-sm">
            <span class="mb-1.5 block text-slate-300">CSV or ZIP package</span>
            <input type="file" name="import_file" accept=".csv,.zip,text/csv,application/zip" required class="w-full rounded-lg border border-green-100/15 bg-emerald-950/45 px-3 py-2.5 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-emerald-900 file:px-3 file:py-1.5 file:text-green-50">
        </label>
        <p class="mt-2 text-xs text-slate-400">Maximum upload size: 25 MB. Existing employee IDs, NIDs, and email addresses are skipped to prevent duplicates.</p>
        <div class="mt-5 flex justify-end"><button class="form-action-button">Import teachers</button></div>
    </form>

    <?php if ($report !== null): ?>
        <section class="mt-5 rounded-2xl border border-green-900/60 dashboard-gradient p-5">
            <h2 class="font-semibold">Import results</h2>
            <p class="mt-1 text-sm text-white"><?= (int) $report['imported'] ?> teacher(s) imported, <?= (int) $report['skipped'] ?> skipped.</p>
            <?php foreach (['warnings' => 'Review', 'problems' => 'Skipped rows'] as $key => $label): ?>
                <?php if (!empty($report[$key])): ?>
                    <h3 class="mt-4 text-sm font-semibold text-amber-200"><?= $label ?></h3>
                    <ul class="mt-2 space-y-1 text-xs text-amber-100"><?php foreach ($report[$key] as $message): ?><li><?= View::escape($message) ?></li><?php endforeach; ?></ul>
                <?php endif; ?>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</div>
