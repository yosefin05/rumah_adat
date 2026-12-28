
<?php
// Menjalankan berkas SQL yang belum pernah diterapkan.
require __DIR__ . '/lib.php';

Database::run(
    'CREATE TABLE IF NOT EXISTS schema_migrations (
        version VARCHAR(100) PRIMARY KEY,
        applied_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )'
);

$done = array_column(
    Database::all('SELECT version FROM schema_migrations'),
    'version'
);

foreach (glob(__DIR__ . '/migrations/*.sql') as $file) {
    $version = basename($file);

    if (in_array($version, $done, true)) {
        continue;
    }

    $sql = file_get_contents($file);
    $statements = preg_split('/;\s*(?:\r?\n|$)/', $sql);

    foreach ($statements as $statement) {
        if (trim($statement) !== '') {
            Database::pdo()->exec($statement);
        }
    }

    Database::run(
        'INSERT INTO schema_migrations (version) VALUES (?)',
        [$version]
    );

    echo "Diterapkan: $version\n";
}

echo "Skema sudah terbaru.\n";
