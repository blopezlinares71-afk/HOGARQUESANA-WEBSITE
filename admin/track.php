<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';

$allowedOrigins = hqs_config()['allowed_origins'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
if ($origin !== '' && !in_array($origin, $allowedOrigins, true)) {
    http_response_code(403);
    exit;
}

$raw = file_get_contents('php://input');
$payload = [];
if (is_string($raw) && trim($raw) !== '') {
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $payload = $decoded;
    }
}
if (!$payload && !empty($_POST)) {
    $payload = $_POST;
}

$type = (string)($payload['type'] ?? '');
if (!in_array($type, ['pageview', 'amazon_click'], true)) {
    http_response_code(400);
    exit;
}

function hqs_clean_text($value, int $max): string {
    $text = trim((string)$value);
    $text = preg_replace('/[\x00-\x1F\x7F]/u', '', $text) ?? '';
    return mb_substr($text, 0, $max);
}

$path = hqs_clean_text($payload['path'] ?? '/', 300);
if ($path === '' || $path[0] !== '/') {
    $path = '/';
}
$product = hqs_clean_text($payload['product'] ?? '', 160);
$referrer = hqs_clean_text($payload['referrer'] ?? '', 300);
$referrerHost = '';
if ($referrer !== '') {
    $host = parse_url($referrer, PHP_URL_HOST);
    $referrerHost = is_string($host) ? mb_substr($host, 0, 120) : '';
}

$userAgent = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
$device = preg_match('/Mobile|Android|iPhone|iPad|iPod/i', $userAgent) ? 'Móvil' : 'Escritorio';
if (preg_match('/bot|crawl|spider|slurp|bingpreview/i', $userAgent)) {
    http_response_code(204);
    exit;
}

$country = $_SERVER['HTTP_CF_IPCOUNTRY']
    ?? $_SERVER['GEOIP_COUNTRY_CODE']
    ?? $_SERVER['HTTP_X_COUNTRY_CODE']
    ?? '';
$country = strtoupper(hqs_clean_text($country, 2));
if (!preg_match('/^[A-Z]{2}$/', $country)) {
    $country = 'Sin dato';
}

$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$dailySalt = hash('sha256', hqs_config()['analytics_salt'] . '|' . gmdate('Y-m-d'));
$visitorHash = hash('sha256', $dailySalt . '|' . $ip . '|' . $userAgent);

$event = [
    'ts' => gmdate('c'),
    'date' => gmdate('Y-m-d'),
    'type' => $type,
    'path' => $path,
    'product' => $product,
    'device' => $device,
    'country' => $country,
    'referrer_host' => $referrerHost,
    'visitor' => $visitorHash,
];

$pathFile = hqs_data_path('events.jsonl');
$dir = dirname($pathFile);
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}
file_put_contents(
    $pathFile,
    json_encode($event, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL,
    FILE_APPEND | LOCK_EX
);
@chmod($pathFile, 0640);

http_response_code(204);
