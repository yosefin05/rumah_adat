<?php

require __DIR__ . '/lib.php';

echo "=== CEK PROVINSI ===\n";

$provinces = [
    'Aceh',
    'Sumatera Utara',
    'Jawa Timur',
    'Papua Pegunungan',
    'Papua Selatan'
];

foreach ($provinces as $province) {
    $exists = Database::value(
        'SELECT COUNT(*) FROM provinces WHERE name = ?',
        [$province]
    );

    echo $province . ': ' . ($exists ? 'ADA' : 'TIDAK ADA') . PHP_EOL;
}

echo "\n=== CEK KATEGORI ===\n";

$categories = ['hunian', 'balai-dan-upacara', 'istana'];

foreach ($categories as $category) {
    $exists = Database::value(
        'SELECT COUNT(*) FROM categories WHERE type = ? AND slug = ?',
        ['house', $category]
    );

    echo $category . ': ' . ($exists ? 'ADA' : 'TIDAK ADA') . PHP_EOL;
}