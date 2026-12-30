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
header('Cache-Control: public, max-age=60');

$products = [];
foreach (hqs_products() as $product) {
    if (empty($product['active'])) {
        continue;
    }
    $products[] = [
        'id' => (string)($product['id'] ?? ''),
        'title' => (string)($product['title'] ?? ''),
        'description' => (string)($product['description'] ?? ''),
        'price' => $product['price'] ?? null,
        'amazon_url' => (string)($product['amazon_url'] ?? ''),
        'cover_url' => hqs_absolute_cover_url((string)($product['cover_url'] ?? '')),
        'format' => (string)($product['format'] ?? ''),
        'order' => (int)($product['order'] ?? 0),
    ];
}

echo json_encode(['products' => $products], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
