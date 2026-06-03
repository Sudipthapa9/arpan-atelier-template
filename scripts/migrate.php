<?php
$root = dirname(__DIR__);
require_once $root . '/config/database.php';

$migrationsDir = $root . '/database/migrations';

if (!is_dir($migrationsDir)) {
    fwrite(STDERR, "Migration directory not found.\n");
    exit(1);
}

$pdo->exec("
    CREATE TABLE IF NOT EXISTS schema_migrations (
        version VARCHAR(32) PRIMARY KEY,
        description VARCHAR(255) NOT NULL,
        applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

$appliedStmt = $pdo->query("SELECT version FROM schema_migrations");
$applied = array_flip($appliedStmt->fetchAll(PDO::FETCH_COLUMN));

$files = glob($migrationsDir . '/*.sql');
sort($files);

foreach ($files as $file) {
    $baseName = basename($file);
    $version = preg_replace('/[^0-9].*$/', '', $baseName);
    $description = preg_replace('/^[0-9]+_?/', '', pathinfo($baseName, PATHINFO_FILENAME));
    $description = str_replace('_', ' ', $description);

    if ($version === '' || isset($applied[$version])) {
        continue;
    }

    $sql = file_get_contents($file);
    echo "Applying {$baseName}...\n";

    try {
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
            if ($statement !== '') {
                $pdo->exec($statement);
            }
        }
        $insertStmt = $pdo->prepare("INSERT INTO schema_migrations (version, description) VALUES (?, ?)");
        $insertStmt->execute([$version, $description]);
    } catch (Throwable $e) {
        fwrite(STDERR, "Migration failed: " . $e->getMessage() . "\n");
        exit(1);
    }
}

echo "Migrations complete.\n";
