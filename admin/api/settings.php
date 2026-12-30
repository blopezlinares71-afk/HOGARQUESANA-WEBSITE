<?php
declare(strict_types=1);
require dirname(__DIR__) . '/lib.php';

$allowedOrigins = hqs_config()['allowed_origins'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=300');

$settings = hqs_settings();
$gaId = trim((string)($settings['ga_measurement_id'] ?? ''));
if (!preg_match('/^G-[A-Z0-9]+$/i', $gaId)) {
    $gaId = '';
}

echo json_encode(['ga_measurement_id' => $gaId], JSON_UNESCAPED_SLASHES);
