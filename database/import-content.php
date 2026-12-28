<?php
declare(strict_types=1);

/**
 * Import konten Rumah Adat berdasarkan slug.
 * - Tidak membuat rumah duplikat.
 * - Tidak mengubah status, harga, cover, featured, atau legacy_id.
 * - Menyimpan sumber tanpa duplikasi URL per rumah.
 * Jalankan dari root project: php database/import-content.php
 */
require __DIR__ . '/lib.php';

$dataFile = __DIR__ . '/content/batch-01.json';
if (!is_file($dataFile)) {
    fwrite(STDERR, "File data tidak ditemukan: {$dataFile}\n");
    exit(1);
}

$items = json_decode((string) file_get_contents($dataFile), true);
if (!is_array($items) || json_last_error() !== JSON_ERROR_NONE) {
    fwrite(STDERR, "JSON tidak valid: " . json_last_error_msg() . "\n");
    exit(1);
}

$pdo = Database::pdo();
$updated = 0;
$sourcesAdded = 0;
$pdo->beginTransaction();

try {
    foreach ($items as $item) {
        foreach (['slug','province','category','title','excerpt','body','history','architecture','materials','philosophy','extra','sources'] as $key) {
            if (!array_key_exists($key, $item)) {
                throw new RuntimeException("Field wajib '{$key}' tidak ada.");
            }
        }

        $house = Database::one('SELECT id FROM houses WHERE slug = ? LIMIT 1', [$item['slug']]);
        if (!$house) {
            throw new RuntimeException("Rumah dengan slug '{$item['slug']}' tidak ditemukan. Import dibatalkan.");
        }

        $province = Database::one('SELECT id FROM provinces WHERE name = ? LIMIT 1', [$item['province']]);
        if (!$province) {
            throw new RuntimeException("Provinsi '{$item['province']}' tidak ditemukan.");
        }

        $category = Database::one(
            'SELECT id FROM categories WHERE type = "house" AND slug = ? LIMIT 1',
            [$item['category']]
        );
        if (!$category) {
            throw new RuntimeException("Kategori '{$item['category']}' tidak ditemukan.");
        }

        Database::run(
            'UPDATE houses
             SET province_id = ?, category_id = ?, title = ?, excerpt = ?, body = ?,
                 history = ?, architecture = ?, materials = ?, philosophy = ?, extra = ?,
                 updated_at = NOW()
             WHERE id = ?',
            [
                (int) $province['id'],
                (int) $category['id'],
                mb_substr((string) $item['title'], 0, 160),
                mb_substr((string) $item['excerpt'], 0, 400),
                (string) $item['body'],
                (string) $item['history'],
                (string) $item['architecture'],
                (string) $item['materials'],
                (string) $item['philosophy'],
                (string) $item['extra'],
                (int) $house['id']
            ]
        );
        $updated++;

        foreach ($item['sources'] as $source) {
            if (empty($source['title']) || empty($source['url']) ||
                !filter_var($source['url'], FILTER_VALIDATE_URL) ||
                !in_array(parse_url($source['url'], PHP_URL_SCHEME), ['http','https'], true)) {
                throw new RuntimeException("Sumber tidak valid untuk '{$item['slug']}'.");
            }

            $exists = Database::one(
                'SELECT id FROM content_sources WHERE house_id = ? AND url = ? LIMIT 1',
                [(int) $house['id'], (string) $source['url']]
            );
            if ($exists) {
                continue;
            }

            Database::run(
                'INSERT INTO content_sources
                 (house_id, source_type, title, url, author, publisher, accessed_on, notes,
                  verification_status, created_at, updated_at)
                 VALUES (?, "website", ?, ?, ?, ?, ?, ?, "pending", NOW(), NOW())',
                [
                    (int) $house['id'],
                    mb_substr((string) $source['title'], 0, 255),
                    (string) $source['url'],
                    mb_substr((string) ($source['author'] ?? ''), 0, 160),
                    mb_substr((string) ($source['publisher'] ?? ''), 0, 160),
                    date('Y-m-d'),
                    (string) ($source['notes'] ?? '')
                ]
            );
            $sourcesAdded++;
        }

        echo "OK: {$item['title']} (slug: {$item['slug']})\n";
    }

    $pdo->commit();
    echo "\nSelesai. Rumah diperbarui: {$updated}; sumber baru: {$sourcesAdded}.\n";
    echo "Status publikasi tidak diubah; seluruh perubahan konten tetap mengikuti status sebelumnya.\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "\nIMPORT DIBATALKAN. Tidak ada perubahan yang disimpan.\n" . $e->getMessage() . "\n");
    exit(1);
}
