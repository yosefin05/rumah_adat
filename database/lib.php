<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
if (PHP_SAPI !== 'cli') {
    exit('Hanya untuk terminal.');
}

function first_sentence(string $text): string
{
    $parts = preg_split('/(?<=\.)\s+/', trim($text));
    return mb_substr($parts[0] ?? '', 0, 400);
}

/** Masukkan satu rumah adat dari peta konten. */
function insert_house(array $item, int $legacyId, string $body, ?int $price): void
{
    $slug = $item['slug'];
    $excerpt = $item['excerpt'] ?? mb_strimwidth($body, 0, 180, '…', 'UTF-8');

    Database::run(
        'INSERT INTO houses (
            province_id, category_id, title, slug, excerpt, body,
            cover_image, ticket_price, featured, status, legacy_id, published_at
        )
        VALUES (
            (SELECT id FROM provinces WHERE name = ?),
            (SELECT id FROM categories WHERE type = "house" AND slug = ?),
            ?, ?, ?, ?, ?, ?, ?, "draft", ?, NOW()
        )',
        [
            $item['province'],
            $item['category'],
            $item['title'],
            $slug,
            $excerpt,
            $body,
            "asset:rumah/$slug.jpg",
            $price,
            (int) in_array($legacyId, [1, 10, 33], true),
            $legacyId
        ]
    );
}
