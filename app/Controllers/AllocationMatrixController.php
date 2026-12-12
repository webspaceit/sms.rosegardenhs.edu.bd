<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BranchContext;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Guard;
use App\Core\Request;
use App\Core\Toast;
use App\Core\Url;
use App\Core\View;
use App\Models\Catalogue;

/**
 * The teacher allocation matrix.
 *
 * Shows every subject of a class beside the teacher who teaches it, and lets
 * an administrator change the teacher in one step.
 */
final class AllocationMatrixController
{
    public function index(Request $request): void
    {
        Guard::requirePermission('classes.manage');

        $classId = (int) $request->input('class_id', 0);
        if ($classId <= 0) {
            $first = array_key_first(Catalogue::classes());
            $classId = $first !== null ? (int) $first : 0;
        }

        View::render('allocation/index', [
            'title' => 'Allocation matrix',
            'user' => Auth::user(),
            'classes' => Catalogue::classes(),
            'classId' => $classId,
            'rows' => $this->matrix($classId),
            'usedSubjectCodes' => $this->usedSubjectCodes(),
            'availableSubjects' => $this->availableSubjects($classId),
            'teachers' => $this->teachersWithEmployeeIds(),
            'assignmentCategories' => array_values(Catalogue::subjectTypes()),
        ]);
    }

    public function assign(Request $request): void
    {
        Guard::requirePermission('classes.manage');
        $classId = (int) $request->input('class_id', 0);
        $redirect = '/allocation-matrix?class_id=' . $classId;
        if (!Csrf::verify($request)) {
            http_response_code(419);
            Toast::flash('Your session expired. Please try again.', 'error');
            header('Location: ' . Url::to($redirect));
            exit;
        }

        $branchId = BranchContext::id();
        $classCheck = Database::connection()->prepare('SELECT 1 FROM classes WHERE id=:id AND branch_id=:branch LIMIT 1');
        $classCheck->execute(['id' => $classId, 'branch' => $branchId]);
        if ($classCheck->fetchColumn() === false) {
            Toast::flash('Choose a class in the active campus.', 'error');
            header('Location: ' . Url::to('/allocation-matrix'));
            exit;
        }

        $rawSubjectIds = $request->input('subject_ids', []);
        $subjectIds = [];
        if (is_array($rawSubjectIds)) {
            foreach ($rawSubjectIds as $rawId) {
                $id = filter_var($rawId, FILTER_VALIDATE_INT);
                if ($id !== false && $id > 0) $subjectIds[] = (int) $id;
            }
        }
        $subjectIds = array_values(array_unique($subjectIds));
        $category = trim((string) $request->input('assignment_category', ''));
        $validCategories = array_values(Catalogue::subjectTypes());
        if ($subjectIds === [] || count($subjectIds) > 100 || !in_array($category, $validCategories, true)) {
            Toast::flash('Select one or more subjects and a valid class category.', 'error');
            header('Location: ' . Url::to($redirect));
            exit;
        }

        $marksAsScored = $category === 'Assessment Subject' ? 0 : 1;
        $db = Database::connection();
        try {
            $db->beginTransaction();
            $subjectPlaceholders = [];
            $subjectBindings = ['branch' => $branchId, 'class_id' => $classId];
            foreach ($subjectIds as $index => $subjectId) {
                $placeholder = ':subject_' . $index;
                $subjectPlaceholders[] = $placeholder;
                $subjectBindings['subject_' . $index] = $subjectId;
            }
            $available = $db->prepare(
                'SELECT s.id FROM subjects s WHERE s.branch_id=:branch AND s.is_active=1'
                . ' AND s.id IN (' . implode(',', $subjectPlaceholders) . ')'
                . ' AND NOT EXISTS (SELECT 1 FROM class_subject cs WHERE cs.class_id=:class_id AND cs.subject_id=s.id AND cs.branch_id=s.branch_id)'
            );
            $available->execute($subjectBindings);
            $validIds = array_map('intval', $available->fetchAll(\PDO::FETCH_COLUMN));
            if (count($validIds) !== count($subjectIds)) {
                throw new \RuntimeException('One or more selected subjects are inactive, already assigned, or belong to another campus.');
            }

            $nextOrderQuery = $db->prepare('SELECT COALESCE(MAX(sort_order),0) FROM class_subject WHERE class_id=:class_id AND branch_id=:branch');
            $nextOrderQuery->execute(['class_id' => $classId, 'branch' => $branchId]);
            $sortOrder = (int) $nextOrderQuery->fetchColumn();
            $insert = $db->prepare(
                'INSERT INTO class_subject (class_id,subject_id,assignment_category,counts_in_result,full_marks,pass_marks,sort_order,branch_id,created_at)'
                . ' VALUES (:class_id,:subject_id,:category,:counts_in_result,100,33,:sort_order,:branch,NOW())'
            );
            foreach ($validIds as $subjectId) {
                $insert->execute([
                    'class_id' => $classId,
                    'subject_id' => $subjectId,
                    'category' => $category,
                    'counts_in_result' => $marksAsScored,
                    'sort_order' => ++$sortOrder,
                    'branch' => $branchId,
                ]);
            }
            $db->commit();
        } catch (\Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            if ($error instanceof \RuntimeException) {
                Toast::flash($error->getMessage(), 'error');
            } else {
                \App\Core\ErrorLog::write($error);
                Toast::flash('The subjects could not be added to this class.', 'error');
            }
            header('Location: ' . Url::to($redirect));
            exit;
        }

        Toast::flash(count($validIds) . ' subject(s) added to the class as ' . $category . '.');
        header('Location: ' . Url::to($redirect));
        exit;
    }

