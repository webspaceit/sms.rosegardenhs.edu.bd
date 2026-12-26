<?php
declare(strict_types=1);

namespace App\Models;

/**
 * The guardian and parent register.
 */
final class Guardian
{
    public static function module(): array
    {
        return [
            'table' => 'guardians',
            'route' => '/guardians',
            'title' => 'Guardians',
            'singular' => 'guardian',
            'perPageOptions' => [10, 25, 50, 100],
            'perPagePosition' => 'bottom',
            'permission' => 'guardians.manage',
            'managePermission' => 'guardians.manage',
            'select' => "guardians.*, (SELECT GROUP_CONCAT(CONCAT(s.id, CHAR(9), s.name) ORDER BY s.name SEPARATOR '\\n') FROM student_guardian sg JOIN students s ON s.id = sg.student_id AND s.branch_id = sg.branch_id WHERE sg.guardian_id = guardians.id AND sg.branch_id = guardians.branch_id) AS linked_students",
            'editRelatedFields' => [
                ['name' => 'linked_students', 'label' => 'Linked students', 'format' => 'student_links'],
            ],
            'recordForEdit' => static function (array $record): array {
                $statement = \App\Core\Database::read()->prepare(
                    "SELECT GROUP_CONCAT(CONCAT(s.id, CHAR(9), s.name) ORDER BY s.name SEPARATOR '\\n') FROM student_guardian sg JOIN students s ON s.id = sg.student_id AND s.branch_id = sg.branch_id WHERE sg.guardian_id = :guardian_id AND sg.branch_id = :branch_id"
                );
                $statement->execute(['guardian_id' => (int) $record['id'], 'branch_id' => (int) $record['branch_id']]);
                $record['linked_students'] = $statement->fetchColumn() ?: '';
                return $record;
            },
            'columns' => [
                ['name' => 'name', 'label' => 'Name'],
                ['name' => 'linked_students', 'label' => 'Linked students', 'format' => 'student_links'],
                ['name' => 'relation', 'label' => 'Relation', 'format' => 'badge'],
                ['name' => 'phone', 'label' => 'Phone'],
                ['name' => 'occupation', 'label' => 'Occupation', 'format' => 'muted'],
                ['name' => 'district', 'label' => 'District', 'format' => 'muted'],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Full name', 'type' => 'text', 'required' => true, 'max' => 150],
                ['name' => 'relation', 'label' => 'Relation', 'type' => 'select', 'required' => true, 'default' => 'Father', 'options' => [
                    'Father' => 'Father',
                    'Mother' => 'Mother',
                    'Guardian' => 'Guardian',
                    'Grandparent' => 'Grandparent',
                    'Sibling' => 'Sibling',
                    'Other' => 'Other',
                ]],
                ['name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'required' => true, 'max' => 14],
                ['name' => 'email', 'label' => 'Email', 'type' => 'text', 'max' => 190],
                ['name' => 'occupation', 'label' => 'Occupation', 'type' => 'text', 'max' => 100],
                ['name' => 'nid', 'label' => 'National ID', 'type' => 'text', 'max' => 50],
                ['name' => 'district', 'label' => 'District', 'type' => 'text', 'max' => 100],
                ['name' => 'address', 'label' => 'Address', 'type' => 'textarea', 'rows' => 2],
            ],
            'search' => ['name', 'phone', 'occupation'],
            'order' => 'name ASC',
        ];
    }
}
