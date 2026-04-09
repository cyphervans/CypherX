<?php
require_once __DIR__ . '/../vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

$fresh = in_array('--fresh', $argv ?? []);
$dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $_ENV['DB_HOST'], $_ENV['DB_PORT'], $_ENV['DB_DATABASE']);

try {
    $pdo = new PDO($dsn, $_ENV['DB_USERNAME'], $_ENV['DB_PASSWORD'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    echo "\033[32m[✓]\033[0m Connected to PostgreSQL: {$_ENV['DB_DATABASE']}\n";
} catch (PDOException $e) {
    echo "\033[31m[✗]\033[0m Connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

$pdo->exec("CREATE TABLE IF NOT EXISTS _migrations (
    id SERIAL PRIMARY KEY,
    filename VARCHAR(255) NOT NULL UNIQUE,
    ran_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
)");

if ($fresh) {
    echo "\033[33m[!]\033[0m Dropping all tables...\n";
    $pdo->exec("DROP TABLE IF EXISTS _migrations, blog_posts, files, payments,
        invoices, project_updates, projects, enquiries, sessions, users CASCADE");
    echo "\033[32m[✓]\033[0m All tables dropped\n";
}

$ran = $pdo->query("SELECT filename FROM _migrations")->fetchAll(PDO::FETCH_COLUMN);
$files = glob(__DIR__ . '/migrations/*.sql');
sort($files);
$count = 0;

foreach ($files as $file) {
    $filename = basename($file);
    if (in_array($filename, $ran)) {
        echo "\033[90m[–]\033[0m Skipping: $filename\n";
        continue;
    }
    try {
        $pdo->exec(file_get_contents($file));
        $pdo->prepare("INSERT INTO _migrations (filename) VALUES (?)")->execute([$filename]);
        echo "\033[32m[✓]\033[0m Migrated: $filename\n";
        $count++;
    } catch (PDOException $e) {
        echo "\033[31m[✗]\033[0m Failed: $filename — " . $e->getMessage() . "\n";
        exit(1);
    }
}

echo "\n\033[32m[✓]\033[0m Done — $count migration(s) ran\n";
