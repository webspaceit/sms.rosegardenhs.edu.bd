<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BranchContext;
use App\Core\Database;
use App\Core\Guard;
use App\Core\Request;
use App\Core\Url;
use App\Core\View;

final class TeacherProfileController
{
    public function show(Request $request): void
    {
        Guard::requirePermission('teachers.view');
        $branchId = BranchContext::id();
        $teacherQuery = Database::read()->prepare(
            'SELECT t.*, d.name AS designation_name, dept.name AS department_name, sh.name AS shift_name'
            . ' FROM teachers t'
            . ' LEFT JOIN designations d ON d.id=t.designation_id AND d.branch_id=t.branch_id'
            . ' LEFT JOIN departments dept ON dept.id=t.department_id AND dept.branch_id=t.branch_id'
            . ' LEFT JOIN shifts sh ON sh.id=t.shift_id AND sh.branch_id=t.branch_id'
            . ' WHERE t.id=:id AND t.branch_id=:branch LIMIT 1'
        );
        $teacherQuery->execute(['id' => max(0, (int) $request->input('id', 0)), 'branch' => $branchId]);
        $teacher = $teacherQuery->fetch();
        if (!$teacher) {
            http_response_code(404);
            echo 'Teacher record not found.';
            return;
        }

        $db = Database::read();
        $classSignatureColumn = $db->query("SHOW COLUMNS FROM classes LIKE 'class_teacher_signature'")->fetch();
        if ($classSignatureColumn) {
            $signatureQuery = $db->prepare(
                'SELECT name AS class_name, class_teacher_signature AS signature'
                . ' FROM classes WHERE class_teacher_id=:teacher AND branch_id=:branch'
                . ' ORDER BY numeric_level, name'
            );
            $signatureQuery->execute(['teacher' => (int) $teacher['id'], 'branch' => $branchId]);
            $signatures = $signatureQuery->fetchAll();
        } else {
            $legacySignatureColumn = $db->query("SHOW COLUMNS FROM teacher_subject LIKE 'class_teacher_signature'")->fetch();
            if ($legacySignatureColumn) {
                $signatureQuery = $db->prepare(
                    'SELECT c.name AS class_name, ts.class_teacher_signature AS signature'
                    . ' FROM teacher_subject ts JOIN classes c ON c.id=ts.class_id AND c.branch_id=ts.branch_id'
                    . ' WHERE ts.teacher_id=:teacher AND ts.branch_id=:branch AND ts.is_class_teacher=1'
                    . ' ORDER BY c.numeric_level, c.name'
                );
                $signatureQuery->execute(['teacher' => (int) $teacher['id'], 'branch' => $branchId]);
                $signatures = $signatureQuery->fetchAll();
            } else {
                $signatures = [];
            }
        }

        View::render('teachers/profile-popup', [
            'title' => 'Teacher profile - ' . (string) $teacher['name'],
            'user' => Auth::user(),
            'layout' => 'none',
            'teacher' => $teacher,
            'signatures' => $signatures,
        ]);
    }
}