    public function update(Request $request): void
    {
        Guard::requirePermission('classes.manage');

        if (!Csrf::verify($request)) {
            http_response_code(419);
            Toast::flash('Your session expired. Please try again.', 'error');
            header('Location: ' . Url::to('/allocation-matrix'));
            exit;
        }

        $classId = (int) $request->input('class_id', 0);
        $classCheck = Database::connection()->prepare('SELECT 1 FROM classes WHERE id=:id AND branch_id=:branch LIMIT 1');
        $classCheck->execute(['id' => $classId, 'branch' => BranchContext::id()]);
        if ($classCheck->fetchColumn() === false) {
            Toast::flash('Choose a class in the active campus.', 'error');
            header('Location: ' . Url::to('/allocation-matrix'));
            exit;
        }
        $subjects = $request->input('subjects', []);
        $subjects = is_array($subjects) ? $subjects : [];
        $assignmentCategories = $request->input('assignment_categories', []);
        $assignmentCategories = is_array($assignmentCategories) ? $assignmentCategories : [];
        $subjectCodes = $request->input('subject_codes', []);
        $subjectCodes = is_array($subjectCodes) ? $subjectCodes : [];
        $subjectOrder = $request->input('subject_order');

        $teacherIds = array_map('intval', array_keys($this->teachersWithEmployeeIds()));
        // The matrix is built from this class's existing assignments. Validate
        // against that same set instead of the general active-subject catalogue:
        // a subject may remain assigned to a class after it is deactivated in
        // the catalogue, and must still be editable here.
        $assignedSubjectsQuery = Database::connection()->prepare(
            'SELECT subject_id FROM class_subject WHERE class_id=:class_id AND branch_id=:branch'
        );
        $assignedSubjectsQuery->execute(['class_id' => $classId, 'branch' => BranchContext::id()]);
        $validSubjects = array_map('intval', $assignedSubjectsQuery->fetchAll(\PDO::FETCH_COLUMN));
        $validCategories = array_values(Catalogue::subjectTypes());

        foreach ($subjects as $subjectId => $teacherId) {
            if ((int) $teacherId > 0 && !in_array((int) $teacherId, $teacherIds, true)) {
                Toast::flash('One of the chosen teachers no longer exists.', 'error');
                header('Location: ' . Url::to('/allocation-matrix?class_id=' . $classId));
                exit;
            }
            if (!in_array((int) $subjectId, $validSubjects, true)) {
                Toast::flash('One of the chosen subjects no longer exists.', 'error');
                header('Location: ' . Url::to('/allocation-matrix?class_id=' . $classId));
                exit;
            }
        }
        foreach ($assignmentCategories as $subjectId => $category) {
            if (!in_array((int) $subjectId, $validSubjects, true) || !in_array((string) $category, $validCategories, true)) {
                Toast::flash('Choose a valid category for each class subject.', 'error');
                header('Location: ' . Url::to('/allocation-matrix?class_id=' . $classId));
                exit;
            }
        }
        foreach ($subjectCodes as $subjectId => $rawCode) {
            $code = trim((string) $rawCode);
            if (!in_array((int) $subjectId, $validSubjects, true) || ($code !== '' && preg_match('/^[0-9]{1,20}$/D', $code) !== 1)) {
                Toast::flash('Class subject codes must contain numbers only (up to 20 digits).', 'error');
                header('Location: ' . Url::to('/allocation-matrix?class_id=' . $classId));
                exit;
            }
        }

        $db = Database::connection();
        $db->beginTransaction();

        try {
            $find = $db->prepare('SELECT id, teacher_id FROM teacher_subject WHERE class_id = :class_id AND subject_id = :subject_id AND branch_id=:branch LIMIT 1');
            $insert = $db->prepare(
                'INSERT INTO teacher_subject (teacher_id, class_id, subject_id, is_class_teacher, branch_id) VALUES (:teacher_id, :class_id, :subject_id, 0, :branch)'
            );
            $update = $db->prepare('UPDATE teacher_subject SET teacher_id = :teacher_id WHERE id = :id AND branch_id=:branch');
            $clear = $db->prepare('DELETE FROM teacher_subject WHERE class_id = :class_id AND subject_id = :subject_id AND branch_id=:branch');
            $updateCategory = $db->prepare(
                'UPDATE class_subject SET assignment_category=:category, subject_code=:subject_code, counts_in_result=:counts_in_result, updated_at=NOW()'
                . ' WHERE class_id=:class_id AND subject_id=:subject_id AND branch_id=:branch'
            );
            $checkCode = $db->prepare(
                'SELECT 1 FROM class_subject WHERE branch_id=:branch AND subject_code=:subject_code'
                . ' AND NOT (class_id=:class_id AND subject_id=:subject_id) LIMIT 1'
            );

            foreach ($subjects as $subjectId => $teacherId) {
                $subjectId = (int) $subjectId;
                $teacherId = (int) $teacherId;

                if (isset($assignmentCategories[$subjectId])) {
                    $category = (string) $assignmentCategories[$subjectId];
                    $code = trim((string) ($subjectCodes[$subjectId] ?? ''));
                    if ($code !== '') {
                        $checkCode->execute([
                            'branch' => BranchContext::id(),
                            'subject_code' => $code,
                            'class_id' => $classId,
                            'subject_id' => $subjectId,
                        ]);
                        if ($checkCode->fetchColumn() !== false) {
                            throw new \RuntimeException('Subject code ' . $code . ' is already used in this campus. Choose another number.');
                        }
                    }
                    $updateCategory->execute([
                        'category' => $category,
                        'subject_code' => $code === '' ? null : $code,
                        'counts_in_result' => $category === 'Assessment Subject' ? 0 : 1,
                        'class_id' => $classId,
                        'subject_id' => $subjectId,
                        'branch' => BranchContext::id(),
                    ]);
                }

                $find->execute(['class_id' => $classId, 'subject_id' => $subjectId, 'branch' => BranchContext::id()]);
                $existing = $find->fetch();

                if ($teacherId <= 0) {
                    if ($existing !== false) {
                        $clear->execute(['class_id' => $classId, 'subject_id' => $subjectId, 'branch' => BranchContext::id()]);
                    }
                    continue;
                }

                if ($existing === false) {
                    $insert->execute(['teacher_id' => $teacherId, 'class_id' => $classId, 'subject_id' => $subjectId, 'branch' => BranchContext::id()]);
                } else {
                    $update->execute(['teacher_id' => $teacherId, 'id' => (int) $existing['id'], 'branch' => BranchContext::id()]);
                }
            }

            if (is_array($subjectOrder)) {
                $currentMappings = $db->prepare(
                    'SELECT subject_id FROM class_subject WHERE class_id=:class_id AND branch_id=:branch'
                );
                $currentMappings->execute(['class_id' => $classId, 'branch' => BranchContext::id()]);
                $expectedOrder = array_map('intval', $currentMappings->fetchAll(\PDO::FETCH_COLUMN));
                $orderedIds = [];
                foreach ($subjectOrder as $rawSubjectId) {
                    $subjectId = filter_var($rawSubjectId, FILTER_VALIDATE_INT);
                    if ($subjectId === false || $subjectId <= 0) {
                        throw new \RuntimeException('The subject order is invalid. Refresh the page and try again.');
                    }
                    $orderedIds[] = (int) $subjectId;
                }
                $expectedSorted = $expectedOrder;
                $orderedSorted = $orderedIds;
                sort($expectedSorted);
                sort($orderedSorted);
                if (count($orderedIds) !== count(array_unique($orderedIds)) || $orderedSorted !== $expectedSorted) {
                    throw new \RuntimeException('The subject list changed. Refresh the page before saving its order.');
                }
                $updateOrder = $db->prepare(
                    'UPDATE class_subject SET sort_order=:sort_order, updated_at=NOW()'
                    . ' WHERE class_id=:class_id AND subject_id=:subject_id AND branch_id=:branch'
                );
                foreach ($orderedIds as $index => $subjectId) {
                    $updateOrder->execute([
                        'sort_order' => $index + 1,
                        'class_id' => $classId,
                        'subject_id' => $subjectId,
                        'branch' => BranchContext::id(),
                    ]);
                }
            }

            $db->commit();
        } catch (\Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            \App\Core\ErrorLog::write($error);
            $message = $error instanceof \RuntimeException
                ? $error->getMessage()
                : 'The allocation matrix could not be saved. Please try again.';
            Toast::flash($message, 'error');
            header('Location: ' . Url::to('/allocation-matrix?class_id=' . $classId));
            exit;
        }

        Toast::flash('Subject order, categories, codes, and teacher allocations saved.');
        header('Location: ' . Url::to('/allocation-matrix?class_id=' . $classId));
        exit;
    }

