<?php
declare(strict_types=1);

require ROOT . '/app/Auth.php';
require ROOT . '/app/Upload.php';
foreach (glob(ROOT . '/app/Controllers/*.php') as $file) {
    require $file;
}

header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header_remove('X-Powered-By');

session_name('ra_session');
session_set_cookie_params([
    'path' => base_path() . '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
ini_set('session.use_strict_mode', '1');
session_start();

set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo env('APP_DEBUG') === 'true' ? '<pre>' . e($e) . '</pre>'
        : 'Terjadi kesalahan di server. Silakan coba lagi.';
});

// [metode, pola, aksi, level akses]
$routes = [
    ['GET', '/', 'PublicController::home', null],
    ['GET', '/jelajah', 'PublicController::explore', null],
    ['GET', '/rumah/{slug}', 'PublicController::house', null],
    ['GET', '/artikel', 'PublicController::articles', null],
    ['GET', '/artikel/{slug}', 'PublicController::article', null],
    ['GET', '/tentang', 'PublicController::about', null],
    ['GET', '/media/{file}', 'PublicController::media', null],

    ['GET', '/masuk', 'AuthController::loginForm', null],
    ['POST', '/masuk', 'AuthController::login', null],
    ['GET', '/daftar', 'AuthController::registerForm', null],
    ['POST', '/daftar', 'AuthController::register', null],
    ['POST', '/keluar', 'AuthController::logout', 'user'],

    ['GET', '/pesan/{slug}', 'OrderController::form', 'user'],
    ['POST', '/pesan/{slug}', 'OrderController::store', 'user'],
    ['GET', '/pesanan', 'OrderController::history', 'user'],
    ['GET', '/pesanan/{code}', 'OrderController::show', 'user'],
    ['POST', '/pesanan/{code}/batal', 'OrderController::cancel', 'user'],

    ['GET', '/admin', 'DashboardController::index', 'editor'],
    ['GET', '/admin/{type}', 'ContentController::index', 'editor', 'rumah|artikel'],
    ['GET', '/admin/{type}/baru', 'ContentController::create', 'editor', 'rumah|artikel'],
    ['POST', '/admin/{type}', 'ContentController::store', 'editor', 'rumah|artikel'],
    ['GET', '/admin/{type}/{id}', 'ContentController::edit', 'editor', 'rumah|artikel'],
    ['POST', '/admin/{type}/{id}', 'ContentController::update', 'editor', 'rumah|artikel'],
    ['GET', '/admin/{type}/{id}/pratinjau', 'ContentController::preview', 'editor', 'rumah|artikel'],
    ['POST', '/admin/{type}/{id}/hapus', 'ContentController::destroy', 'editor', 'rumah|artikel'],
    ['POST', '/admin/rumah/{id}/galeri', 'ContentController::addImage', 'editor'],
    ['POST', '/admin/artikel/{id}/galeri', 'ContentController::addArticleImage', 'editor'],
    ['POST', '/admin/galeri/{id}/hapus', 'ContentController::removeImage', 'editor'],
    ['POST', '/admin/galeri-artikel/{id}/hapus', 'ContentController::removeArticleImage', 'editor'],

    ['POST', '/admin/{type}/{id}/sumber', 'ContentController::addSource', 'editor', 'rumah|artikel'],
    ['POST', '/admin/sumber/{id}/hapus', 'ContentController::removeSource', 'editor'],
    ['GET', '/admin/taksonomi', 'TaxonomyController::index', 'editor'],
    ['POST', '/admin/taksonomi/{kind}', 'TaxonomyController::save', 'editor'],
    ['POST', '/admin/taksonomi/{kind}/{id}/hapus', 'TaxonomyController::destroy', 'editor'],
    ['GET', '/admin/pengguna', 'UserController::index', 'admin'],
    ['POST', '/admin/pengguna/{id}', 'UserController::update', 'admin'],
    ['GET', '/admin/pesanan', 'UserController::orders', 'admin'],
    ['POST', '/admin/pesanan/{id}', 'UserController::orderStatus', 'admin'],
];

$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$path = substr($path, strlen(base_path())) ?: '/';
if (str_starts_with($path, '/index.php')) {
    $path = substr($path, 10) ?: '/';
}
$path = $path === '/' ? '/' : rtrim($path, '/');

// Rute dengan teks tetap didahulukan daripada rute berparameter.
usort($routes, fn($a, $b) => substr_count($a[1], '{') <=> substr_count($b[1], '{'));

foreach ($routes as $route) {
    [$verb, $pattern, $action, $level] = $route;
    $types = $route[4] ?? '';
    $regex = preg_replace_callback('/\{(\w+)\}/', fn($m) => match ($m[1]) {
        'id' => '(?<id>\d+)',
        'type' => "(?<type>$types)",
        default => "(?<{$m[1]}>[A-Za-z0-9._-]+)",
    }, $pattern);
    if ($verb !== $method || !preg_match("#^$regex$#D", $path, $matches)) {
        continue;
    }
    if ($method === 'POST') {
        if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            abort(413, 'Data yang dikirim terlalu besar. Gambar maksimal 2 MB.');
        }
        $token = $_POST['_token'] ?? '';
        if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
            abort(419, 'Formulir sudah kedaluwarsa. Muat ulang halaman lalu kirim lagi.');
        }
    }
    if ($level !== null) {
        if (!Auth::user()) {
            flash('Silakan masuk terlebih dahulu.', 'error');
            redirect('/masuk');
        }
        if (!Auth::can($level)) {
            abort(403, 'Akun Anda tidak memiliki akses ke halaman ini.');
        }
    }
    $action(array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY));
    exit;
}
abort(404, 'Halaman yang Anda cari tidak ada.');
