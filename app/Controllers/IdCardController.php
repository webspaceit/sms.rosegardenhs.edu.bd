<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\AcademicYearContext;
use App\Core\BranchContext;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Guard;
use App\Core\IdCardDesign;
use App\Core\Request;
use App\Core\Toast;
use App\Core\Url;
use App\Core\View;
use App\Models\Catalogue;

/**
 * Printable identity cards for the students of a class.
 */
final class IdCardController
{
    public function index(Request $request): void
    {
        $this->renderCards($request, 'student');
    }

    public function teachers(Request $request): void
    {
        Guard::requirePermission('teachers.view');
        $this->renderCards($request, 'teacher');
    }

    public function staff(Request $request): void
    {
        Guard::requirePermission('staff.view');
        $this->renderCards($request, 'staff');
    }

    private function renderCards(Request $request, string $cardType): void
    {
        Guard::requirePermission('id-cards.view');

        $classId = (int) $request->input('class_id', 0);
        $sectionId = (int) $request->input('section_id', 0);
        $shift = (string) $request->input('shift', '');
        if (!in_array($shift, ['', 'Morning', 'Day'], true)) $shift = '';
        $branchId = BranchContext::id();
        $years = AcademicYearContext::years();
        $yearId = (int) $request->input('academic_year_id', AcademicYearContext::selected()['id'] ?? 0);
        if (!in_array($yearId, array_map('intval', array_column($years, 'id')), true)) {
            $yearId = (int) ($years[0]['id'] ?? 0);
        }

        $sql = 'SELECT s.id, s.name, s.student_id, s.roll_no, s.photo, s.shift, s.blood_group, s.mobile_number, ay.name AS academic_year,'
            . ' c.name AS class_name, sec.name AS section_name, g.phone AS guardian_phone'
            . ' FROM students s JOIN classes c ON c.id = s.class_id AND c.branch_id=s.branch_id JOIN sections sec ON sec.id = s.section_id AND sec.branch_id=s.branch_id'
            . ' LEFT JOIN academic_years ay ON ay.id=s.academic_year_id AND ay.branch_id=s.branch_id'
            . ' LEFT JOIN student_guardian sg ON sg.student_id = s.id AND sg.branch_id=s.branch_id AND sg.is_primary = 1'
            . ' LEFT JOIN guardians g ON g.id = sg.guardian_id AND g.branch_id=sg.branch_id'
            . ' WHERE s.class_id = :class_id AND s.branch_id=:branch';

        $bindings = ['class_id' => $classId, 'branch' => BranchContext::id()];
        if ($yearId > 0) {
            $sql .= ' AND s.academic_year_id = :year_id';
            $bindings['year_id'] = $yearId;
        }
        if ($sectionId > 0) {
            $sql .= ' AND s.section_id = :section_id';
            $bindings['section_id'] = $sectionId;
        }
        if ($shift !== '') {
            $sql .= ' AND s.shift = :shift';
            $bindings['shift'] = $shift;
        }
        $sql .= ' ORDER BY s.roll_no ASC';

        $peopleOptions = [];
        $personId = max(0, (int) $request->input('person_id', 0));
        if ($cardType === 'student') {
            $statement = Database::connection()->prepare($sql);
            $statement->execute($bindings);
            $cards = $statement->fetchAll();
        } else {
            $table = $cardType === 'teacher' ? 'teachers' : 'staff';
            $designation = $cardType === 'teacher' ? 'd.name' : 'p.designation';
            $join = $cardType === 'teacher' ? ' LEFT JOIN designations d ON d.id=p.designation_id AND d.branch_id=p.branch_id' : '';
            $statement = Database::connection()->prepare(
                'SELECT p.id,p.name,p.employee_id AS student_id,p.photo,p.phone AS mobile_number,p.blood_group,p.qualification,'
                . ' p.joining_date,' . $designation . ' AS designation,p.shift_id,sh.name AS shift,dept.name AS department'
                . ' FROM ' . $table . ' p' . $join
                . ' LEFT JOIN shifts sh ON sh.id=p.shift_id AND sh.branch_id=p.branch_id'
                . ' LEFT JOIN departments dept ON dept.id=p.department_id AND dept.branch_id=p.branch_id'
                . ' WHERE p.branch_id=:branch ORDER BY p.name,p.employee_id'
            );
            $statement->execute(['branch' => $branchId]);
            $people = $statement->fetchAll();
            $yearName = '';
            foreach ($years as $year) if ((int) $year['id'] === $yearId) $yearName = (string) $year['name'];
            foreach ($people as &$person) {
                $peopleOptions[(int) $person['id']] = $person['name'] . ' · ' . $person['student_id'];
                $person['academic_year'] = $yearName;
            }
            unset($person);
            $cards = $personId > 0 ? array_values(array_filter($people, static fn (array $person): bool => (int) $person['id'] === $personId)) : $people;
        }
        $schoolSettings = [];
        foreach (Database::read()->query("SELECT `key`, value FROM school_settings WHERE branch_id=" . BranchContext::id())->fetchAll() as $setting) {
            $schoolSettings[(string) $setting['key']] = (string) ($setting['value'] ?? '');
        }
        $savedTemplate = (int) ($schoolSettings[IdCardDesign::typeTemplateKey($cardType)] ?? $schoolSettings['id_card_design_template'] ?? $schoolSettings[IdCardDesign::key($branchId, $yearId)] ?? 1);
        if (!IdCardDesign::valid($savedTemplate)) $savedTemplate = 1;
        $hasCustomTemplate = trim((string) ($schoolSettings['id_card_custom_background'] ?? '')) !== '';
        if ($savedTemplate === 21 && !$hasCustomTemplate) $savedTemplate = 1;
        $template = $savedTemplate;
        $templates = IdCardDesign::templates();
        if (!$hasCustomTemplate) unset($templates[21]);
        $campusName = '';
        foreach (BranchContext::activeBranches() as $branch) {
            if ((int) $branch['id'] === BranchContext::id()) {
                $campusName = (string) $branch['name'];
                break;
            }
        }

        View::render('results/id-cards', [
            'title' => match ($cardType) { 'teacher' => 'Teacher ID cards', 'staff' => 'Staff ID cards', default => 'Student ID cards' },
            'user' => Auth::user(),
            'classes' => Catalogue::classes(),
            'sections' => Catalogue::sections(),
            'classId' => $classId,
            'sectionId' => $sectionId,
            'shift' => $shift,
            'students' => $cards,
            'cardType' => $cardType,
            'peopleOptions' => $peopleOptions,
            'personId' => $personId,
            'schoolSettings' => $schoolSettings,
            'campusName' => $campusName,
            'years' => $years,
            'yearId' => $yearId,
            'templates' => $templates,
            'hasCustomTemplate' => $hasCustomTemplate,
            'customLayout' => IdCardDesign::customLayout($schoolSettings[IdCardDesign::customKey($branchId)] ?? null),
            'template' => $template,
            'savedTemplate' => $savedTemplate,
            'canSaveTemplate' => Guard::isStaff(),
        ]);
    }

