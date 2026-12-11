<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BranchContext;
use App\Core\Database;

/** The configurable types available to the subject register. */
final class SubjectType
{
    public static function module(): array
    {
        return [
            'table' => 'subject_types',
            'route' => '/subject-types',
            'title' => 'Subject Types',
            'singular' => 'subject type',
            'permission' => 'subjects.manage',
            'managePermission' => 'subjects.manage',
            'secondaryHeaderAction' => ['url' => '/allocation-matrix', 'label' => 'Set class subject categories'],
            'columns' => [
                ['name' => 'sort_order', 'label' => 'Order'],
                ['name' => 'name', 'label' => 'Workbook category'],
                ['name' => 'usage_count', 'label' => 'Class assignments using this category', 'format' => 'muted'],
            ],
            'fields' => [
                ['name' => 'sort_order', 'label' => 'Display order', 'type' => 'number', 'required' => true, 'min' => 1, 'max' => 9999, 'integer' => true],
                ['name' => 'name', 'label' => 'Workbook category', 'type' => 'text', 'required' => true, 'max' => 30],
            ],
            'from' => 'subject_types st',
            'select' => 'st.*, (SELECT COUNT(*) FROM class_subject cs WHERE cs.assignment_category=st.name AND cs.branch_id=st.branch_id) AS usage_count',
            'search' => ['st.name'],
            'order' => 'st.sort_order ASC, st.name ASC',
            'deleteGuard' => static function (int $id): ?string {
                $statement = Database::connection()->prepare('SELECT COUNT(*) FROM class_subject WHERE assignment_category=(SELECT name FROM subject_types WHERE id=:id AND branch_id=:branch) AND branch_id=:branch');
                $statement->execute(['id' => $id, 'branch' => BranchContext::id()]);
                return (int) $statement->fetchColumn() > 0 ? 'This workbook category is in use by class assignments and cannot be deleted.' : null;
            },
            'beforeSave' => static function (array $data, ?array $existing): array {
                $sortOrder = (int) ($data['sort_order'] ?? 0);
                if ($sortOrder < 1 || $sortOrder > 9999) {
                    throw new \RuntimeException('Display order must be between 1 and 9999.');
                }
                if ($existing !== null && (string) ($existing['name'] ?? '') !== (string) ($data['name'] ?? '')) {
                    $statement = Database::connection()->prepare('SELECT COUNT(*) FROM class_subject WHERE assignment_category=:name AND branch_id=:branch');
                    $statement->execute(['name' => (string) $existing['name'], 'branch' => BranchContext::id()]);
                    if ((int) $statement->fetchColumn() > 0) {
                        throw new \RuntimeException('This category is used by class assignments. Reassign those subjects before renaming it.');
                    }
                }
                return $data;
            },
        ];
    }
}
