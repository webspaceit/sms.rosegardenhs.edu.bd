<?php
declare(strict_types=1);

namespace App\Models;

/**
 * The subject register, following the NCTB curriculum.
 */
final class Subject
{
    public static function module(): array
    {
        return [
            'table' => 'subjects',
            'route' => '/subjects',
            'title' => 'Subjects',
            'singular' => 'subject',
            'permission' => 'subjects.manage',
            'managePermission' => 'subjects.manage',
            'secondaryHeaderAction' => ['url' => '/allocation-matrix', 'label' => 'Set class subject categories'],
            'perPageOptions' => [10, 25, 50, 100],
            'perPagePosition' => 'bottom',
            'filters' => [
                [
                    'name' => 'class_id',
                    'label' => 'Class',
                    'allLabel' => 'All classes',
                    'condition' => 'EXISTS (SELECT 1 FROM class_subject class_filter WHERE class_filter.subject_id=s.id AND class_filter.branch_id=s.branch_id AND class_filter.class_id=:__filter_class_id)',
                    'options' => static fn (): array => Catalogue::classes(),
                ],
                [
                    'name' => 'assignment_category',
                    'label' => 'Class category',
                    'allLabel' => 'All categories',
                    'condition' => 'EXISTS (SELECT 1 FROM class_subject category_filter WHERE category_filter.subject_id=s.id AND category_filter.branch_id=s.branch_id AND category_filter.assignment_category=:__filter_assignment_category)',
                    'options' => static function (): array {
                        $labels = array_values(Catalogue::subjectTypes());
                        return array_combine($labels, $labels) ?: [];
                    },
                ],
            ],
            'from' => 'subjects s',
            'baseWhere' => 's.is_active=1',
            'select' => 's.*, (SELECT GROUP_CONCAT(CONCAT(c.name, \' : \', cs.subject_code) ORDER BY c.numeric_level SEPARATOR \' · \')'
                . ' FROM class_subject cs JOIN classes c ON c.id=cs.class_id AND c.branch_id=cs.branch_id'
                . ' WHERE cs.subject_id=s.id AND cs.branch_id=s.branch_id AND NULLIF(TRIM(cs.subject_code), \'\') IS NOT NULL) AS numeric_codes,'
                . ' (SELECT GROUP_CONCAT(DISTINCT cs.assignment_category ORDER BY cs.assignment_category SEPARATOR \' · \')'
                . ' FROM class_subject cs WHERE cs.subject_id=s.id AND cs.branch_id=s.branch_id) AS assignment_categories',
            'columns' => [
                ['name' => 'name', 'label' => 'Name'],
                ['name' => 'numeric_codes', 'label' => 'Numeric codes by class', 'wrap' => true, 'wrapWidth' => 280],
                ['name' => 'assignment_categories', 'label' => 'Class categories', 'wrap' => true, 'wrapWidth' => 220],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true, 'max' => 100],
                ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'max' => 20, 'hint' => 'Short subject code, for example BAN or ENG.'],
            ],
            'search' => ['s.name', 's.code'],
            'order' => 's.name ASC',
        ];
    }
}