    /**
     * The subjects of a class and the teacher assigned to each.
     *
     * @return array<int, array<string, mixed>>
     */
    private function matrix(int $classId): array
    {
        if ($classId <= 0) {
            return [];
        }

        $statement = Database::connection()->prepare(
            'SELECT s.id AS subject_id, s.name AS subject_name, s.code AS catalog_code, cs.subject_code AS code,'
            . ' cs.assignment_category,'
            . ' ts.id AS assignment_id, ts.teacher_id, CASE WHEN c.class_teacher_id = ts.teacher_id THEN 1 ELSE 0 END AS is_class_teacher, t.name AS teacher_name'
            . ' FROM class_subject cs JOIN subjects s ON s.id = cs.subject_id AND s.branch_id=cs.branch_id'
            . ' JOIN classes c ON c.id = cs.class_id AND c.branch_id=cs.branch_id'
            . ' LEFT JOIN teacher_subject ts ON ts.subject_id = s.id AND ts.class_id = cs.class_id AND ts.branch_id=cs.branch_id'
            . ' LEFT JOIN teachers t ON t.id = ts.teacher_id AND t.branch_id=cs.branch_id'
            . ' WHERE cs.class_id = :class_id AND cs.branch_id=:branch ORDER BY cs.sort_order, s.name'
        );
        $statement->execute(['class_id' => $classId, 'branch' => BranchContext::id()]);
        return $statement->fetchAll();
    }

