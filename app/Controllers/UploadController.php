<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BranchContext;
use App\Core\Database;
use App\Core\Guard;
use App\Core\Request;
use App\Core\Url;

final class UploadController
{
    public function show(Request $request): void
    {
        if (!Auth::check()) { http_response_code(403); exit; }
        $relative = (string) $request->input('path', '');
        if ($relative === '' || str_contains($relative, '..') || str_starts_with($relative, '/') || str_contains($relative, "\\")) {
            http_response_code(404); exit;
        }
        if (!$this->mayRead($relative) && !Guard::isStaff()) { http_response_code(403); exit; }
        $root = realpath(BASE_PATH . '/storage/uploads');
        $path = realpath(BASE_PATH . '/storage/uploads/' . $relative);
        if ($root === false || $path === false || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path)) {
            http_response_code(404); exit;
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: inline; filename="' . basename($path) . '"');
        readfile($path);
    }

    private function mayRead(string $relative): bool
    {
        $user = Auth::user();
        if (!$user) return false;
        if (str_starts_with($relative, 'school-signatures/')) {
            if (!Guard::isStaff()) return false;
            $query = Database::connection()->prepare('SELECT 1 FROM school_settings WHERE value=:path AND branch_id=:branch LIMIT 1');
            $query->execute(['path' => $relative, 'branch' => BranchContext::id()]);
            return (bool) $query->fetchColumn();
        }
        if (str_starts_with($relative, 'school-logos/')) {
            if (!Guard::isStaff()) return false;
            $query = Database::connection()->prepare('SELECT 1 FROM school_settings WHERE `key`=\'school_logo\' AND value=:path AND branch_id=:branch LIMIT 1');
            $query->execute(['path' => $relative, 'branch' => BranchContext::id()]);
            return (bool) $query->fetchColumn();
        }
        if (str_starts_with($relative, 'teacher-photos/')) {
            if (!Guard::can('teachers.view') && !Guard::can('attendance.manage')) return false;
            $query = Database::connection()->prepare('SELECT 1 FROM teachers WHERE photo=:path AND branch_id=:branch LIMIT 1');
            $query->execute(['path' => $relative, 'branch' => BranchContext::id()]);
            return (bool) $query->fetchColumn();
        }
        if (str_starts_with($relative, 'teacher-signatures/')) {
            if (!Guard::isStaff() && !Guard::can('reports.view')) return false;
            $query = Database::connection()->prepare('SELECT 1 FROM teachers WHERE teacher_signature=:path AND branch_id=:branch LIMIT 1');
            $query->execute(['path' => $relative, 'branch' => BranchContext::id()]);
            return (bool) $query->fetchColumn();
        }
        if (str_starts_with($relative, 'teacher-cvs/')) {
            if (!Guard::can('teachers.view')) return false;
            $query = Database::connection()->prepare('SELECT 1 FROM teachers WHERE teacher_cv=:path AND branch_id=:branch LIMIT 1');
            $query->execute(['path' => $relative, 'branch' => BranchContext::id()]);
            return (bool) $query->fetchColumn();
        }
        if (str_starts_with($relative, 'staff-photos/')) {
            if (!Guard::can('staff.view') && !Guard::can('staff-attendance.manage')) return false;
            $query = Database::connection()->prepare('SELECT 1 FROM staff WHERE photo=:path AND branch_id=:branch LIMIT 1');
            $query->execute(['path' => $relative, 'branch' => BranchContext::id()]);
            return (bool) $query->fetchColumn();
        }
        if (str_starts_with($relative, 'staff-cvs/')) {
            if (!Guard::can('staff.view')) return false;
            $query = Database::connection()->prepare('SELECT 1 FROM staff WHERE cv=:path AND branch_id=:branch LIMIT 1');
            $query->execute(['path' => $relative, 'branch' => BranchContext::id()]);
            return (bool) $query->fetchColumn();
        }
        if (str_starts_with($relative, 'class-teacher-signatures/')) {
            if (!Guard::can('teachers.view')) return false;
            $db = Database::connection();
            $classSignatureColumn = $db->query("SHOW COLUMNS FROM classes LIKE 'class_teacher_signature'")->fetch();
            if ($classSignatureColumn) {
                $query = $db->prepare('SELECT 1 FROM classes WHERE class_teacher_signature=:path AND class_teacher_id IS NOT NULL AND branch_id=:branch LIMIT 1');
                $query->execute(['path' => $relative, 'branch' => BranchContext::id()]);
                if ($query->fetchColumn()) return true;
            }
            $legacySignatureColumn = $db->query("SHOW COLUMNS FROM teacher_subject LIKE 'class_teacher_signature'")->fetch();
            if (!$legacySignatureColumn) return false;
            $query = $db->prepare('SELECT 1 FROM teacher_subject WHERE class_teacher_signature=:path AND is_class_teacher=1 AND branch_id=:branch LIMIT 1');
            $query->execute(['path' => $relative, 'branch' => BranchContext::id()]);
            return (bool) $query->fetchColumn();
        }
        if (str_starts_with($relative, 'student-photos/')) {
            if (Guard::can('students.view')) {
                $query = Database::connection()->prepare(
                    'SELECT 1 FROM students s LEFT JOIN student_guardian sg ON sg.student_id=s.id AND sg.branch_id=s.branch_id'
                    . ' LEFT JOIN guardians g ON g.id=sg.guardian_id AND g.branch_id=sg.branch_id'
                    . ' WHERE s.branch_id=:branch AND (s.photo=:student_photo OR s.father_photo=:father_photo OR s.mother_photo=:mother_photo OR g.photo=:guardian_photo) LIMIT 1'
                );
                $query->execute(['branch' => BranchContext::id(), 'student_photo' => $relative, 'father_photo' => $relative, 'mother_photo' => $relative, 'guardian_photo' => $relative]);
                return (bool) $query->fetchColumn();
            }
            if (Guard::can('attendance.manage')) {
                $query = Database::connection()->prepare(
                    'SELECT 1 FROM students WHERE photo=:photo AND branch_id=:branch LIMIT 1'
                );
                $query->execute(['photo' => $relative, 'branch' => BranchContext::id()]);
                return (bool) $query->fetchColumn();
            }
            $linkType = (string) ($user['link_type'] ?? '');
            $linkId = (int) ($user['link_id'] ?? 0);
            if ($linkType === 'student') {
                $query = Database::connection()->prepare('SELECT 1 FROM students WHERE id=:id AND branch_id=:branch AND (photo=:student_photo OR father_photo=:father_photo OR mother_photo=:mother_photo) LIMIT 1');
                $query->execute(['id' => $linkId, 'branch' => BranchContext::id(), 'student_photo' => $relative, 'father_photo' => $relative, 'mother_photo' => $relative]);
                return (bool) $query->fetchColumn();
            }
            if ($linkType === 'guardian') {
                $query = Database::connection()->prepare('SELECT 1 FROM guardians WHERE id=:id AND branch_id=:branch AND photo=:photo LIMIT 1');
                $query->execute(['id' => $linkId, 'branch' => BranchContext::id(), 'photo' => $relative]);
                if ($query->fetchColumn()) return true;
                $query = Database::connection()->prepare('SELECT 1 FROM student_guardian sg JOIN students s ON s.id=sg.student_id AND s.branch_id=sg.branch_id WHERE sg.guardian_id=:id AND sg.branch_id=:branch AND (s.photo=:student_photo OR s.father_photo=:father_photo OR s.mother_photo=:mother_photo) LIMIT 1');
                $query->execute(['id' => $linkId, 'branch' => BranchContext::id(), 'student_photo' => $relative, 'father_photo' => $relative, 'mother_photo' => $relative]);
                return (bool) $query->fetchColumn();
            }
            return false;
        }
        if (str_starts_with($relative, 'student-documents/')) {
            $sql = 'SELECT 1 FROM student_documents d JOIN students s ON s.id = d.student_id AND s.branch_id = d.branch_id'
                . ' WHERE d.file_path = :path AND d.branch_id = :branch';
            $bindings = ['path' => $relative, 'branch' => BranchContext::id()];
            if (!Guard::can('students.view')) {
                $linkType = (string) ($user['link_type'] ?? '');
                if ($linkType === 'student') {
                    $sql .= ' AND s.id = :student_id';
                    $bindings['student_id'] = (int) ($user['link_id'] ?? 0);
                } elseif ($linkType === 'guardian') {
                    $sql .= ' AND EXISTS (SELECT 1 FROM student_guardian sg WHERE sg.student_id = s.id AND sg.guardian_id = :guardian_id AND sg.branch_id = s.branch_id)';
                    $bindings['guardian_id'] = (int) ($user['link_id'] ?? 0);
                } else {
                    return false;
                }
            }
            $query = Database::connection()->prepare($sql . ' LIMIT 1');
            $query->execute($bindings);
            return (bool) $query->fetchColumn();
        }
        if (str_starts_with($relative, 'study-materials/')) {
            if (Guard::can('study-materials.manage')) {
                $query = Database::connection()->prepare('SELECT 1 FROM study_materials WHERE file_path=:path AND branch_id=:branch LIMIT 1');
                $query->execute(['path' => $relative, 'branch' => BranchContext::id()]);
                if ($query->fetchColumn()) return true;
            }
            $linkType = (string) ($user['link_type'] ?? '');
            $linkId = (int) ($user['link_id'] ?? 0);
            if ($linkType === 'teacher') {
                $query = Database::connection()->prepare('SELECT 1 FROM study_materials WHERE file_path=:path AND teacher_id=:id AND branch_id=:branch LIMIT 1');
                $query->execute(['path' => $relative, 'id' => $linkId, 'branch' => BranchContext::id()]);
                return (bool) $query->fetchColumn();
            }
            if ($linkType === 'student' || $linkType === 'guardian') {
                $relation = $linkType === 'student' ? 's.id=:id' : 'sg.guardian_id=:id';
                $query = Database::connection()->prepare(
                    'SELECT 1 FROM study_materials m JOIN students s ON s.class_id=m.class_id AND s.branch_id=m.branch_id '
                    . ($linkType === 'guardian' ? 'JOIN student_guardian sg ON sg.student_id=s.id AND sg.branch_id=s.branch_id ' : '')
                    . 'WHERE m.file_path=:path AND m.branch_id=:branch AND ' . $relation . ' AND s.status=\'active\' LIMIT 1'
                );
                $query->execute(['path' => $relative, 'id' => $linkId, 'branch' => BranchContext::id()]);
                return (bool) $query->fetchColumn();
            }
            return false;
        }
        if (str_starts_with($relative, 'exam-attachments/')) {
            if (!Guard::can('exam-suggestions.manage')) return false;
            $query = Database::connection()->prepare('SELECT 1 FROM exam_suggestions WHERE file_path=:path AND branch_id=:branch LIMIT 1');
            $query->execute(['path' => $relative, 'branch' => BranchContext::id()]);
            return (bool) $query->fetchColumn();
        }
        return false;
    }
}
