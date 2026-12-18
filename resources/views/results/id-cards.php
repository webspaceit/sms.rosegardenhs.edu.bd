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
$rgb = array_map('hexdec', str_split(substr($primary, 1), 2));
$onPrimary = (0.299 * $rgb[0] + 0.587 * $rgb[1] + 0.114 * $rgb[2]) > 155 ? '#17251c' : '#ffffff';
?>
<style>
    #student-id-cards .student-id-card{position:relative;container-type:inline-size;width:100%;max-width:280px;aspect-ratio:2 / 3;margin-inline:auto;overflow:hidden;background:#fff!important;border:1px solid #cbd5d1;border-radius:5px;box-shadow:0 8px 22px #0003;print-color-adjust:exact;-webkit-print-color-adjust:exact}
    #student-id-cards .card-art{position:absolute;inset:0;width:100%;height:100%;pointer-events:none}
    #student-id-cards .card-heading{position:absolute;top:2%;left:4%;right:4%;text-align:center;color:#fff!important}
    #student-id-cards .card-heading *{color:var(--card-on-primary)!important}
    #student-id-cards .card-logo{display:block;width:18%;max-width:48px;height:auto;object-fit:contain;margin:0 auto 2%;border-radius:0;box-sizing:border-box;padding:2px;overflow:visible}
    #student-id-cards .card-school{font-size:5.1cqw;font-weight:800;line-height:1.15;text-transform:uppercase}
    #student-id-cards .card-campus{font-size:5cqw;font-weight:700;line-height:1.2;margin-top:1%}
    #student-id-cards .card-photo{position:absolute;top:24%;left:35%;width:30%;height:auto;aspect-ratio:1;border:1.5px solid var(--card-primary);outline:2px solid #fff;border-radius:17%;background:#e9edf1!important;object-fit:cover;display:grid;place-items:center;color:var(--card-ink)!important;font-size:9cqw;font-weight:700}
    #student-id-cards .card-id{position:absolute;top:45.5%;left:50%;transform:translateX(-50%);width:max-content;max-width:90%;padding:0 .8em;text-align:center;overflow-wrap:anywhere;background:var(--card-primary)!important;color:var(--card-on-primary)!important;border:1px solid var(--card-accent);border-radius:20px;font-size:4cqw;font-weight:700;line-height:1.3}
    #student-id-cards .card-name{position:absolute;top:51.5%;left:5%;width:90%;text-align:center;color:var(--card-primary)!important;font-size:6cqw;font-weight:800;line-height:1.15}
    #student-id-cards .card-details{position:absolute;top:58%;left:9%;right:7%;margin:0;color:var(--card-ink)!important;font-size:4.1cqw;line-height:1.25;font-weight:600}
    #student-id-cards .card-details div{display:grid;grid-template-columns:30% 4% 1fr;gap:1%}
    #student-id-cards .card-details *{color:var(--card-ink)!important}
    #student-id-cards .card-type{position:absolute;top:80%;left:50%;transform:translateX(-50%);width:max-content;max-width:85%;padding:.25em 1em;border-radius:999px;text-align:center;background:var(--card-primary)!important;color:var(--card-on-primary)!important;font-size:4.5cqw;font-weight:800;line-height:1.2;letter-spacing:.06em;text-transform:uppercase}
    #student-id-cards .card-signatures{position:absolute;top:88%;left:0;right:0;display:grid;grid-template-columns:1fr 1fr;align-items:end;text-align:center;color:var(--card-ink)!important;font-size:3.2cqw;font-weight:700}
    #student-id-cards .card-signatures img{display:block;height:7cqw;width:100%;max-width:none;object-fit:contain;transform:translateY(2cqw) scale(1.4);transform-origin:center bottom}
    #student-id-cards .card-signatures span{color:var(--card-ink)!important}
    #student-id-cards .card-footer{position:absolute;bottom:0;left:0;right:0;height:5%;display:grid;grid-template-columns:1fr 1fr;text-align:center;align-items:center;color:var(--card-on-primary)!important;background:var(--card-primary)!important;font-size:3.5cqw;font-weight:700}
    #student-id-cards .card-footer span{color:var(--card-on-primary)!important}
    #student-id-cards .card-seal{position:absolute;bottom:.5%;left:44%;width:12%;height:auto;z-index:2;pointer-events:none}
    #student-id-cards [data-layout="1"] .card-photo{top:25%}
    #student-id-cards [data-layout="1"] .card-id{top:46%}
    #student-id-cards [data-layout="2"] .card-photo{top:26%}
    #student-id-cards [data-layout="2"] .card-id{top:47%}
    #student-id-cards [data-layout="2"] .card-heading{top:5%}
    #student-id-cards [data-layout="2"] .card-logo{width:16%;max-width:44px}
    #student-id-cards [data-layout="3"] .card-photo,
    #student-id-cards [data-layout="4"] .card-photo{top:26%;left:17%;width:27%}
    #student-id-cards [data-layout="3"] .card-name,
    #student-id-cards [data-layout="4"] .card-name{top:27%;left:48%;width:46%;text-align:left;font-size:5.2cqw}
    #student-id-cards [data-layout="3"] .card-id,
    #student-id-cards [data-layout="4"] .card-id{top:36%;left:48%;width:max-content;max-width:48%;transform:none;font-size:3.5cqw}
    #student-id-cards [data-layout="3"] .card-details{top:48%;left:18%;right:8%}
    #student-id-cards [data-layout="4"] .card-photo{left:5%;width:30%}
    #student-id-cards [data-layout="4"] .card-name,
    #student-id-cards [data-layout="4"] .card-id{left:40%;max-width:55%}
    #student-id-cards [data-layout="4"] .card-details{top:46%;left:9%;right:7%}
    #student-id-cards [data-layout="3"] .card-heading,
    #student-id-cards [data-layout="4"] .card-heading{top:0;left:0;right:0;min-height:24%;box-sizing:border-box;padding:.7% 4% 1%;display:flex;flex-direction:column;justify-content:center;align-items:center;background:var(--card-primary)!important}
    #student-id-cards [data-layout="3"] .card-logo,
    #student-id-cards [data-layout="4"] .card-logo{margin-bottom:1%}
    #student-id-cards [data-layout="3"] .card-photo,
    #student-id-cards [data-layout="4"] .card-photo{top:24%}
    #student-id-cards .card-heading .card-school,
    #student-id-cards .card-heading .card-campus{max-width:100%;overflow-wrap:anywhere}
    #student-id-cards [data-layout="3"] .card-type,
    #student-id-cards [data-layout="4"] .card-type{top:76%}
    @media print{
        @page{size:A4 portrait;margin:10mm}
        body *{visibility:hidden!important}
        #student-id-cards,#student-id-cards *{visibility:visible!important}
        #student-id-cards{position:absolute;inset:0;width:100%;margin:0;padding:0;background:#fff}
        .id-card-screen-controls{display:none!important}
        .student-id-card-grid{display:grid!important;grid-template-columns:repeat(3,2.125in)!important;justify-content:center;gap:5mm!important;margin:0!important}
        #student-id-cards .student-id-card{width:2.125in!important;height:3.1875in!important;max-width:none!important;aspect-ratio:auto!important;break-inside:avoid;page-break-inside:avoid;box-shadow:none!important;border:1px solid #94a3b8!important}
    }
