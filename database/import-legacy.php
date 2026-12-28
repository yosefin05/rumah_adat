<?php
// Menyalin data dari tabel lama (pulau, rumah, user, tiket). Tabel lama hanya dibaca.
// Aman dijalankan ulang: baris yang sudah disalin dilewati. Pakai --dry-run untuk simulasi.
require __DIR__ . '/lib.php';

$dry = in_array('--dry-run', $argv, true);
$map = require __DIR__ . '/seed/houses.php';
$count = ['rumah' => 0, 'pengguna' => 0, 'tiket' => 0];
$exists = fn (string $table) => (bool) Database::value(
    'SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?', [$table]
);
if (!$exists('rumah')) {
    exit("Tabel lama tidak ditemukan. Untuk instalasi baru, jalankan database/seed.php.\n");
}

Database::pdo()->beginTransaction();
try {
    foreach (Database::all('SELECT * FROM rumah') as $row) {
        $id = (int) $row['id_rumah'];
        if (Database::value('SELECT 1 FROM houses WHERE legacy_id = ?', [$id])) {
            continue;
        }
        $price = (int) preg_replace('/\D/', '', (string) $row['harga']) ?: null;
        $body = trim((string) $row['informasi']);
        if (isset($map[$id]) && !Database::value('SELECT 1 FROM houses WHERE slug = ?', [$map[$id]['slug']])) {
            // Perbaikan salah ketik hanya dipakai bila isi lama belum pernah diubah.
            $same = similar_text($body, $map[$id]['body']) >= 0.95 * strlen($map[$id]['body']);
            insert_house($map[$id], $id, $same ? $map[$id]['body'] : $body, $price);
        } else {
            // Baris yang tidak dikenal masuk sebagai draft untuk diperiksa editor.
            Database::run(
                'INSERT INTO houses (title, slug, excerpt, body, ticket_price, legacy_id) VALUES (?, ?, ?, ?, ?, ?)',
                [mb_substr(trim($row['nama']), 0, 160), slugify($row['nama']) . "-$id", first_sentence($body), $body, $price, $id]
            );
        }
        $count['rumah']++;
    }

    // Password lama pernah tersimpan polos di repo publik, jadi tidak disalin.
    // Semua akun masuk sebagai pengguna biasa dan nonaktif sampai di-reset admin.
    foreach (Database::all('SELECT * FROM user ORDER BY id_user') as $row) {
        $id = (int) $row['id_user'];
        if (Database::value('SELECT 1 FROM users WHERE legacy_id = ?', [$id])) {
            continue;
        }
        $username = mb_substr(preg_replace('/[^A-Za-z0-9_.]/', '', (string) $row['username']) ?: 'user', 0, 40);
        if (Database::value('SELECT 1 FROM users WHERE username = ?', [$username])) {
            $username .= "_$id";
        }
        $email = strtolower(trim((string) $row['email']));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || Database::value('SELECT 1 FROM users WHERE email = ?', [$email])) {
            $email = "akun-$id@invalid.test";
        }
        Database::run(
            'INSERT INTO users (username, email, password_hash, role, is_active, legacy_id) VALUES (?, ?, ?, "user", 0, ?)',
            [$username, $email, password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), $id]
        );
        $count['pengguna']++;
    }

    if ($exists('tiket')) {
        foreach (Database::all('SELECT * FROM tiket') as $row) {
            $house = Database::one('SELECT id, ticket_price FROM houses WHERE legacy_id = ?', [$row['id_rumah']]);
            $user = Database::value('SELECT id FROM users WHERE legacy_id = ?', [$row['id_user']]);
            if (!$house || !$user || Database::value('SELECT 1 FROM orders WHERE legacy_id = ?', [$row['id_tiket']])) {
                continue;
            }
            $qty = max(1, (int) $row['jumlah']);
            $price = (int) $house['ticket_price'];
            Database::run(
                'INSERT INTO orders (code, user_id, house_id, quantity, unit_price, total_price, legacy_id) VALUES (?, ?, ?, ?, ?, ?, ?)',
                ['RA-LAMA-' . $row['id_tiket'], $user, $house['id'], $qty, $price, $qty * $price, $row['id_tiket']]
            );
            $count['tiket']++;
        }
    }
    $dry ? Database::pdo()->rollBack() : Database::pdo()->commit();
} catch (Throwable $e) {
    Database::pdo()->rollBack();
    throw $e;
}
echo ($dry ? '[SIMULASI] ' : '') . "Disalin: {$count['rumah']} rumah adat, {$count['pengguna']} akun, {$count['tiket']} tiket.\n";
