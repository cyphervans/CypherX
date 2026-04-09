<?php
require_once __DIR__ . '/../vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

$dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $_ENV['DB_HOST'], $_ENV['DB_PORT'], $_ENV['DB_DATABASE']);
try {
    $pdo = new PDO($dsn, $_ENV['DB_USERNAME'], $_ENV['DB_PASSWORD'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    echo "\033[32m[✓]\033[0m Connected\n";
} catch (PDOException $e) {
    echo "\033[31m[✗]\033[0m " . $e->getMessage() . "\n"; exit(1);
}

// Admin
$adminEmail = $_ENV['ADMIN_EMAIL'];
$check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$check->execute([$adminEmail]);
if ($check->fetch()) {
    echo "\033[33m[!]\033[0m Admin already exists: $adminEmail\n";
} else {
    $stmt = $pdo->prepare("INSERT INTO users (name,email,password_hash,role,phone,company,email_verified)
        VALUES (?,?,?,'admin',?,?,TRUE) RETURNING id");
    $stmt->execute([$_ENV['ADMIN_NAME'], $adminEmail,
        password_hash('CypherX@Admin2025!', PASSWORD_BCRYPT, ['cost'=>12]),
        '+254115824300', 'CypherX']);
    echo "\033[32m[✓]\033[0m Admin created: $adminEmail\n";
}

// Get admin ID
$row = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$row->execute([$adminEmail]);
$adminId = $row->fetchColumn();

// Sample client
$clientEmail = 'client@example.com';
$check->execute([$clientEmail]);
if (!$check->fetch()) {
    $stmt = $pdo->prepare("INSERT INTO users (name,email,password_hash,role,phone,company,email_verified)
        VALUES (?,?,?,'client',?,?,TRUE) RETURNING id");
    $stmt->execute(['Jane Wanjiku', $clientEmail,
        password_hash('Client@2025!', PASSWORD_BCRYPT),
        '+254700111222', 'Acme Kenya Ltd']);
    $clientId = $stmt->fetchColumn();
    echo "\033[32m[✓]\033[0m Sample client created: $clientEmail\n";
} else {
    $r = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $r->execute([$clientEmail]);
    $clientId = $r->fetchColumn();
    echo "\033[33m[!]\033[0m Sample client already exists\n";
}

// Sample project
$c = $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();
if ($c == 0) {
    $stmt = $pdo->prepare("INSERT INTO projects
        (client_id,title,description,service_type,status,budget_kes,start_date,due_date,progress)
        VALUES (?,?,?,?,'active',?,?,?,?) RETURNING id");
    $stmt->execute([$clientId,
        'Acme Inventory & Billing System',
        'Custom PHP/PostgreSQL inventory and billing system for 3 retail branches.',
        'Web Development', 85000.00, date('Y-m-d'),
        date('Y-m-d', strtotime('+45 days')), 35]);
    $projectId = $stmt->fetchColumn();

    $pdo->prepare("INSERT INTO project_updates (project_id,author_id,message,progress)
        VALUES (?,?,?,?)")->execute([$projectId, $adminId,
        'Project kicked off. Database schema and auth module completed.', 35]);

    $items = json_encode([
        ['description'=>'Database design','quantity'=>1,'unit_price'=>15000,'amount'=>15000],
        ['description'=>'Authentication module','quantity'=>1,'unit_price'=>20000,'amount'=>20000],
    ]);
    $subtotal = 35000; $tax = round($subtotal*0.16,2); $total = $subtotal+$tax;
    $pdo->prepare("INSERT INTO invoices
        (project_id,client_id,invoice_number,status,subtotal_kes,tax_kes,total_kes,paid_kes,due_date,line_items)
        VALUES (?,?,'CX-INV-2025-001','sent',?,?,?,0,?,?)")->execute([
        $projectId,$clientId,$subtotal,$tax,$total,
        date('Y-m-d',strtotime('+14 days')),$items]);
    echo "\033[32m[✓]\033[0m Sample project + invoice created\n";
}

// Sample blog post
$c = $pdo->query("SELECT COUNT(*) FROM blog_posts")->fetchColumn();
if ($c == 0) {
    $pdo->prepare("INSERT INTO blog_posts
        (author_id,title,slug,excerpt,content,category,tags,status,is_featured,read_time_mins,published_at)
        VALUES (?,?,?,?,?,?,?,'published',TRUE,?,NOW())")->execute([
        $adminId,
        'Building a Python Session Keeper for Bybit P2P on macOS',
        'python-session-keeper-bybit-p2p-macos',
        'How I automated my Bybit P2P trading using Python LaunchAgents, Chrome session detection, and Telegram reports.',
        '<p>Running a P2P desk on Bybit requires your session to stay alive 24/7...</p>',
        'Automation', '{Python,macOS,Bybit,Automation}', 12]);
    echo "\033[32m[✓]\033[0m Sample blog post created\n";
}

echo "\n\033[32m[✓]\033[0m Seeding complete!\n";
echo "\033[1mAdmin:\033[0m {$_ENV['ADMIN_EMAIL']} / CypherX@Admin2025!\n";
echo "\033[1mClient:\033[0m client@example.com / Client@2025!\n";
echo "\033[33m[!]\033[0m Change the admin password after first login!\n";
