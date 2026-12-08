<?php
use App\Core\Url;
use App\Core\View;

$value = static fn (mixed $input): string => ($input !== null && trim((string) $input) !== '') ? View::escape($input) : '—';
$date = static function (mixed $input): string {
    if ($input === null || trim((string) $input) === '') return '—';
    try { return (new DateTimeImmutable((string) $input))->format('d-F-Y'); } catch (Throwable) { return (string) $input; }
};
$imageUrl = static fn (mixed $path): string => $path ? Url::to('/uploads/file?path=' . rawurlencode((string) $path)) : '';
$details = [
    'Employee ID' => $teacher['employee_id'] ?? null,
    'Full name' => $teacher['name'] ?? null,
    'National ID (NID)' => $teacher['nid'] ?? null,
    'Designation' => $teacher['designation_name'] ?? null,
    'Department' => $teacher['department_name'] ?? null,
    'Shift' => $teacher['shift_name'] ?? null,
    'Phone' => $teacher['phone'] ?? null,
    'Email' => $teacher['email'] ?? null,
    'Gender' => $teacher['gender'] ?? null,
    'Date of birth' => $date($teacher['date_of_birth'] ?? null),
    'Blood group' => $teacher['blood_group'] ?? null,
    'Qualification' => $teacher['qualification'] ?? null,
    'Experience (years)' => isset($teacher['experience_years']) ? (string) $teacher['experience_years'] : null,
    'Joining date' => $date($teacher['joining_date'] ?? null),
    'Address' => $teacher['address'] ?? null,
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= View::escape($title) ?></title>
    <style>
        :root{font-family:Arial,Helvetica,sans-serif;color:#152b27;background:#eef3f1;font-size:13px}
        *{box-sizing:border-box}body{margin:0;padding:24px}.toolbar{display:flex;justify-content:flex-end;gap:10px;max-width:13.7in;margin:0 auto 14px}
        button{border:1px solid #a8bdb7;background:#fff;border-radius:6px;padding:9px 16px;color:#173b32;font-weight:700;cursor:pointer}
        .sheet{max-width:13.7in;min-height:7.8in;margin:auto;background:#fff;padding:28px 34px;border:1px solid #d4e0dc}
        header{display:flex;align-items:center;justify-content:space-between;border-bottom:2px solid #08795c;padding-bottom:16px;margin-bottom:20px}
        h1{font-size:24px;margin:0 0 5px;color:#075b48}header p{margin:0;color:#60746e}.identity{display:grid;grid-template-columns:1fr 160px;gap:24px;align-items:start;margin-bottom:18px}
        .identity h2{font-size:20px;margin:0 0 6px}.employee{font-size:14px;color:#51635e}.photo{width:145px;height:165px;object-fit:cover;border:1px solid #bccdc7;border-radius:5px;background:#f6f8f7}
        .details{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));border-top:1px solid #d5e0dc;border-left:1px solid #d5e0dc}
        .detail{min-height:60px;padding:9px 11px;border-right:1px solid #d5e0dc;border-bottom:1px solid #d5e0dc;overflow-wrap:anywhere}.detail dt{font-size:10px;text-transform:uppercase;letter-spacing:.06em;color:#63766f;margin-bottom:6px}.detail dd{margin:0;font-weight:600;white-space:pre-wrap}.detail.address{grid-column:span 2}
        h3{margin:22px 0 9px;font-size:15px;color:#075b48}.signature-list{display:flex;flex-wrap:wrap;gap:14px}.signature-card{min-width:220px;border:1px solid #d5e0dc;border-radius:5px;padding:10px 12px}.signature-card strong{display:block;margin-bottom:8px}.signature-card img{width:190px;height:65px;object-fit:contain;object-position:left center}.no-signature{height:65px;color:#7a8984;display:flex;align-items:center}
        @page{size:legal landscape;margin:10mm}
        @media print{ :root,body{background:#fff}body{padding:0}.toolbar{display:none}.sheet{max-width:none;min-height:0;margin:0;padding:0;border:0}.identity{grid-template-columns:1fr 145px}.details{grid-template-columns:repeat(4,minmax(0,1fr))}.detail{break-inside:avoid}h3,.signature-card{break-after:avoid} }
        @media(max-width:760px){body{padding:10px}.sheet{padding:18px}.details{grid-template-columns:repeat(2,minmax(0,1fr))}.identity{grid-template-columns:1fr 110px}.photo{width:105px;height:125px}}
    </style>
</head>
<body>
    <nav class="toolbar" aria-label="Profile actions"><button type="button" onclick="window.print()">Print / Save PDF</button><button type="button" onclick="window.close()">Close</button></nav>
    <main class="sheet">
        <header><div><h1>Teacher Profile</h1><p>Staff information and assigned class signature</p></div><div><strong>Employee ID</strong><br><?= $value($teacher['employee_id'] ?? null) ?></div></header>
        <section class="identity">
            <div><h2><?= $value($teacher['name'] ?? null) ?></h2><p class="employee"><?= $value($teacher['designation_name'] ?? null) ?> · <?= $value($teacher['department_name'] ?? null) ?></p></div>
            <?php if (!empty($teacher['photo'])): ?><img class="photo" src="<?= View::escape($imageUrl($teacher['photo'])) ?>" alt="Photo of <?= $value($teacher['name'] ?? 'teacher') ?>"><?php else: ?><div class="photo no-signature">No photo</div><?php endif; ?>
        </section>
        <dl class="details">
            <?php foreach ($details as $label => $detail): ?><div class="detail<?= $label === 'Address' ? ' address' : '' ?>"><dt><?= View::escape($label) ?></dt><dd><?= $label === 'Date of birth' || $label === 'Joining date' ? View::escape((string) $detail) : $value($detail) ?></dd></div><?php endforeach; ?>
        </dl>
        <section><h3>Teacher signature</h3><div class="signature-list">
            <?php if (!empty($teacher['teacher_signature'])): ?><div class="signature-card"><strong><?= $value($teacher['name'] ?? 'Teacher') ?></strong><img src="<?= View::escape($imageUrl($teacher['teacher_signature'])) ?>" alt="Signature of <?= $value($teacher['name'] ?? 'teacher') ?>"></div><?php else: ?><div class="signature-card"><strong>Signature</strong><div class="no-signature">No personal signature uploaded</div></div><?php endif; ?>
        </div></section>
        <section><h3>Class teacher signatures</h3><div class="signature-list">
            <?php $hasSignature = false; foreach ($signatures as $signature): if (empty($signature['signature'])) continue; $hasSignature = true; ?>
                <div class="signature-card"><strong><?= $value($signature['class_name'] ?? null) ?></strong><img src="<?= View::escape($imageUrl($signature['signature'])) ?>" alt="Class teacher signature for <?= $value($signature['class_name'] ?? 'class') ?>"></div>
            <?php endforeach; ?>
            <?php if (!$hasSignature): ?><div class="signature-card"><strong>Signature</strong><div class="no-signature">No class teacher signature uploaded</div></div><?php endif; ?>
        </div></section>
    </main>
</body>
</html>
