<?php
declare(strict_types=1);
require dirname(__DIR__) . '/lib.php';

/* ÚNICA fuente de verdad de la tienda: admin/data/products.json.
   Lo que Betty edita en el dashboard es exactamente lo que lee la tienda. */
$allowedOrigins = hqs_config()['allowed_origins'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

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
        'regular_price' => $product['regular_price'] ?? null,
        'amazon_url' => (string)($product['amazon_url'] ?? ''),
        'kindle_url' => (string)($product['kindle_url'] ?? ''),
        'kindle_price' => $product['kindle_price'] ?? null,
        'stripe_url' => (string)($product['stripe_url'] ?? ''),
        'pdf_url' => hqs_absolute_cover_url((string)($product['pdf_url'] ?? '')),
        'pdf_text' => (string)($product['pdf_text'] ?? ''),
        'cover_url' => hqs_absolute_cover_url((string)($product['cover_url'] ?? '')),
        'format' => (string)($product['format'] ?? ''),
        'category' => (string)($product['category'] ?? 'libros'),
        'label' => (string)($product['label'] ?? ''),
        'note' => (string)($product['note'] ?? ''),
        'status_note' => (string)($product['status_note'] ?? ''),
        'icon' => (string)($product['icon'] ?? 'i-libro'),
        'featured' => !empty($product['featured']),
        'free' => !empty($product['free']),
        'coming_soon' => !empty($product['coming_soon']),
        'order' => (int)($product['order'] ?? 0),
        'active' => true,
    ];
}

echo json_encode(['products' => $products], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
