<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\BranchContext;

/**
 * Small lookup lists shared by the module forms.
 *
 * Every method returns an id => label map, which is exactly the shape the
 * generic form expects for a select field.
 */
final class Catalogue
{
    private const TEACHER_DESIGNATIONS = [
        'Principal',
        'Headmaster / Headmistress',
        'Vice-Principal',
        'Assistant Headmaster',
        'Academic Coordinator',
        'Administrative Officer',
        'Academic / Teaching Staff',
        'Senior Teacher',
        'Assistant Teacher',
        'Junior Teacher',
        'Arabic Teacher',
        'Part-time / Guest Teacher',
        'Physical Education Teacher',
        'Co-curricular Instructor',
    ];

    /** @return array<int, string> id => label */
    public static function classes(): array
    {
        return self::options('SELECT id, name FROM classes ORDER BY numeric_level', 'name');
    }

    /** @return array<int, string> id => label */
    public static function subjects(): array
    {
        return self::options('SELECT id, name FROM subjects WHERE is_active=1 ORDER BY name', 'name');
    }

    /** @return array<int, string> id => label */
    public static function subjectTypes(): array
    {
        return self::options('SELECT id, name FROM subject_types ORDER BY sort_order, name', 'name');
    }

    /** @return array<int, string> id => label */
    public static function teachers(): array
    {
        return self::options('SELECT id, name FROM teachers ORDER BY name', 'name');
    }

    /** @return array<int, string> id => label */
    public static function staff(): array
    {
        return self::options('SELECT id, CONCAT(name, " (", employee_id, ")") AS label FROM staff ORDER BY name', 'label');
    }

    /** @return array<string, string> designation => designation */
    public static function staffDesignations(): array
    {
        $rows = self::options('SELECT id, name FROM staff_designations WHERE is_active=1 ORDER BY name', 'name');
        $options = [];
        foreach ($rows as $name) $options[$name] = $name;
        return $options;
    }

    /** @return array<int, string> id => label */
    public static function shifts(): array
    {
        return self::options('SELECT id, name FROM shifts ORDER BY name', 'name');
    }

    /** @return array<int, string> id => label */
    public static function designations(): array
    {
        $branchId = BranchContext::id();
        $insert = Database::connection()->prepare(
            'INSERT INTO designations (name, branch_id, is_active, created_at) VALUES (:name, :branch, 1, NOW()) '
            . 'ON DUPLICATE KEY UPDATE is_active = 1'
        );
        foreach (self::TEACHER_DESIGNATIONS as $name) {
            $insert->execute(['name' => $name, 'branch' => $branchId]);
        }

        $placeholders = implode(',', array_fill(0, count(self::TEACHER_DESIGNATIONS), '?'));
        $statement = Database::connection()->prepare(
            'SELECT id, name FROM designations WHERE branch_id = ? AND is_active = 1 AND name IN (' . $placeholders . ')'
        );
        $statement->execute([$branchId, ...self::TEACHER_DESIGNATIONS]);
        $idsByName = [];
        foreach ($statement->fetchAll() as $row) {
            $idsByName[(string) $row['name']] = (int) $row['id'];
        }

        $options = [];
        foreach (self::TEACHER_DESIGNATIONS as $name) {
            if (isset($idsByName[$name])) {
                $options[$idsByName[$name]] = $name;
            }
        }
        $custom = Database::connection()->prepare(
            'SELECT id, name FROM designations WHERE branch_id = ? AND is_active = 1 AND name NOT IN (' . $placeholders . ') ORDER BY name'
        );
        $custom->execute([$branchId, ...self::TEACHER_DESIGNATIONS]);
        foreach ($custom->fetchAll() as $row) {
            $options[(int) $row['id']] = (string) $row['name'];
        }
        return $options;
    }

    public static function designationById(int $id): ?string
    {
        $statement = Database::connection()->prepare(
            'SELECT name FROM designations WHERE id = :id AND branch_id = :branch LIMIT 1'
        );
        $statement->execute(['id' => $id, 'branch' => BranchContext::id()]);
        $name = $statement->fetchColumn();
        return is_string($name) ? $name : null;
    }

    /** @return array<int, string> id => label */
    public static function houses(): array
    {
        return self::options('SELECT id, name FROM student_houses ORDER BY name', 'name');
    }

