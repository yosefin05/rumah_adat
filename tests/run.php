<?php
// Tes integrasi. HANYA memakai database bernama *_test, yang dihapus dan dibuat ulang.
// Jalankan: DB_NAME=rumah_adat_test php tests/run.php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

$db = env('DB_NAME');
if (!str_ends_with($db, '_test')) {
    exit("Tolak: set DB_NAME ke database yang namanya berakhiran _test.\n");
}
$server = new PDO(sprintf('mysql:host=%s;port=%s', env('DB_HOST', '127.0.0.1'), env('DB_PORT', '3306')), env('DB_USER'), env('DB_PASS'),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$server->exec("DROP DATABASE IF EXISTS `$db`; CREATE DATABASE `$db` CHARACTER SET utf8mb4");

$passed = 0;
$failed = [];
function check(string $name, bool $ok): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed[] = $name;
    echo ($ok ? '  ok     ' : '  GAGAL  ') . $name . "\n";
}
function cli(string $script): string
{
    return (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . $script . ' 2>&1');
}

echo "Migrasi data lama\n";
$sql = file_get_contents(ROOT . '/database/legacy/rumah_adat_lama_anonim.sql');
$sql = preg_replace(['/^--.*$/m', '/\/\*!.*?\*\/;/s', '/^(SET|START TRANSACTION|COMMIT).*;$/m'], '', $sql);
foreach (preg_split('/;\s*\n/', $sql) as $statement) {
    if (trim($statement) !== '') {
        Database::pdo()->exec($statement);
    }
}
Database::run('INSERT INTO tiket (id_rumah, id_user, jumlah) VALUES (1, 17, 3)');
cli('database/migrate.php');
check('migrasi dapat dijalankan ulang', str_contains(cli('database/migrate.php'), 'sudah terbaru'));
check('simulasi impor tidak menulis apa pun', str_contains(cli('database/import-legacy.php --dry-run'), 'SIMULASI') && !Database::value('SELECT COUNT(*) FROM houses'));
check('impor menyalin 32 rumah, 3 akun, 1 tiket', str_contains(cli('database/import-legacy.php'), '32 rumah adat, 3 akun, 1 tiket'));
check('impor ulang tidak menggandakan', str_contains(cli('database/import-legacy.php'), '0 rumah adat, 0 akun, 0 tiket'));
check('tabel lama tetap utuh', (int) Database::value('SELECT COUNT(*) FROM rumah') === 32 && (int) Database::value('SELECT COUNT(*) FROM user') === 3);
check('harga lama menjadi angka', (int) Database::value('SELECT ticket_price FROM houses WHERE legacy_id = 18') === 2100000);
check('akun impor nonaktif dan bukan admin', !Database::value('SELECT COUNT(*) FROM users WHERE is_active = 1 OR role <> "user"'));
check('total tiket lama dihitung', (int) Database::value('SELECT total_price FROM orders') === 6000000);
cli('database/seed.php');
check('seed tidak menggandakan konten impor', (int) Database::value('SELECT COUNT(*) FROM houses') === 32);

$password = 'rahasia-uji-123';
foreach (['admin' => 'admin', 'editor' => 'editor', 'ani' => 'user', 'budi' => 'user'] as $name => $role) {
    Database::run('INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)',
        [$name, "$name@example.test", password_hash($password, PASSWORD_DEFAULT), $role]);
}

$port = 8765;
$proc = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", '-t', 'public', 'public/index.php'],
    [1 => ['file', ROOT . '/storage/logs/test-server.log', 'w'], 2 => ['file', ROOT . '/storage/logs/test-server.log', 'a']], $pipes, ROOT);
register_shutdown_function(fn () => proc_terminate($proc));
usleep(800_000);

/** Klien HTTP kecil dengan cookie sendiri. */
final class Client
{
    private CurlHandle $curl;
    public string $body = '';
    public int $status = 0;
    public string $location = '';

