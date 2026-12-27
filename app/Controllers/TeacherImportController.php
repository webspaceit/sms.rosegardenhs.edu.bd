<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuditLog;
use App\Core\Auth;
use App\Core\BranchContext;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Guard;
use App\Core\IdentifierPrefix;
use App\Core\Request;
use App\Core\Toast;
use App\Core\Url;
use App\Core\View;
use DateTimeImmutable;
use RuntimeException;
use Throwable;
use ZipArchive;

/** Import teacher rows from CSV, optionally packaged with photo/signature files. */
final class TeacherImportController
{
    private const MAX_UPLOAD_BYTES = 26214400;
    private const MAX_ROWS = 500;

    public function show(Request $request): void
    {
        Guard::requirePermission('teachers.create');
        View::render('teachers/import', [
            'title' => 'Import teachers',
            'user' => Auth::user(),
            'report' => $_SESSION['_teacher_import_report'] ?? null,
        ]);
        unset($_SESSION['_teacher_import_report']);
    }

    public function example(Request $request): void
    {
        Guard::requirePermission('teachers.create');
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="teacher-import-template.csv"');
        header('X-Content-Type-Options: nosniff');
        $out = fopen('php://output', 'wb');
        fputcsv($out, ['Employee ID', 'Full name', 'Designation', 'Department', 'Expertise Subject', 'Phone', 'Email', 'Class', 'Section', 'Shift', 'Qualification', 'Date of birth', 'NID', 'Blood group', 'Joining date', 'Signature file', 'Photo file']);
        fclose($out);
        exit;
    }

    public function store(Request $request): void
    {
        Guard::requirePermission('teachers.create');
        if (!Csrf::verify($request)) {
            http_response_code(419);
            Toast::flash('Your session expired. Please try again.', 'error');
            $this->redirect();
        }

        $file = $_FILES['import_file'] ?? null;
        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || (int) ($file['size'] ?? 0) < 1 || (int) $file['size'] > self::MAX_UPLOAD_BYTES
            || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            Toast::flash('Choose a CSV or ZIP import file no larger than 25 MB.', 'error');
            $this->redirect();
        }

