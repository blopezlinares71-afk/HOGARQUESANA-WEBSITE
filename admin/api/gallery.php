<?php
declare(strict_types=1);
require dirname(__DIR__) . '/lib.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
$origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
if (in_array($origin, ['https://hogarquesana.com','https://www.hogarquesana.com'], true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}
$items = [];
foreach (hqs_gallery_items() as $item) {
    if (empty($item['public']) || !empty($item['hidden'])) { continue; }
    $items[] = [
        'id' => (string)$item['id'],
        'title' => (string)($item['title'] ?? ''),
        'kind' => (string)($item['kind'] ?? 'image'),
        'date' => substr((string)($item['created_at'] ?? ''), 0, 10),
        'url' => 'https://www.hogarquesana.com/admin/gallery-file.php?id=' . urlencode((string)$item['id']),
    ];
}
echo json_encode(['gallery' => $items], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