    /** @return array<int, string> id => label */
    public static function departments(): array
    {
        return self::options('SELECT id, name FROM departments ORDER BY name', 'name');
    }

    /** @return array<int, string> id => label */
    public static function students(): array
    {
        return self::options('SELECT id, CONCAT(name, " (", student_id, ")") AS label FROM students ORDER BY name', 'label');
    }

    /** @return array<int, string> id => label */
    public static function sections(): array
    {
        return self::options('SELECT s.id, CONCAT(c.name, " · ", s.name) AS label FROM sections s JOIN classes c ON c.id = s.class_id AND c.branch_id=s.branch_id ORDER BY c.numeric_level, s.name', 'label');
    }

    /** @return array<int, string> id => section name */
    public static function sectionNames(): array
    {
        return self::options('SELECT id, name FROM sections ORDER BY name', 'name');
    }

    /** @return array<int, int> section id => class id */
    public static function sectionClassIds(): array
    {
        $statement = Database::connection()->prepare('SELECT id, class_id FROM sections WHERE branch_id=:branch');
        $statement->execute(['branch' => BranchContext::id()]);
        $map = [];
        foreach ($statement->fetchAll() as $row) {
            $map[(int) $row['id']] = (int) $row['class_id'];
        }
        return $map;
    }

    /** @return array<int, string> id => label */
    public static function feeHeads(): array
    {
        return self::options('SELECT id, name FROM fee_heads ORDER BY sort_order, name', 'name');
    }

    /** @return array<int, string> id => label */
    public static function exams(): array
    {
        return self::options('SELECT id, name FROM exams ORDER BY start_date DESC, name', 'name');
    }

    /** @return array<int, string> id => label */
    public static function transportRoutes(): array
    {
        return self::options('SELECT id, name FROM transport_routes ORDER BY name', 'name');
    }

    /** @return array<int, string> id => label */
    public static function transportStops(): array
    {
        return self::options('SELECT id, name FROM transport_stops ORDER BY sort_order, name', 'name');
    }

    /** @return array<int, string> id => label */
    public static function hostelRooms(): array
    {
        return self::options('SELECT id, room_no FROM hostel_rooms ORDER BY room_no', 'room_no');
    }

    /** @return array<int, string> id => label */
    public static function inventoryCategories(): array
    {
        return self::options('SELECT id, name FROM inventory_categories ORDER BY name', 'name');
    }

    /** @return array<int, string> id => label */
    public static function books(): array
    {
        return self::options('SELECT id, title FROM books ORDER BY title', 'title');
    }

    /** @return array<int, string> id => label */
    public static function academicYears(): array
    {
        return self::options('SELECT id, name FROM academic_years ORDER BY start_date DESC', 'name');
    }

    /** @return array<int, string> id => label */
    public static function users(): array
    {
        return self::options('SELECT id, name FROM users WHERE role <> "student" ORDER BY name', 'name');
    }

    /**
     * Run a query and turn it into an id => label map.
     *
     * @return array<int, string>
     */
    private static function options(string $sql, string $labelColumn): array
    {
        $branchId = BranchContext::id();
        preg_match('/\bFROM\s+([A-Za-z_][A-Za-z0-9_]*)(?:\s+(?:AS\s+)?([A-Za-z_][A-Za-z0-9_]*))?/i', $sql, $matches);
        $table = (string) ($matches[1] ?? '');
        $alias = (string) ($matches[2] ?? $table);
        if (in_array(strtoupper($alias), ['WHERE','JOIN','LEFT','RIGHT','INNER','OUTER','ORDER','GROUP'], true)) $alias = $table;
        $where = stripos($sql, ' WHERE ') !== false ? ' AND ' : ' WHERE ';
        if ($table !== '') {
            $orderAt = stripos($sql, ' ORDER BY ');
            $clause = $where . $alias . '.branch_id=' . $branchId . ' ';
            $sql = $orderAt === false ? $sql . $clause : substr($sql, 0, $orderAt) . $clause . substr($sql, $orderAt);
        }
        $rows = Database::connection()->query($sql)->fetchAll();
        $options = [];
        foreach ($rows as $row) {
            $options[(int) $row['id']] = (string) $row[$labelColumn];
        }
        return $options;
    }
}
