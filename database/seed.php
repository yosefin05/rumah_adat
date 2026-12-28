<?php
// Konten contoh untuk instalasi baru. Tidak membuat akun dan tidak menimpa data.
require __DIR__ . '/lib.php';

if (!Database::value('SELECT COUNT(*) FROM houses')) {
    foreach (require __DIR__ . '/seed/houses.php' as $legacyId => $item) {
        insert_house($item, $legacyId, $item['body'], $item['price']);
    }
    echo "Konten rumah adat ditambahkan.\n";
}
if (!Database::value('SELECT COUNT(*) FROM articles')) {
    foreach (require __DIR__ . '/seed/articles.php' as $a) {
        Database::run(
            'INSERT INTO articles (category_id, title, slug, excerpt, body, cover_image, status, published_at)
             VALUES ((SELECT id FROM categories WHERE type = "article" AND slug = ?), ?, ?, ?, ?, ?, "published", NOW())',
            [$a['category'], $a['title'], slugify($a['title']), $a['excerpt'], $a['body'], $a['image']]
        );
    }
    echo "Artikel contoh ditambahkan.\n";
}
echo "Selesai.\n";
