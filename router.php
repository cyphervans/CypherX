<?php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . '/public' . $uri;

// Serve existing files
if (file_exists($file) && !is_dir($file)) {
    $ext = pathinfo($file, PATHINFO_EXTENSION);
    if ($ext === 'php') {
        require $file;
        return true;
    }
    // For all other files (html, css, js, images) set correct mime and output
    $mimes = [
        'html' => 'text/html',
        'css'  => 'text/css',
        'js'   => 'application/javascript',
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif'  => 'image/gif',
        'svg'  => 'image/svg+xml',
        'ico'  => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2'=> 'font/woff2',
        'ttf'  => 'font/ttf',
        'txt'  => 'text/plain',
    ];
    $mime = $mimes[$ext] ?? 'application/octet-stream';
    header('Content-Type: ' . $mime);
    readfile($file);
    return true;
}

// Directory index
if (is_dir($file)) {
    $index = rtrim($file, '/') . '/index.php';
    if (file_exists($index)) { require $index; return true; }
    $index = rtrim($file, '/') . '/index.html';
    if (file_exists($index)) { header('Content-Type: text/html'); readfile($index); return true; }
}

// Standalone PHP pages in public root
$standalonePages = ['forgot-password.php', 'reset-password.php'];
foreach ($standalonePages as $page) {
    if ($uri === '/' . $page) {
        require __DIR__ . '/public/' . $page;
        return true;
    }
}

// API router
require __DIR__ . '/public/index.php';