    public function __construct(private int $port)
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '']);
    }

    public function request(string $path, ?array $post = null): int
    {
        $this->location = '';
        curl_setopt_array($this->curl, [CURLOPT_URL => "http://127.0.0.1:{$this->port}$path",
            CURLOPT_HEADERFUNCTION => function ($c, $h) {
                if (stripos($h, 'Location:') === 0) { $this->location = trim(substr($h, 9)); }
                return strlen($h);
            }]);
        if ($post === null) {
            curl_setopt($this->curl, CURLOPT_HTTPGET, true);
        } else {
            $multipart = (bool) array_filter($post, fn ($v) => $v instanceof CURLFile);
            curl_setopt($this->curl, CURLOPT_POSTFIELDS, $multipart ? $post : http_build_query($post));
        }
        $this->body = (string) curl_exec($this->curl);
        return $this->status = curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE);
    }

    public function token(string $path): string
    {
        $this->request($path);
        return preg_match('/name="_token" value="([a-f0-9]{64})"/', $this->body, $m) ? $m[1] : '';
    }

    public function post(string $path, array $data, string $from): int
    {
        return $this->request($path, ['_token' => $this->token($from)] + $data);
    }

    public function login(string $user, string $password): int
    {
        return $this->post('/masuk', ['username' => $user, 'password' => $password], '/masuk');
    }
}
$new = fn () => new Client($port);

echo "Halaman publik\n";
$guest = $new();
foreach (['/', '/jelajah', '/jelajah?halaman=3', '/rumah/sumatera-barat', '/artikel', '/tentang', '/masuk', '/daftar'] as $path) {
    $status = $guest->request($path);
    check("$path terbuka tanpa error", $status === 200 && !preg_match('/(Fatal error|Warning:|Notice:|Deprecated:)/', $guest->body));
}
$guest->request('/jelajah?q=Gadang');
check('pencarian menemukan Rumah Gadang', str_contains($guest->body, '1 rumah adat ditemukan'));
$guest->request('/jelajah?wilayah=papua');
check('filter wilayah', str_contains($guest->body, '6 rumah adat ditemukan'));
$guest->request('/jelajah?q=%25');
check('karakter % tidak dianggap wildcard', str_contains($guest->body, '0 rumah adat ditemukan'));
check('parameter berbentuk array tidak membuat error', $guest->request('/jelajah?q[]=x') === 200);
check('halaman tak dikenal 404', $guest->request('/tidak-ada') === 404);
foreach (['/.env', '/app/bootstrap.php', '/..%2f.env', '/database/seed.php'] as $path) {
    $guest->request($path);
    check("$path tidak bocor", $guest->status === 404 && !str_contains($guest->body, 'DB_PASS'));
}

echo "Keamanan\n";
$guest->login("' OR role='admin' -- ", 'x');
check('SQL injection login ditolak', $guest->status === 422);
foreach (['/admin', '/admin/pengguna', '/admin/rumah', '/pesanan'] as $path) {
    $guest->request($path);
    check("tamu dialihkan dari $path", $guest->status === 303 && $guest->location === '/masuk');
}
check('POST tanpa token CSRF ditolak', $guest->request('/masuk', ['username' => 'admin', 'password' => $password]) === 419);
$guest->post('/daftar', ['username' => 'baru', 'email' => 'baru@example.test', 'password' => $password, 'role' => 'admin'], '/daftar');
$row = Database::one('SELECT * FROM users WHERE username = "baru"');
check('register tidak bisa memilih role admin', $row && $row['role'] === 'user');
check('password disimpan sebagai hash', $row && password_verify($password, $row['password_hash']));

$ani = $new(); $budi = $new(); $editor = $new(); $admin = $new();
foreach (['ani' => $ani, 'budi' => $budi, 'editor' => $editor, 'admin' => $admin] as $name => $client) {
    $client->login($name, $password);
    check("$name bisa masuk", $client->status === 303);
}
check('user biasa ditolak dari dashboard', $ani->request('/admin') === 403);
check('editor ditolak dari data pengguna', $editor->request('/admin/pengguna') === 403);
$limited = $new();
for ($i = 0; $i < 6; $i++) { $limited->login('korban', 'salah'); }
check('percobaan login dibatasi', str_contains($limited->body, 'Terlalu banyak percobaan'));
check('logout lewat GET tidak berlaku', $ani->request('/keluar') === 404);

