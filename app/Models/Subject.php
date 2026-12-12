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
                ['name' => 'numeric_codes', 'label' => 'Numeric codes by class', 'format' => 'class_codes', 'wrap' => true, 'wrapWidth' => 340],
                ['name' => 'assignment_categories', 'label' => 'Class categories', 'format' => 'badge_list', 'wrap' => true, 'wrapWidth' => 220],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true, 'max' => 100],
                ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'max' => 20, 'hint' => 'Short subject code, for example BAN or ENG.'],
            ],
            'searchPlaceholder' => 'Search subject, code, class, or category',
            'search' => [
                's.name',
                's.code',
                "COALESCE((SELECT GROUP_CONCAT(CONCAT(class_search.name, ' ', class_map_search.subject_code) ORDER BY class_search.numeric_level SEPARATOR ' · ')"
                    . ' FROM class_subject class_map_search'
                    . ' JOIN classes class_search ON class_search.id=class_map_search.class_id AND class_search.branch_id=class_map_search.branch_id'
                    . ' WHERE class_map_search.subject_id=s.id AND class_map_search.branch_id=s.branch_id'
                    . ' AND NULLIF(TRIM(class_map_search.subject_code), \'\') IS NOT NULL), \'\')',
                "COALESCE((SELECT GROUP_CONCAT(DISTINCT class_search.name ORDER BY class_search.numeric_level SEPARATOR ' · ')"
                    . ' FROM class_subject class_map_search'
                    . ' JOIN classes class_search ON class_search.id=class_map_search.class_id AND class_search.branch_id=class_map_search.branch_id'
                    . ' WHERE class_map_search.subject_id=s.id AND class_map_search.branch_id=s.branch_id), \'\')',
                "COALESCE((SELECT GROUP_CONCAT(DISTINCT class_map_search.assignment_category SEPARATOR ' · ')"
                    . ' FROM class_subject class_map_search'
                    . ' WHERE class_map_search.subject_id=s.id AND class_map_search.branch_id=s.branch_id), \'\')',
            ],
            'order' => 's.name ASC',
        ];
    }
}
