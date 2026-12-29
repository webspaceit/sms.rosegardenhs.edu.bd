<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Env;

/**
 * Where the Hikvision terminal connection details live.
 *
 * On a server that only polls the terminal (the usual case) the values come
 * from the .env file. When the sync runs on a PC inside the school network,
 * the administrator sets the terminal address, account and campus from the
 * Attendance Terminal dashboard instead, and those values are stored here.
 * Saved values win over .env, so the dashboard is the single place to change
 * them once the terminal has been set up.
 */
final class HikvisionSettings
{
    public const KEYS = [
        'base_url' => 'HIKVISION_ISAPI_BASE_URL',
        'username' => 'HIKVISION_ISAPI_USERNAME',
        'password' => 'HIKVISION_ISAPI_PASSWORD',
        'branch_id' => 'HIKVISION_BRANCH_ID',
        'verify_tls' => 'HIKVISION_ISAPI_VERIFY_TLS',
    ];

    private const TABLE = 'hikvision_settings';

    /** @var array<string, mixed>|null */
    private static ?array $cache = null;

    /**
     * The effective connection settings: saved dashboard values first, then .env.
     *
     * @return array{base_url:string, username:string, password:string, branch_id:int, verify_tls:bool, configured:bool, device_key:string, source:string}
     */
    public static function connection(): array
    {
        $saved = self::saved();

        $baseUrl = rtrim(trim((string) ($saved['base_url'] ?? Env::get('HIKVISION_ISAPI_BASE_URL', ''))), '/');
        $username = trim((string) ($saved['username'] ?? Env::get('HIKVISION_ISAPI_USERNAME', '')));
        $password = (string) ($saved['password'] ?? Env::get('HIKVISION_ISAPI_PASSWORD', ''));
        $branchId = (int) ($saved['branch_id'] ?? Env::get('HIKVISION_BRANCH_ID', 0));
        if ($branchId <= 0) {
            $branchId = (int) \App\Core\BranchContext::id();
        }
        $verifyTls = array_key_exists('verify_tls', $saved)
            ? (bool) $saved['verify_tls']
            : Env::bool('HIKVISION_ISAPI_VERIFY_TLS', true);

        return [
            'base_url' => $baseUrl,
            'username' => $username,
            'password' => $password,
            'branch_id' => $branchId,
            'verify_tls' => $verifyTls,
            'configured' => $baseUrl !== '' && $username !== '' && $password !== '',
            'device_key' => $baseUrl === '' ? '' : hash('sha256', strtolower($baseUrl)),
            'source' => $saved === [] ? 'env' : 'dashboard',
        ];
    }

    /**
     * Values saved from the dashboard, keyed by field name (base_url, username, ...).
     * A missing key means "not set here, fall back to .env".
     *
     * @return array<string, mixed>
     */
    public static function saved(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        try {
            $rows = Database::read()->query('SELECT `key`, value FROM ' . self::TABLE)->fetchAll();
        } catch (\Throwable) {
            // The table is created by scripts/migrate.php. Until it exists the
            // dashboard simply cannot store values and .env is used.
            return self::$cache = [];
        }
        $values = [];
        foreach ($rows as $row) {
            $key = (string) $row['key'];
            if ($key === 'verify_tls') {
                $values[$key] = in_array(strtolower((string) $row['value']), ['1', 'true', 'yes', 'on'], true);
            } else {
                $values[$key] = (string) $row['value'];
            }
        }
        return self::$cache = $values;
    }

    /**
     * Save dashboard connection values. Empty optional fields are stored as
     * empty strings so they override .env (for example clearing the password).
     *
     * @param array{base_url:string, username:string, password:string, branch_id:int, verify_tls:bool} $values
     */
    public static function save(array $values): void
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare(
            'INSERT INTO ' . self::TABLE . ' (`key`, value, updated_at) VALUES (:key, :value, CURRENT_TIMESTAMP) '
            . 'ON DUPLICATE KEY UPDATE value=VALUES(value), updated_at=CURRENT_TIMESTAMP'
        );
        $statement->execute(['key' => 'base_url', 'value' => rtrim(trim($values['base_url']), '/')]);
        $statement->execute(['key' => 'username', 'value' => trim($values['username'])]);
        $statement->execute(['key' => 'password', 'value' => (string) $values['password']]);
        $statement->execute(['key' => 'branch_id', 'value' => (string) max(0, (int) $values['branch_id'])]);
        $statement->execute(['key' => 'verify_tls', 'value' => $values['verify_tls'] ? '1' : '0']);
        self::$cache = null;
    }

    public static function tableExists(): bool
    {
        try {
            Database::read()->query('SELECT 1 FROM ' . self::TABLE . ' LIMIT 1');
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /** Forget the per-request cache after an in-request save. */
    public static function reset(): void
    {
        self::$cache = null;
    }
}