echo "Pemesanan simulasi\n";
$date = date('Y-m-d', strtotime('+7 days'));
$ani->post('/pesan/sumatera-barat', ['quantity' => '2', 'visit_date' => $date, 'user_id' => '1', 'total_price' => '1', 'unit_price' => '1'], '/pesan/sumatera-barat');
$order = Database::one('SELECT o.*, u.username FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.id DESC LIMIT 1');
check('pesanan dibuat dengan nomor', $ani->status === 303 && preg_match('/^RA-\d{8}-[0-9A-F]{8}$/', $order['code']) === 1);
check('pemesan diambil dari session', $order['username'] === 'ani');
check('total dihitung dari harga server', (int) $order['total_price'] === 4000000);
$code = $order['code'];
check('invoice tampil', $ani->request("/pesanan/$code") === 200 && str_contains($ani->body, 'Rp4.000.000') && str_contains($ani->body, 'bukan bukti pembayaran'));
$ani->request('/pesanan');
check('riwayat memuat pesanan', str_contains($ani->body, $code));
check('pengguna lain tidak bisa melihat invoice', $budi->request("/pesanan/$code") === 404);
$budi->post("/pesanan/$code/batal", [], '/pesan/sumatera-barat');
check('pengguna lain tidak bisa membatalkan', Database::value('SELECT status FROM orders WHERE code = ?', [$code]) === 'dipesan');
foreach (['0', '-1', '21', '1.5', 'abc'] as $bad) {
    $ani->post('/pesan/sumatera-barat', ['quantity' => $bad, 'visit_date' => $date], '/pesan/sumatera-barat');
    check("jumlah '$bad' ditolak", $ani->status === 422);
}
$ani->post('/pesan/sumatera-barat', ['quantity' => '1', 'visit_date' => '2020-01-01'], '/pesan/sumatera-barat');
check('tanggal lampau ditolak', $ani->status === 422);
check('admin melihat pesanan', $admin->request('/admin/pesanan') === 200 && str_contains($admin->body, $code));
$admin->post("/admin/pesanan/{$order['id']}", ['status' => 'dikonfirmasi'], '/admin/pesanan');
check('admin mengubah status', Database::value('SELECT status FROM orders WHERE code = ?', [$code]) === 'dikonfirmasi');
$ani->post("/pesanan/$code/batal", [], '/pesan/sumatera-barat');
check('pesanan terkonfirmasi tidak bisa dibatalkan', Database::value('SELECT status FROM orders WHERE code = ?', [$code]) === 'dikonfirmasi');

echo "Pengelolaan konten\n";
$firstHouse = (int) Database::value('SELECT MIN(id) FROM houses');
foreach (['/admin', '/admin/rumah', '/admin/artikel', '/admin/rumah/baru', '/admin/artikel/baru', '/admin/taksonomi', '/admin/pengguna', "/admin/rumah/$firstHouse"] as $path) {
    check("$path terbuka", $admin->request($path) === 200 && !preg_match('/(Fatal error|Warning:|Deprecated:)/', $admin->body));
}
$xss = '<script>alert(1)</script>';
$editor->post('/admin/rumah', ['title' => "Uji $xss", 'excerpt' => 'Ringkas', 'body' => $xss, 'status' => 'draft'], '/admin/rumah/baru');
$id = (int) Database::value('SELECT MAX(id) FROM houses');
$slug = Database::value('SELECT slug FROM houses WHERE id = ?', [$id]);
check('editor membuat draft', $editor->status === 303 && $id > 0);
check('draft tidak tampil ke publik', $guest->request("/rumah/$slug") === 404);
check('pratinjau draft untuk editor', $editor->request("/admin/rumah/$id/pratinjau") === 200);
check('output di-escape (XSS)', !str_contains($editor->body, $xss) && str_contains($editor->body, '&lt;script&gt;'));
$editor->post("/admin/rumah/$id", ['title' => 'Uji terbit', 'excerpt' => 'Ringkas', 'body' => 'Isi', 'status' => 'published'], "/admin/rumah/$id");
check('tidak bisa terbit tanpa provinsi', $editor->status === 422);
$editor->post("/admin/rumah/$id", ['title' => 'Uji terbit', 'excerpt' => 'Ringkas', 'body' => 'Isi', 'status' => 'published', 'province_id' => '1', 'ticket_price' => '5000'], "/admin/rumah/$id");
check('terbit setelah lengkap', $editor->status === 303 && $guest->request("/rumah/$slug") === 200);

