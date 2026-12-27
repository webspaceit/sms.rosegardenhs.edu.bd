<?php
declare(strict_types=1);

namespace App\Core;

/** Reads a campus-specific configurable prefix used for generated record IDs. */
final class IdentifierPrefix
{
    public static function get(string $settingKey, string $default): string
    {
        $statement = Database::read()->prepare(
            'SELECT value FROM school_settings WHERE `key`=:key AND branch_id=:branch ORDER BY id DESC LIMIT 1'
        );
        $statement->execute(['key' => $settingKey, 'branch' => BranchContext::id()]);
        $configured = strtoupper(trim((string) ($statement->fetchColumn() ?: $default)));
        $configured = str_replace('-', '', $configured);
        if ($configured === '' || strlen($configured) > 20 || preg_match('/^[A-Z0-9]+(?:-[A-Z0-9]+)*$/', $configured) !== 1) {
            return $default;
        }
        return $configured;
    }
}
