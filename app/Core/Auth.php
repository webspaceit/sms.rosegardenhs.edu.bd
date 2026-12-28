<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\User;

final class Auth
{
    public static function user(): ?array { return $_SESSION['user'] ?? null; }
    public static function check(): bool { return self::user() !== null; }
    public static function attempt(string $email, string $password): bool
    {
        $user = User::findByEmail($email);
        if (!$user || !(bool) $user['is_active'] || !password_verify($password, $user['password'])) {
            return false;
        }
        session_regenerate_id(true);
        unset($user['password']);
        $_SESSION['user'] = $user;
        return true;
    }
    public static function logout(): void { unset($_SESSION['user'], $_SESSION['_intended_url']); session_regenerate_id(true); }

    /** Return a safe same-app path that may be used after signing in. */
    public static function safeReturnTo(mixed $candidate): ?string
    {
        if (!is_string($candidate)) return null;
        $candidate = trim($candidate);
        if ($candidate === '' || strlen($candidate) > 2048 || $candidate[0] !== '/' || str_starts_with($candidate, '//') || str_contains($candidate, '\\') || preg_match('/[\x00-\x1F\x7F]/', $candidate)) return null;
        $parts = parse_url($candidate);
        if (!is_array($parts) || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])) return null;
        $path = (string) ($parts['path'] ?? '/');
        if ($path === '/login' || str_starts_with($path, '/login/') || $path === '/logout') return null;
        foreach (explode('/', rawurldecode($path)) as $segment) {
            if ($segment === '.' || $segment === '..') return null;
        }
        return $candidate;
    }

    /**
     * Where a person lands after signing in.
     *
     * A teacher, a student or a parent goes to their own portal; everyone
     * else goes to the administration dashboard.
     */
    public static function homeRoute(): string
    {
        $role = self::user()['role'] ?? '';

        return match ($role) {
            'teacher', 'student', 'parent' => '/portal',
            default => '/dashboard',
        };
    }
}
