<?php
require __DIR__ . '/../../views/portal/_bootstrap.php';
$client = requireClient();

$id = $_GET['id'] ?? '';
if (!$id) { header('Location: /portal/files.php'); exit; }

$stmt = db()->prepare("
    SELECT f.*, p.client_id
    FROM files f
    LEFT JOIN projects p ON p.id = f.project_id
    WHERE f.id = ?
");
$stmt->execute([$id]);
$file = $stmt->fetch();

if (!$file) { setFlash('error','File not found'); header('Location: /portal/files.php'); exit; }

// Permission check
if (!$file['is_client_visible'] || $file['client_id'] !== $client['id']) {
    setFlash('error','Access denied'); header('Location: /portal/files.php'); exit;
}

$fullPath = dirname(__DIR__, 2) . '/' . $file['file_path'];
if (!file_exists($fullPath)) { setFlash('error','File not found on server'); header('Location: /portal/files.php'); exit; }

// Increment download count
db()->prepare("UPDATE files SET download_count = download_count + 1 WHERE id = ?")->execute([$id]);

// Stream file
header('Content-Type: ' . $file['mime_type']);
header('Content-Disposition: attachment; filename="' . $file['original_name'] . '"');
header('Content-Length: ' . $file['size_bytes']);
header('Cache-Control: no-cache');
readfile($fullPath);
exit;
