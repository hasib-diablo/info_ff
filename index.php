<?php
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if ($path === '/health') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => 'ok',
        'api' => 'DIABLO Text-to-Video API',
        'developer' => 'DIABLO',
        'telegram' => 'https://t.me/diablo_apis'
    ], JSON_UNESCAPED_SLASHES);
    exit;
}

require __DIR__ . '/api/index.php';
