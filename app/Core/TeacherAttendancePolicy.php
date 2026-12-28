<?php
declare(strict_types=1);

namespace App\Core;

final class TeacherAttendancePolicy
{
    public const DEFAULTS = [
        'teacher_attendance_auto' => '1',
        'teacher_attendance_start' => '09:00',
        'teacher_attendance_end' => '16:00',
        'teacher_attendance_grace' => '10',
        'teacher_attendance_half_minutes' => '240',
    ];

    public static function valid(array $rules): bool
    {
        $start = self::seconds((string) ($rules['teacher_attendance_start'] ?? ''));
        $end = self::seconds((string) ($rules['teacher_attendance_end'] ?? ''));
        $grace = filter_var($rules['teacher_attendance_grace'] ?? null, FILTER_VALIDATE_INT);
        $half = filter_var($rules['teacher_attendance_half_minutes'] ?? null, FILTER_VALIDATE_INT);
        return $start !== null && $end !== null && $end > $start
            && $grace !== false && $grace >= 0 && $grace <= 180 && $start + $grace * 60 < $end
            && $half !== false && $half >= 1 && $half * 60 <= $end - $start;
    }

    public static function load(int $branch, string $person = 'teacher'): array
    {
        $rules = self::DEFAULTS;
        $query = Database::connection()->prepare('SELECT `key`, value FROM school_settings WHERE branch_id=:branch');
        $query->execute(['branch' => $branch]);
        foreach ($query->fetchAll() as $row) {
            $key = $person === 'staff' ? preg_replace('/^staff_attendance_/', 'teacher_attendance_', (string) $row['key']) : (string) $row['key'];
            if ($person === 'staff' && !str_starts_with((string) $row['key'], 'staff_attendance_')) continue;
            if (array_key_exists($key, $rules)) $rules[$key] = (string) $row['value'];
        }
        return self::valid($rules) ? $rules : self::DEFAULTS;
    }

    public static function status(array $rules, ?string $checkIn, ?string $checkOut, bool $approvedLeave, string $fallback): string
    {
        if (($rules['teacher_attendance_auto'] ?? '1') !== '1') return $fallback;
        $in = self::seconds($checkIn ?? '');
        $out = self::seconds($checkOut ?? '');
        if ($in === null) return $approvedLeave ? 'leave' : $fallback;
        if ($out !== null && $out >= $in && $out - $in < (int) $rules['teacher_attendance_half_minutes'] * 60) {
            return 'half_day';
        }
        $start = self::seconds((string) $rules['teacher_attendance_start']) ?? 32400;
        return $in > $start + (int) $rules['teacher_attendance_grace'] * 60 ? 'late' : 'present';
    }

    private static function seconds(string $time): ?int
    {
        if (!preg_match('/^([01]?[0-9]|2[0-3]):([0-5][0-9])(?::([0-5][0-9]))?$/', trim($time), $parts)) return null;
        return (int) $parts[1] * 3600 + (int) $parts[2] * 60 + (int) ($parts[3] ?? 0);
    }
}
