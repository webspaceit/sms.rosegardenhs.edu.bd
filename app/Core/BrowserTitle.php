<?php
declare(strict_types=1);

namespace App\Core;

final class BrowserTitle
{
    public static function siteName(): string
    {
        try {
            $query = Database::read()->prepare('SELECT value FROM school_settings WHERE `key` = :key AND branch_id = :branch ORDER BY id DESC LIMIT 1');
            $query->execute(['key' => 'browser_site_title', 'branch' => BranchContext::id()]);
            $name = trim((string) ($query->fetchColumn() ?: ''));
            return $name !== '' ? $name : 'WSIT School';
        } catch (\Throwable) {
            return 'WSIT School';
        }
    }
}