$tmp = sys_get_temp_dir() . '/ra-test';
@mkdir($tmp);
$image = imagecreatetruecolor(40, 30);
imagepng($image, "$tmp/ok.png");
file_put_contents("$tmp/jahat.png", '<?php echo 1;');
$editor->post("/admin/rumah/$id/galeri", ['image' => new CURLFile("$tmp/jahat.png", 'image/png', 'x.php'), 'caption' => 'x'], "/admin/rumah/$id");
check('berkas bukan gambar ditolak', !Database::value('SELECT 1 FROM house_images WHERE house_id = ?', [$id]));
$editor->post("/admin/rumah/$id/galeri", ['image' => new CURLFile("$tmp/ok.png", 'image/png', 'ok.png'), 'caption' => 'Uji'], "/admin/rumah/$id");
$path = (string) Database::value('SELECT path FROM house_images WHERE house_id = ?', [$id]);
check('gambar valid disimpan dengan nama acak', preg_match('/^upload:[a-f0-9]{32}\.jpg$/', $path) === 1);
check('gambar unggahan dapat diakses', $guest->request('/media/' . substr($path, 7)) === 200);
$editor->post("/admin/rumah/$id/hapus", [], "/admin/rumah/$id");
check('konten terbit tidak bisa langsung dihapus', (bool) Database::value('SELECT 1 FROM houses WHERE id = ?', [$id]));
check('hapus lewat GET tidak berlaku', $editor->request("/admin/rumah/$id/hapus") === 404);
$editor->post("/admin/rumah/$id", ['title' => 'Uji terbit', 'status' => 'archived'], "/admin/rumah/$id");
check('arsip hilang dari publik', $guest->request("/rumah/$slug") === 404);
$editor->post("/admin/rumah/$id/hapus", [], "/admin/rumah/$id");
check('arsip bisa dihapus beserta berkasnya', !Database::value('SELECT 1 FROM houses WHERE id = ?', [$id]) && !is_file(ROOT . '/storage/uploads/' . substr($path, 7)));

$editor->post('/admin/artikel', ['title' => 'Artikel uji', 'excerpt' => 'R', 'body' => 'Isi', 'status' => 'published'], '/admin/artikel/baru');
check('artikel terbit tampil', $guest->request('/artikel/artikel-uji') === 200);
$editor->post('/admin/taksonomi/wilayah/1/hapus', [], '/admin/taksonomi');
check('wilayah terpakai tidak bisa dihapus', (bool) Database::value('SELECT 1 FROM regions WHERE id = 1'));
$editor->post('/admin/taksonomi/kategori', ['name' => 'Kategori uji', 'type' => 'house'], '/admin/taksonomi');
check('kategori baru dibuat', (bool) Database::value('SELECT 1 FROM categories WHERE name = "Kategori uji"'));

$adminId = (int) Database::value('SELECT id FROM users WHERE username = "admin"');
$admin->post("/admin/pengguna/$adminId", ['role' => 'user', 'is_active' => '0'], '/admin/pengguna');
check('admin tidak bisa mengunci diri sendiri', Database::value('SELECT role FROM users WHERE id = ?', [$adminId]) === 'admin');
$aniId = (int) Database::value('SELECT id FROM users WHERE username = "ani"');
$admin->post("/admin/pengguna/$aniId", ['role' => 'user', 'is_active' => '0'], '/admin/pengguna');
$ani->request('/pesanan');
check('akun yang dinonaktifkan langsung keluar', $ani->location === '/masuk');
$editor->post('/keluar', [], '/admin');
$editor->request('/admin');
check('logout bekerja', $editor->location === '/masuk');

echo "\n$passed lulus, " . count($failed) . " gagal\n";
exit($failed ? 1 : 0);
