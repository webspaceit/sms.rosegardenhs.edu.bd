<?php
declare(strict_types=1);

require __DIR__ . '/../app/Models/Notice.php';

use App\Models\Notice;

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('CREATE TABLE notices (id INTEGER PRIMARY KEY, audience_scope TEXT);'
    . 'CREATE TABLE notice_roles (notice_id INTEGER, role TEXT);'
    . 'CREATE TABLE notice_recipients (notice_id INTEGER, user_id INTEGER);'
    . "INSERT INTO notices VALUES (1,'everyone'), (2,'restricted'), (3,'restricted'), (4,'restricted');"
    . "INSERT INTO notice_roles VALUES (2,'teacher'), (4,'parent');"
    . 'INSERT INTO notice_recipients VALUES (3,42), (4,43);');

$query = $db->prepare('SELECT n.id FROM notices n WHERE 1=1' . Notice::audienceCondition() . ' ORDER BY n.id');
foreach ([['teacher', 10, [1, 2]], ['student', 42, [1, 3]], ['parent', 11, [1, 4]], ['student', 43, [1, 4]], ['student', 99, [1]]] as [$role, $user, $expected]) {
    $query->execute(['audience_role' => $role, 'audience_user' => $user]);
    $actual = array_map('intval', $query->fetchAll(PDO::FETCH_COLUMN));
    if ($actual !== $expected) throw new RuntimeException("Unexpected audience for $role / $user");
}
$db->exec('DELETE FROM notice_recipients WHERE notice_id = 3');
$query->execute(['audience_role' => 'student', 'audience_user' => 99]);
if (array_map('intval', $query->fetchAll(PDO::FETCH_COLUMN)) !== [1]) throw new RuntimeException('Removed recipient broadened audience.');
echo "Notice audience checks passed.\n";
