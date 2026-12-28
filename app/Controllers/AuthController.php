<?php
declare(strict_types=1);

final class AuthController
{
    public static function loginForm(array $args = [], array $errors = []): void
    {
        view('auth/login', ['title' => 'Masuk', 'errors' => $errors]);
    }

    public static function login(): void
    {
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $error = Auth::attempt(input('username'), $password);
        if ($error !== null) {
            http_response_code(422);
            self::loginForm([], [$error]);
            return;
        }
        flash('Anda sudah masuk.');
        redirect(Auth::can('editor') ? '/admin' : '/jelajah');
    }

    public static function registerForm(array $args = [], array $errors = []): void
    {
        view('auth/register', ['title' => 'Daftar', 'errors' => $errors]);
    }

    public static function register(): void
    {
        $username = input('username');
        $email = strtolower(input('email'));
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $errors = [];
        if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/D', $username)) {
            $errors[] = 'Username 3–30 karakter: huruf, angka, titik, atau garis bawah.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errors[] = 'Alamat email tidak valid.';
        }
        if (strlen($password) < 8 || strlen($password) > 72) {
            $errors[] = 'Password harus 8–72 karakter.';
        }
        if (!$errors && Database::value('SELECT 1 FROM users WHERE username = ? OR email = ?', [$username, $email])) {
            $errors[] = 'Username atau email sudah dipakai.';
        }
        if ($errors) {
            http_response_code(422);
            self::registerForm([], $errors);
            return;
        }
        // Role tidak pernah dibaca dari formulir.
        Database::run('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)',
            [$username, $email, password_hash($password, PASSWORD_DEFAULT)]);
        flash('Akun dibuat. Silakan masuk.');
        redirect('/masuk');
    }

    public static function logout(): void
    {
        Auth::logout();
        flash('Anda sudah keluar.');
        redirect('/');
    }
}
