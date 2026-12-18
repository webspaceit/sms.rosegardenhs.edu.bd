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
        Guard::requirePermission('id-cards.view');

        $classId = (int) $request->input('class_id', 0);
        $sectionId = (int) $request->input('section_id', 0);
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
        $sql .= ' ORDER BY s.roll_no ASC';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($bindings);
        $schoolSettings = [];
        foreach (Database::read()->query("SELECT `key`, value FROM school_settings WHERE branch_id=" . BranchContext::id())->fetchAll() as $setting) {
            $schoolSettings[(string) $setting['key']] = (string) ($setting['value'] ?? '');
        }
        $savedTemplate = (int) ($schoolSettings[IdCardDesign::key($branchId, $yearId)] ?? 1);
        if (!IdCardDesign::valid($savedTemplate)) $savedTemplate = 1;
        $template = (int) $request->input('template', $savedTemplate);
        if (!IdCardDesign::valid($template)) $template = $savedTemplate;
        $campusName = '';
        foreach (BranchContext::activeBranches() as $branch) {
            if ((int) $branch['id'] === BranchContext::id()) {
                $campusName = (string) $branch['name'];
                break;
            }
        }

        View::render('results/id-cards', [
            'title' => 'ID cards',
            'user' => Auth::user(),
            'classes' => Catalogue::classes(),
            'sections' => Catalogue::sections(),
            'classId' => $classId,
            'sectionId' => $sectionId,
            'students' => $statement->fetchAll(),
            'schoolSettings' => $schoolSettings,
            'campusName' => $campusName,
            'years' => $years,
            'yearId' => $yearId,
            'templates' => IdCardDesign::templates(),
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
        ]);
        header('Location: ' . Url::to('/id-cards?' . $query));
        exit;
    }
}