    public function saveTemplate(Request $request): void
    {
        Guard::requirePermission('id-cards.view');
        Guard::requireAdmin();
        $yearId = (int) $request->input('academic_year_id', 0);
        $template = (int) $request->input('template', 0);
        $yearIds = array_map('intval', array_column(AcademicYearContext::years(), 'id'));
        if (!Csrf::verify($request) || !in_array($yearId, $yearIds, true) || !IdCardDesign::valid($template)) {
            Toast::flash('Choose a valid academic year and template, then try again.', 'error');
            header('Location: ' . Url::to('/id-cards'));
            exit;
        }
        $branchId = BranchContext::id();
        if ($template === 21 && !$this->customBackground($branchId)) {
            Toast::flash('Upload a custom ID card template first.', 'error');
            header('Location: ' . Url::to('/settings/display'));
            exit;
        }
        $key = IdCardDesign::key($branchId, $yearId);
        $statement = Database::connection()->prepare(
            'INSERT INTO school_settings (`key`, value, branch_id) VALUES (:key, :value, :branch)'
            . ' ON DUPLICATE KEY UPDATE value=VALUES(value), updated_at=CURRENT_TIMESTAMP'
        );
        $statement->execute(['key' => $key, 'value' => (string) $template, 'branch' => $branchId]);
        Toast::flash('ID card template saved for the selected academic year.');
        $query = http_build_query([
            'academic_year_id' => $yearId,
            'class_id' => max(0, (int) $request->input('class_id', 0)),
            'section_id' => max(0, (int) $request->input('section_id', 0)),
            'shift' => in_array($request->input('shift', ''), ['Morning', 'Day'], true) ? $request->input('shift') : '',
        ]);
        header('Location: ' . Url::to('/id-cards?' . $query));
        exit;
    }

