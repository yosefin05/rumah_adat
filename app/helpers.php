<?php
declare(strict_types=1);

function load_env(string $file): void
{
    if (!is_file($file)) {
        return;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        if (getenv($key) === false) {
            putenv("$key=$value");
        }
    }
}

function env(string $key, string $default = ''): string
{
    $value = getenv($key);
    return $value === false ? $default : $value;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(): string
{
    if (PHP_SAPI === 'cli-server') {
        return '';
    }
    return rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/.');
}

function url(string $path = '/', array $query = []): string
{
    $query = array_filter($query, fn ($v) => $v !== null && $v !== '');
    return base_path() . $path . ($query ? '?' . http_build_query($query) : '');
}

function redirect(string $path): never
{
    header('Location: ' . url($path), true, 303);
    exit;
}

function abort(int $status, string $message = ''): never
{
    http_response_code($status);
    view('public/error', ['status' => $status, 'message' => $message, 'title' => "Kesalahan $status"]);
    exit;
}

/** Nilai teks dari POST atau GET; array ditolak menjadi string kosong. */
function input(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function view(string $name, array $data = [], string $layout = 'layout'): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require ROOT . "/app/Views/$name.php";
    $content = ob_get_clean();
    require ROOT . "/app/Views/partials/$layout.php";
}

function partial(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require ROOT . "/app/Views/partials/$name.php";
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function rupiah(int|string $amount): string
{
    return 'Rp' . number_format((int) $amount, 0, ',', '.');
}

function tanggal(?string $date): string
{
    if (!$date) {
        return 'Tidak tercatat';
    }
    $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $time = strtotime($date);
    return date('j', $time) . ' ' . $months[date('n', $time) - 1] . ' ' . date('Y', $time);
}

function slugify(string $text): string
{
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($text)), '-');
    return mb_substr($slug, 0, 150) ?: 'konten';
}

function unique_slug(string $table, string $text, int $ignoreId = 0): string
{
    $base = $slug = slugify($text);
    for ($i = 2; Database::value("SELECT 1 FROM $table WHERE slug = ? AND id <> ?", [$slug, $ignoreId]); $i++) {
        $slug = "$base-$i";
    }
    return $slug;
}

function image_url(?string $path): string
{
    if ($path && str_starts_with($path, 'asset:')) {
        return url('/assets/img/' . substr($path, 6));
    }
    if ($path && str_starts_with($path, 'upload:')) {
        return url('/media/' . substr($path, 7));
    }
    return url('/assets/img/placeholder.svg');
}

/** Paginasi: mengembalikan [baris, halaman, jumlah halaman, total]. */
function paginate(string $select, string $from, array $params, string $order, int $perPage = 12): array
{
    $total = (int) Database::value("SELECT COUNT(*) $from", $params);
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($pages, max(1, (int) input('halaman', '1')));
    $rows = Database::all("$select $from ORDER BY $order LIMIT $perPage OFFSET " . ($page - 1) * $perPage, $params);
    return [$rows, $page, $pages, $total];
}

function like(string $term): string
{
    return '%' . addcslashes($term, '%_\\') . '%';
}