    /** @return array<int, array{code: string, class_id: int, subject_id: int}> */
    private function usedSubjectCodes(): array
    {
        $statement = Database::connection()->prepare(
            'SELECT subject_code, class_id, subject_id FROM class_subject'
            . ' WHERE branch_id=:branch AND subject_code IS NOT NULL AND subject_code <> \'\''
        );
        $statement->execute(['branch' => BranchContext::id()]);
        $codes = [];
        foreach ($statement->fetchAll() as $row) {
            $codes[] = [
                'code' => (string) $row['subject_code'],
                'class_id' => (int) $row['class_id'],
                'subject_id' => (int) $row['subject_id'],
            ];
        }
        return $codes;
    }

    /** @return array<int, array{name: string, employee_id: string, designation: string, department: string, photo: string, label: string}> */
    private function teachersWithEmployeeIds(): array
    {
        $statement = Database::connection()->prepare(
            'SELECT t.id, t.name, t.employee_id, t.photo, COALESCE(d.name, \'\') AS designation,'
            . ' COALESCE(dep.name, \'\') AS department FROM teachers t'
            . ' LEFT JOIN designations d ON d.id=t.designation_id'
            . ' LEFT JOIN departments dep ON dep.id=t.department_id'
            . ' WHERE t.branch_id=:branch ORDER BY t.name, t.employee_id'
        );
        $statement->execute(['branch' => BranchContext::id()]);
        $options = [];
        foreach ($statement->fetchAll() as $row) {
            $options[(int) $row['id']] = [
                'name' => (string) $row['name'],
                'employee_id' => (string) $row['employee_id'],
                'designation' => (string) $row['designation'],
                'department' => (string) $row['department'],
                'photo' => (string) ($row['photo'] ?? ''),
                'label' => (string) $row['name'] . ' (' . (string) $row['employee_id'] . ')',
            ];
        }
        return $options;
    }

    /** @return array<int, string> subject id => name */
    private function availableSubjects(int $classId): array
    {
        if ($classId <= 0) return [];
        $statement = Database::connection()->prepare(
            'SELECT s.id,s.name FROM subjects s WHERE s.branch_id=:branch AND s.is_active=1'
            . ' AND NOT EXISTS (SELECT 1 FROM class_subject cs WHERE cs.class_id=:class_id AND cs.subject_id=s.id AND cs.branch_id=s.branch_id)'
            . ' ORDER BY s.name'
        );
        $statement->execute(['branch' => BranchContext::id(), 'class_id' => $classId]);
        $options = [];
        foreach ($statement->fetchAll() as $row) $options[(int) $row['id']] = (string) $row['name'];
        return $options;
    }
}
