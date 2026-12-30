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

$news = [];
foreach (hqs_news() as $item) {
    if (empty($item['active'])) {
        continue;
    }
    $news[] = [
        'id' => (string)($item['id'] ?? ''),
        'title' => (string)($item['title'] ?? ''),
        'date' => (string)($item['date'] ?? ''),
        'summary' => (string)($item['summary'] ?? ''),
        'body' => (string)($item['body'] ?? ''),
        'image_url' => hqs_absolute_cover_url((string)($item['image_url'] ?? '')),
        'link_url' => (string)($item['link_url'] ?? ''),
        'category' => (string)($item['category'] ?? ''),
        'order' => (int)($item['order'] ?? 0),
        'product_id' => (string)($item['product_id'] ?? ''),
        'product_url' => (string)($item['product_url'] ?? ''),
    ];
}

echo json_encode(['news' => $news], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
