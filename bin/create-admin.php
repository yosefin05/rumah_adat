<?php
// Membuat atau mengangkat akun admin. Password diketik di terminal, tidak disimpan di kode.
require dirname(__DIR__) . '/app/bootstrap.php';
if (PHP_SAPI !== 'cli') {
    exit('Hanya untuk terminal.');
}
[$username, $email] = [$argv[1] ?? '', $argv[2] ?? ''];
if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/D', $username) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Pemakaian: php bin/create-admin.php <username> <email>\n");
}
echo 'Password (minimal 8 karakter, akan terlihat saat diketik): ';
$password = rtrim((string) fgets(STDIN), "\r\n");
if (strlen($password) < 8 || strlen($password) > 72) {
    exit("Password harus 8–72 karakter.\n");
}
Database::run(
    'INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, "admin")
     ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), role = "admin", is_active = 1',
    [$username, $email, password_hash($password, PASSWORD_DEFAULT)]);
echo "Akun admin siap.\n";
