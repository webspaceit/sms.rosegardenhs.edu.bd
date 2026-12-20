<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Auth;
use App\Core\Database;
use App\Core\BranchContext;

/**
 * Resolves a signed in account to the person it belongs to.
 *
 * An account carries a link type and a link id, so a teacher account points
 * at a teacher record, a student account at a student record, and a parent
 * account at a guardian record. The portals use this to work out whose
 * data to show.
 */
final class Person
{
    /** The student record behind the signed in account. */
    public static function student(?array $user = null): ?array
    {
        $user = $user ?? Auth::user();
        if ($user === null || ($user['link_type'] ?? null) !== 'student' || (int) ($user['link_id'] ?? 0) <= 0) {
            return null;
        }
        return self::linked('students', (int) $user['link_id']);
    }

    /** The teacher record behind the signed in account. */
    public static function teacher(?array $user = null): ?array
    {
        $user = $user ?? Auth::user();
        if ($user === null || ($user['link_type'] ?? null) !== 'teacher' || (int) ($user['link_id'] ?? 0) <= 0) {
            return null;
        }
        return self::linked('teachers', (int) $user['link_id']);
    }

    /** The guardian record behind the signed in account. */
    public static function guardian(?array $user = null): ?array
    {
        $user = $user ?? Auth::user();
        if ($user === null || ($user['link_type'] ?? null) !== 'guardian' || (int) ($user['link_id'] ?? 0) <= 0) {
            return null;
        }
        return self::linked('guardians', (int) $user['link_id']);
    }

    /**
     * The students a guardian account looks after.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function children(int $guardianId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT s.id, s.student_id, s.name, s.roll_no, s.photo,'
            . ' c.name AS class_name, sec.name AS section_name, sg.is_primary'
            . ' FROM student_guardian sg'
            . ' JOIN students s ON s.id = sg.student_id AND s.branch_id=sg.branch_id'
            . ' JOIN classes c ON c.id = s.class_id AND c.branch_id=s.branch_id'
            . ' JOIN sections sec ON sec.id = s.section_id AND sec.branch_id=s.branch_id'
            . ' WHERE sg.guardian_id = :guardian_id AND sg.branch_id=:branch'
            . ' ORDER BY sg.is_primary DESC, s.roll_no ASC'
        );
        $stmt->execute(['guardian_id' => $guardianId, 'branch' => BranchContext::id()]);
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    private static function linked(string $table, int $id): ?array
    {
        $allowed = ['students', 'teachers', 'guardians'];
        if (!in_array($table, $allowed, true)) {
            return null;
        }

        if ($table === 'teachers') {
            $stmt = Database::connection()->prepare(
                'SELECT t.*, d.name AS designation_name, dept.name AS department_name FROM teachers t'
                . ' LEFT JOIN designations d ON d.id = t.designation_id AND d.branch_id = t.branch_id'
                . ' LEFT JOIN departments dept ON dept.id = t.department_id AND dept.branch_id = t.branch_id'
                . ' WHERE t.id = :id AND t.branch_id=:branch LIMIT 1'
            );
        } else {
            $stmt = Database::connection()->prepare('SELECT * FROM ' . $table . ' WHERE id = :id AND branch_id=:branch LIMIT 1');
        }

        $stmt->execute(['id' => $id, 'branch' => BranchContext::id()]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @return array<int, string> id => label */
    public static function studentOptions(): array
    {
        return Catalogue::students();
    }

    /** @return array<int, array{name:string, employee_id:string}> */
    public static function teacherOptions(): array
    {
        $stmt = Database::connection()->prepare('SELECT id, name, employee_id FROM teachers WHERE branch_id=:branch ORDER BY name');
        $stmt->execute(['branch' => BranchContext::id()]);
        $options = [];
        foreach ($stmt->fetchAll() as $row) {
            $options[(int) $row['id']] = [
                'name' => (string) $row['name'],
                'employee_id' => (string) $row['employee_id'],
            ];
        }
        return $options;
    }

    /** @return array<int, string> id => label */
    public static function guardianOptions(): array
    {
        $rows = Database::connection()->query('SELECT id, name, phone FROM guardians WHERE branch_id=' . BranchContext::id() . ' ORDER BY name')->fetchAll();
        $options = [];
        foreach ($rows as $row) {
            $phone = trim((string) ($row['phone'] ?? ''));
            $label = (string) ($row['name'] ?? 'Guardian');
            $options[(int) $row['id']] = $phone === '' ? $label : $label . ' · ' . $phone;
        }
        return $options;
    }
}