        $assets = [];
        $tempCsv = null;
        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        try {
            if ($extension === 'csv') {
                $tempCsv = (string) $file['tmp_name'];
            } elseif ($extension === 'zip') {
                [$tempCsv, $assets] = $this->readPackage((string) $file['tmp_name']);
            } else {
                throw new RuntimeException('Upload a CSV file or a ZIP containing teachers.csv and its media files.');
            }
            $rows = $this->readCsv($tempCsv);
            if ($tempCsv !== (string) $file['tmp_name']) @unlink($tempCsv);
            if ($rows === []) throw new RuntimeException('The CSV has no teacher rows.');
            $report = $this->importRows($rows, $assets);
            $_SESSION['_teacher_import_report'] = $report;
            AuditLog::record('teachers.imported', 'teachers', null, ['count' => (int) $report['imported']]);
            $message = $report['imported'] . ' teacher(s) imported, ' . $report['skipped'] . ' skipped.';
            Toast::flash($message, $report['skipped'] || $report['warnings'] ? 'warning' : 'success');
        } catch (Throwable $error) {
            if (is_string($tempCsv) && $tempCsv !== (string) ($file['tmp_name'] ?? '')) @unlink($tempCsv);
            Toast::flash($error instanceof RuntimeException ? $error->getMessage() : 'The teacher import could not be completed. Check the CSV and media files.', 'error');
        }
        $this->redirect();
    }

    /** @return array{0:string,1:array<string,string>} CSV temp path and media bytes by safe archive name */
    private function readPackage(string $path): array
    {
        if (!class_exists(ZipArchive::class)) throw new RuntimeException('ZIP import support is not enabled on this server. Upload a CSV without photos instead.');
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) throw new RuntimeException('The ZIP file could not be opened.');
        $csv = null;
        $assets = [];
        $total = 0;
        try {
            if ($zip->numFiles > 200) throw new RuntimeException('The ZIP can contain at most 200 files.');
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (!$stat) continue;
                $name = (string) $stat['name'];
                $size = (int) ($stat['size'] ?? 0);
                $total += $size;
                if ($total > 100 * 1024 * 1024) throw new RuntimeException('The expanded ZIP contents exceed 100 MB.');
                if (str_contains($name, '..') || str_starts_with($name, '/') || str_contains($name, '\\')) throw new RuntimeException('The ZIP contains an unsafe file path.');
                if (str_ends_with($name, '/')) continue;
                $contents = $zip->getFromIndex($i);
                if (!is_string($contents)) continue;
                if (strtolower(basename($name)) === 'teachers.csv') {
                    if ($size > 5 * 1024 * 1024) throw new RuntimeException('The CSV inside the ZIP exceeds 5 MB.');
                    $csv = tempnam(sys_get_temp_dir(), 'teacher-import-');
                    if ($csv === false || file_put_contents($csv, $contents) === false) throw new RuntimeException('A temporary CSV file could not be created.');
                } elseif (str_starts_with($name, 'media/') && $size <= 5 * 1024 * 1024) {
                    $assets[basename($name)] = $contents;
                }
            }
        } finally {
            $zip->close();
        }
        if ($csv === null) throw new RuntimeException('The ZIP must contain a teachers.csv file.');
        return [$csv, $assets];
    }

    /** @return list<array<string,string>> */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) throw new RuntimeException('The CSV file could not be read.');
        $headers = null;
        $rows = [];
        $lineNumber = 0;
        while (($values = fgetcsv($handle)) !== false) {
            $lineNumber++;
            if ($values === [null] || $values === []) continue;
            if ($headers === null) {
                $headers = [];
                foreach ($values as $i => $value) {
                    $key = strtolower(trim((string) $value));
                    if ($i === 0) $key = str_replace("\xEF\xBB\xBF", '', $key);
                    $key = preg_replace('/[^a-z0-9]+/', '_', $key) ?? '';
                    $aliases = [
                        'teachers_name' => 'name', 'teacher_s_name' => 'name', 'teacher_name' => 'name', 'full_name' => 'name',
                        'teacher_s_id' => 'employee_id', 'teacher_s_id_' => 'employee_id', 'employee_id' => 'employee_id',
                        'designation' => 'designation', 'department' => 'department', 'expertise_subject' => 'expertise_subject',
                        'expertise_subjects' => 'expertise_subject', 'mobile_number' => 'phone', 'phone' => 'phone',
                        'email_address' => 'email', 'email' => 'email', 'class' => 'class', 'section' => 'section', 'shift' => 'shift',
                        'last_degree' => 'qualification', 'qualification' => 'qualification', 'date_of_birth' => 'date_of_birth', 'dob' => 'date_of_birth',
                        'nid_number' => 'nid', 'national_id' => 'nid', 'nid' => 'nid', 'blood_group' => 'blood_group',
                        'date_of_join' => 'joining_date', 'joining_date' => 'joining_date', 'signature_file' => 'signature_file',
                        'class_teacher_signature' => 'signature_file', 'photo_file' => 'photo_file', 'p_p_size_photo' => 'photo_file',
                        'class_teacher_if_any' => 'class_teacher_group',
                        'branch' => 'branch',
                    ];
                    $canonical = $aliases[$key] ?? $key;
                    if ($canonical !== '') $headers[$i] = $canonical;
                }
                $next = fgetcsv($handle);
                if ($next !== false) {
                    $lineNumber++;
                    $subHeaders = [];
                    foreach ($next as $i => $value) {
                        $label = strtolower(trim((string) $value));
                        $label = preg_replace('/[^a-z0-9]+/', '_', $label) ?? '';
                        if (in_array($label, ['class', 'section', 'shift'], true)) $subHeaders[$i] = $label;
                    }
                    if (count($subHeaders) === 3 && isset($headers[array_key_first($subHeaders)])
                        && in_array($headers[array_key_first($subHeaders)], ['class_teacher_group', 'class'], true)) {
                        foreach ($subHeaders as $i => $label) $headers[$i] = $label;
                    } else {
                        // It was a student row, not a second header line.
                        $firstRow = $this->csvRow($next, $headers, $lineNumber);
                        if (count(array_filter($firstRow, static fn (string $v, string $key): bool => $key !== '__line' && $v !== '', ARRAY_FILTER_USE_BOTH)) > 0) $rows[] = $firstRow;
                    }
                }
                if (!in_array('name', $headers, true) || count($headers) !== count(array_unique($headers))) {
                    fclose($handle);
                    throw new RuntimeException('CSV headers must include a unique Full name or Teacher’s Name column.');
                }
                continue;
            }
            if (count($rows) >= self::MAX_ROWS) { fclose($handle); throw new RuntimeException('A single import can contain up to 500 teachers.'); }
            $row = $this->csvRow($values, $headers, $lineNumber);
            if (count(array_filter($row, static fn (string $v, string $key): bool => $key !== '__line' && $v !== '', ARRAY_FILTER_USE_BOTH)) > 0) $rows[] = $row;
        }
        fclose($handle);
        return $rows;
    }

    /** @param array<int,string> $values @param array<int,string> $headers @return array<string,string> */
    private function csvRow(array $values, array $headers, int $lineNumber): array
    {
        $row = ['__line' => (string) $lineNumber];
        foreach ($headers as $i => $key) {
            if ($key === 'class_teacher_group') continue;
            $row[$key] = trim((string) ($values[$i] ?? ''));
        }
        return $row;
    }

    /** @param list<array<string,string>> $rows @param array<string,string> $assets */
    private function importRows(array $rows, array $assets): array
    {
        $db = Database::connection();
        $branch = BranchContext::id();
        $existing = $db->query('SELECT employee_id, nid, email FROM teachers');
        $ids = $nids = $emails = [];
        foreach ($existing->fetchAll() as $record) {
            $ids[strtolower((string) $record['employee_id'])] = true;
            if (trim((string) $record['nid']) !== '') $nids[trim((string) $record['nid'])] = true;
            if (trim((string) $record['email']) !== '') $emails[strtolower(trim((string) $record['email']))] = true;
        }
        $designationRows = $db->prepare('SELECT id,name FROM designations WHERE branch_id=:branch');
        $designationRows->execute(['branch' => $branch]);
        $designations = [];
        foreach ($designationRows->fetchAll() as $record) $designations[$this->key((string) $record['name'])] = (int) $record['id'];
        $departmentRows = $db->prepare('SELECT id,name FROM departments WHERE branch_id=:branch');
        $departmentRows->execute(['branch' => $branch]);
        $departments = [];
        foreach ($departmentRows->fetchAll() as $record) $departments[$this->key((string) $record['name'])] = (int) $record['id'];
        $shiftRows = $db->prepare('SELECT id,name FROM shifts WHERE branch_id=:branch');
        $shiftRows->execute(['branch' => $branch]);
        $shifts = [];
        foreach ($shiftRows->fetchAll() as $record) $shifts[$this->key((string) $record['name'])] = (int) $record['id'];
        $classQuery = $db->prepare('SELECT id,name,class_teacher_id FROM classes WHERE branch_id=:branch');
        $classQuery->execute(['branch' => $branch]);
        $classes = [];
        foreach ($classQuery->fetchAll() as $record) $classes[$this->key((string) $record['name'])][] = $record;

        $teacherPrefix = IdentifierPrefix::get('teacher_id_prefix', 'TCH');
        $highest = 0;
        foreach (array_keys($ids) as $employeeId) if (preg_match('/^' . preg_quote(strtolower($teacherPrefix), '/') . '(\d+)$/i', str_replace('-', '', $employeeId), $m)) $highest = max($highest, (int) $m[1]);
        $imported = $skipped = $classDataCount = $classAssignments = 0;
        $warnings = $problems = [];
        foreach ($rows as $index => $row) {
            $line = (int) ($row['__line'] ?? ($index + 2));
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '' || mb_strlen($name) > 150) { $skipped++; $problems[] = "Row {$line}: teacher name is missing or longer than 150 characters."; continue; }
            $email = trim((string) ($row['email'] ?? ''));
            $nid = trim((string) ($row['nid'] ?? ''));
            if ($nid !== '' && preg_match('/^[0-9]+(?:\.[0-9]+)?[eE][+-]?[0-9]+$/', $nid)) {
                $warnings[] = "Row {$line}: the NID was rounded into scientific notation by Excel and was left blank. Upload the workbook-derived ZIP to preserve its full digits.";
                $nid = '';
            }
            $employeeId = str_replace('-', '', trim((string) ($row['employee_id'] ?? '')));
            if ($employeeId === '') {
                do { $highest++; $employeeId = $teacherPrefix . str_pad((string) $highest, 3, '0', STR_PAD_LEFT); } while (isset($ids[strtolower($employeeId)]));
            }
            $duplicates = [];
            if (isset($ids[strtolower($employeeId)])) $duplicates[] = 'Employee ID';
            if ($nid !== '' && isset($nids[$nid])) $duplicates[] = 'NID';
            if ($email !== '' && isset($emails[strtolower($email)])) $duplicates[] = 'email';
            if (strlen($employeeId) > 30) {
                $skipped++; $problems[] = "Row {$line}: Employee ID is longer than 30 characters."; continue;
            }
            if ($duplicates !== []) {
                $skipped++; $problems[] = "Row {$line}: duplicate " . implode(', ', $duplicates) . ' already exists; skipped.'; continue;
            }
            $phone = trim((string) ($row['phone'] ?? ''));
            $designation = trim((string) ($row['designation'] ?? ''));
            $designationId = null;
            if ($designation !== '') {
                $designationKey = $this->key($designation);
                if (!isset($designations[$designationKey])) {
                    $addDesignation = $db->prepare('INSERT INTO designations (name,branch_id,is_active,created_at) VALUES (:name,:branch,1,NOW())');
                    try { $addDesignation->execute(['name' => mb_substr($designation, 0, 100), 'branch' => $branch]); $designations[$designationKey] = (int) $db->lastInsertId(); }
                    catch (Throwable) { $skipped++; $problems[] = "Row {$line}: designation could not be added."; continue; }
                }
                $designationId = $designations[$designationKey];
            }
            $department = trim((string) ($row['department'] ?? ''));
            $departmentId = $departments[$this->key($department)] ?? null;
            if ($department !== '' && $departmentId === null) $warnings[] = "Row {$line}: department ‘{$department}’ was not found and was left blank.";
            $shift = trim((string) ($row['shift'] ?? ''));
            $shiftId = $shifts[$this->key($shift)] ?? null;
            if ($shift !== '' && $shiftId === null) $warnings[] = "Row {$line}: shift ‘{$shift}’ was not found and was left blank.";
            $dob = $this->parseDate((string) ($row['date_of_birth'] ?? ''));
            $joining = $this->parseDate((string) ($row['joining_date'] ?? ''));
            if ($dob === false || $joining === false) { $skipped++; $problems[] = "Row {$line}: check date values; use DD-MM-YYYY."; continue; }
            $blood = $this->bloodGroup((string) ($row['blood_group'] ?? ''));
            if ($nid !== '' && strlen($nid) > 30) { $skipped++; $problems[] = "Row {$line}: NID is longer than 30 characters."; continue; }
            if (strlen($phone) > 20 || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL) && $email !== '') { $skipped++; $problems[] = "Row {$line}: phone or email format is invalid."; continue; }

            $photo = $signature = null;
            try {
                $photo = $this->saveImageAsset((string) ($row['photo_file'] ?? ''), $assets, 'teacher-photos', true);
                $signature = $this->saveImageAsset((string) ($row['signature_file'] ?? ''), $assets, 'teacher-signatures', false);
            } catch (Throwable) {
                foreach (array_filter([$photo, $signature]) as $saved) @unlink(BASE_PATH . '/storage/uploads/' . $saved);
                $skipped++; $problems[] = "Row {$line}: an image file is missing, invalid, or too large."; continue;
            }
            $joinedDate = $joining ? new DateTimeImmutable($joining) : null;
            $experience = $joinedDate && $joinedDate <= new DateTimeImmutable('today') ? $joinedDate->diff(new DateTimeImmutable('today'))->y : 0;
            $qualification = trim((string) ($row['qualification'] ?? ''));
            $expertise = trim((string) ($row['expertise_subject'] ?? ''));
            $db->beginTransaction();
            try {
                $insert = $db->prepare('INSERT INTO teachers (employee_id,name,nid,department_id,shift_id,designation_id,phone,email,joining_date,gender,date_of_birth,blood_group,address,qualification,experience_years,photo,teacher_signature,expertise_subject,branch_id,created_at) VALUES (:employee_id,:name,:nid,:department,:shift,:designation,:phone,:email,:joining,:gender,:dob,:blood,:address,:qualification,:experience,:photo,:signature,:expertise,:branch,NOW())');
                $gender = trim((string) ($row['gender'] ?? ''));
                if (!in_array($gender, ['', 'Male', 'Female', 'Other'], true)) $gender = '';
                $insert->execute([
                    'employee_id' => $employeeId, 'name' => $name, 'nid' => $nid !== '' ? $nid : null,
                    'department' => $departmentId, 'shift' => $shiftId, 'designation' => $designationId,
                    'phone' => $phone !== '' ? $phone : null, 'email' => $email !== '' ? $email : null,
                    'joining' => $joining, 'gender' => $gender !== '' ? $gender : null, 'dob' => $dob,
                    'blood' => $blood, 'address' => trim((string) ($row['address'] ?? '')) ?: null,
                    'qualification' => $qualification !== '' ? $qualification : null, 'experience' => $experience,
                    'photo' => $photo, 'signature' => $signature, 'expertise' => $expertise !== '' ? mb_substr($expertise, 0, 255) : null,
                    'branch' => $branch,
                ]);
                $teacherPk = (int) $db->lastInsertId();
                $classText = trim((string) ($row['class'] ?? ''));
                if ($classText !== '') {
                    $classNames = preg_split('/\s{2,}|[,;|]+/u', $classText, -1, PREG_SPLIT_NO_EMPTY) ?: [$classText];
                    foreach ($classNames as $className) {
                        $matches = $classes[$this->key((string) $className)] ?? [];
                        if (count($matches) !== 1) {
                            $warnings[] = "Row {$line}: class ‘" . trim((string) $className) . "’ was not uniquely matched; no class-teacher assignment was made for it.";
                            continue;
                        }
                        $classRecord = $matches[0];
                        if ($classRecord['class_teacher_id'] !== null && (int) $classRecord['class_teacher_id'] !== $teacherPk) {
                            $warnings[] = "Row {$line}: class ‘" . (string) $classRecord['name'] . "’ already has a class teacher, so the existing assignment was kept.";
                            continue;
                        }
                        $assign = $db->prepare('UPDATE classes SET class_teacher_id=:teacher,class_teacher_signature=:signature WHERE id=:class AND branch_id=:branch AND (class_teacher_id IS NULL OR class_teacher_id=:teacher)');
                        $assign->execute(['teacher' => $teacherPk, 'signature' => $signature, 'class' => (int) $classRecord['id'], 'branch' => $branch]);
                        if ($assign->rowCount() > 0 || (int) ($classRecord['class_teacher_id'] ?? 0) === $teacherPk) {
                            $classAssignments++;
                            $classes[$this->key((string) $classRecord['name'])][0]['class_teacher_id'] = $teacherPk;
                        }
                    }
                }
                $db->commit();
            } catch (Throwable $error) {
                if ($db->inTransaction()) $db->rollBack();
                foreach (array_filter([$photo, $signature]) as $saved) @unlink(BASE_PATH . '/storage/uploads/' . $saved);
                $skipped++; $problems[] = "Row {$line}: could not be saved; verify the teacher values and run the database migration."; continue;
            }
            $imported++;
            $ids[strtolower($employeeId)] = true;
            if ($nid !== '') $nids[$nid] = true;
            if ($email !== '') $emails[strtolower($email)] = true;
            if (trim((string) ($row['class'] ?? '')) !== '' || trim((string) ($row['section'] ?? '')) !== '') $classDataCount++;
        }
        if ($classAssignments) $warnings[] = $classAssignments . ' class-teacher assignment(s) were applied. Assignments are class-wide in this system; section details from the spreadsheet are not applied.';
        elseif ($classDataCount) $warnings[] = $classDataCount . ' row(s) include class/section teacher details. Review them in Class Teachers; this system assigns teachers at class level, while some spreadsheet entries contain multiple sections.';
        return ['imported' => $imported, 'skipped' => $skipped, 'warnings' => array_slice(array_values(array_unique($warnings)), 0, 50), 'problems' => array_slice($problems, 0, 50)];
    }

    private function saveImageAsset(string $filename, array $assets, string $directory, bool $photo): ?string
    {
        $filename = trim($filename);
        if ($filename === '') return null;
        $filename = basename(str_replace('\\', '/', $filename));
        $bytes = $assets[$filename] ?? null;
        if (!is_string($bytes) || strlen($bytes) > 5 * 1024 * 1024) throw new RuntimeException('A referenced image is missing from the ZIP or exceeds 5 MB.');
        $info = @getimagesizefromstring($bytes);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        if (!$info || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) throw new RuntimeException('A referenced photo or signature is not a supported JPG, PNG, or WebP image.');
        $extension = $mime === 'image/jpeg' ? 'jpg' : ($mime === 'image/png' ? 'png' : 'webp');
        $relative = $directory . '/' . bin2hex(random_bytes(16)) . '.' . ($photo ? 'jpg' : $extension);
        $target = BASE_PATH . '/storage/uploads/' . $relative;
        $folder = dirname($target);
        if (!is_dir($folder) && !mkdir($folder, 0750, true) && !is_dir($folder)) throw new RuntimeException('Upload storage is not available.');
        if ($photo) {
            if (!function_exists('imagecreatefromstring')) throw new RuntimeException('Photo processing is unavailable on this server.');
            $source = @imagecreatefromstring($bytes);
            if (!$source) throw new RuntimeException('A teacher photo could not be read.');
            $width = imagesx($source); $height = imagesy($source);
            $scale = min(1, 300 / max($width, $height));
            $w = max(1, (int) round($width * $scale)); $h = max(1, (int) round($height * $scale));
            $image = imagecreatetruecolor($w, $h);
            $white = imagecolorallocate($image, 255, 255, 255); imagefill($image, 0, 0, $white);
            imagecopyresampled($image, $source, 0, 0, 0, 0, $w, $h, $width, $height);
            imagedestroy($source);
            $saved = imagejpeg($image, $target, 88); imagedestroy($image);
            if (!$saved) throw new RuntimeException('A teacher photo could not be saved.');
        } elseif (file_put_contents($target, $bytes) === false) throw new RuntimeException('A teacher signature could not be saved.');
        return $relative;
    }

    private function parseDate(string $value): string|false|null
    {
        $value = trim($value);
        if ($value === '') return null;
        foreach (['!d-m-Y', '!d/m/Y', '!Y-m-d', '!d-M-Y', '!d-F-Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value);
            $errors = DateTimeImmutable::getLastErrors();
            if ($date && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) return $date->format('Y-m-d');
        }
        return false;
    }

    private function bloodGroup(string $value): ?string
    {
        $value = strtoupper(str_replace(['(+VE)', '(-VE)', ' POSITIVE', ' NEGATIVE', ' '], ['+', '-', '+', '-', ''], trim($value)));
        return in_array($value, ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], true) ? $value : null;
    }

    private function key(string $value): string { return strtolower(preg_replace('/[^a-z0-9]+/i', '', trim($value)) ?? ''); }
    private function redirect(): never { header('Location: ' . Url::to('/teachers/import')); exit; }
}