</style>
<div id="student-id-cards">
    <div class="id-card-screen-controls flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-semibold">ID cards</h1>
            <p class="mt-1 text-sm text-white">Printable identity cards for the students of a class.</p>
        </div>
        <button type="button" onclick="window.print()" class="id-card-screen-controls form-action-button">Print ID cards</button>
    </div>

    <form method="get" action="<?= Url::to('/id-cards') ?>" class="id-card-screen-controls mt-7 grid gap-3 rounded-2xl border border-green-900/60 bg-[#0b3425]/80 p-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="grid gap-2 rounded-xl border border-emerald-300/25 bg-[#062f2d] p-4 sm:col-span-2 xl:col-span-4">
            <label for="id-card-template" class="text-base font-semibold text-white">Card template</label>
            <p class="text-sm text-slate-300">Choose one of 20 designs, then click Preview cards below.</p>
            <select id="id-card-template" name="template" class="w-full max-w-xl rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm">
                <?php foreach ($templates as $number => $name): ?>
                    <option value="<?= $number ?>"<?= $template === $number ? ' selected' : '' ?>><?= sprintf('%02d', $number) ?> · <?= View::escape($name) ?></option>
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
            <button class="form-action-button" type="submit">Save template for this year</button>
            <span class="text-sm">Saved design: <?= sprintf('%02d', $savedTemplate) ?> · <?= View::escape($templates[$savedTemplate]) ?></span>
        </form>
    <?php endif; ?>

    <div class="student-id-card-grid mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    <?php if ($students === []): ?>
        <p class="rounded-2xl border border-dashed border-slate-700 p-10 text-center text-sm text-slate-500 sm:col-span-2 xl:col-span-3">Choose a class to print its identity cards.</p>
    <?php else: foreach ($students as $student): ?>
        <?php $layout = intdiv($template - 1, 4); $variant = ($template - 1) % 4; ?>
        <article class="student-id-card" data-layout="<?= $layout ?>" data-variant="<?= $variant ?>" style="--card-primary:<?= $primary ?>;--card-accent:<?= $accent ?>;--card-ink:<?= $ink ?>;--card-on-primary:<?= $onPrimary ?>">
            <?php require __DIR__ . '/id-card-art.php'; ?>
            <header class="card-heading">
                <img class="card-logo" src="<?= View::escape($logoUrl) ?>" alt="">
                <div class="card-school"><?= View::escape($schoolName) ?></div>
                <div class="card-campus"><?= View::escape($campusName ?: 'Main Campus') ?></div>
            </header>
            <?php if (!empty($student['photo'])): ?>
                <img class="card-photo" src="<?= Url::to('/uploads/file?path=' . rawurlencode((string) $student['photo'])) ?>" alt="<?= View::escape((string) $student['name']) ?>">
            <?php else: ?>
                <span class="card-photo"><?= View::escape(strtoupper(substr((string) $student['name'], 0, 1))) ?></span>
            <?php endif; ?>
            <div class="card-id"><?= View::escape((string) $student['student_id']) ?></div>
            <div class="card-name"><?= View::escape((string) $student['name']) ?></div>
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
