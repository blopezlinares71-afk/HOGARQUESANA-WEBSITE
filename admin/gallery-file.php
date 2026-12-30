<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
$id = preg_replace('/[^a-f0-9]/', '', (string)($_GET['id'] ?? ''));
$item = null;
foreach (hqs_gallery_items() as $candidate) {
    if ((string)$candidate['id'] === $id) { $item = $candidate; break; }
}
if ($item === null) { http_response_code(404); exit('No encontrado.'); }
if (empty($item['public']) || !empty($item['hidden'])) { hqs_require_login(); }
$path = hqs_gallery_dir() . '/' . basename((string)$item['file']);
if (!is_file($path)) { http_response_code(404); exit('Archivo no encontrado.'); }
$download = isset($_GET['download']);
$name = preg_replace('/[^A-Za-z0-9._-]/', '_', (string)($item['original_name'] ?? $item['file']));
header('Content-Type: ' . (string)$item['mime']);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . $name . '"');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
readfile($path);