    private function customBackground(int $branchId): string
    {
        $statement = Database::connection()->prepare('SELECT value FROM school_settings WHERE branch_id=:branch AND `key`=:key LIMIT 1');
        $statement->execute(['branch' => $branchId, 'key' => 'id_card_custom_background']);
        return trim((string) ($statement->fetchColumn() ?: ''));
    }

    public function customLayout(Request $request): void
    {
        Guard::requireAdmin();
        $branchId = BranchContext::id();
        $background = $this->customBackground($branchId);
        if ($background === '') {
            Toast::flash('Upload a custom ID card template first.', 'error');
            header('Location: ' . Url::to('/settings/display'));
            exit;
        }
        $statement = Database::connection()->prepare('SELECT value FROM school_settings WHERE branch_id=:branch AND `key`=:key LIMIT 1');
        $statement->execute(['branch' => $branchId, 'key' => IdCardDesign::customKey($branchId)]);
        View::render('results/id-card-editor', [
            'title' => 'Custom ID card layout',
            'user' => Auth::user(),
            'background' => $background,
            'fields' => IdCardDesign::customFields(),
            'positions' => IdCardDesign::customLayout((string) ($statement->fetchColumn() ?: '')),
        ]);
    }

    public function saveCustomLayout(Request $request): void
    {
        Guard::requireAdmin();
        $branchId = BranchContext::id();
        if (!Csrf::verify($request) || !$this->customBackground($branchId)) {
            Toast::flash('Upload a template and refresh the editor before saving.', 'error');
            header('Location: ' . Url::to('/id-cards/custom-layout'));
            exit;
        }
        $input = $request->input('positions', []);
        $positions = [];
        foreach (IdCardDesign::customFields() as $key => $field) {
            $row = is_array($input[$key] ?? null) ? $input[$key] : [];
            foreach (['x', 'y', 'w', 'h', 'font'] as $property) {
                if (isset($row[$property]) && is_numeric($row[$property])) $positions[$key][$property] = (float) $row[$property];
            }
            $positions[$key]['visible'] = isset($row['visible']) && $row['visible'] === '1';
        }
        $layout = IdCardDesign::customLayout(json_encode($positions, JSON_THROW_ON_ERROR));
        $statement = Database::connection()->prepare(
            'INSERT INTO school_settings (`key`, value, branch_id) VALUES (:key, :value, :branch)'
            . ' ON DUPLICATE KEY UPDATE value=VALUES(value), updated_at=CURRENT_TIMESTAMP'
        );
        $statement->execute(['key' => IdCardDesign::customKey($branchId), 'value' => json_encode($layout, JSON_THROW_ON_ERROR), 'branch' => $branchId]);
        Toast::flash('Custom ID card positions saved.');
        header('Location: ' . Url::to('/id-cards/custom-layout'));
        exit;
    }
}
