<?php
declare(strict_types=1);

final class Auth
{
    private const MAX_ATTEMPTS = 5;
    private static ?array $user = null;

    public static function user(): ?array
    {
        if (self::$user === null && isset($_SESSION['user_id'])) {
            // Dibaca ulang tiap request agar perubahan role atau penonaktifan langsung berlaku.
            self::$user = Database::one('SELECT id, username, email, role FROM users WHERE id = ? AND is_active = 1', [$_SESSION['user_id']]);
        }
        return self::$user;
    }

    public static function can(string $level): bool
    {
        $rank = ['user' => 1, 'editor' => 2, 'admin' => 3];
        $user = self::user();
        return $user !== null && $rank[$user['role']] >= $rank[$level];
    }

    /** Mengembalikan pesan kesalahan, atau null bila berhasil masuk. */
    public static function attempt(string $username, string $password): ?string
    {
        $key = hash('sha256', strtolower($username) . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
        Database::run('DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 15 MINUTE');
        if ((int) Database::value('SELECT COUNT(*) FROM login_attempts WHERE key_hash = ?', [$key]) >= self::MAX_ATTEMPTS) {
            return 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.';
        }
        $user = Database::one('SELECT id, password_hash, is_active FROM users WHERE username = ?', [$username]);
        // Verifikasi tetap dijalankan untuk username yang tidak ada supaya waktunya seragam.
        $hash = $user['password_hash'] ?? '$2y$10$7bm4xPshVfbvBcrr66wbcOBoRuf8YF9wjFqiPQ.iL4QzVG/tYzZ6K';
        if (!password_verify($password, $hash) || !$user || !$user['is_active']) {
            Database::run('INSERT INTO login_attempts (key_hash) VALUES (?)', [$key]);
            return 'Username atau password salah.';
        }
        Database::run('DELETE FROM login_attempts WHERE key_hash = ?', [$key]);
        session_regenerate_id(true);
        $_SESSION = ['user_id' => $user['id']];
        return null;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }
}
