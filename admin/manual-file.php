<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
hqs_require_login();

$base = __DIR__ . '/data/manual';
$totalPages = 25;

if (isset($_GET['logo'])) {
    $file = $base . '/logo-sello.png';
    if (!is_file($file)) {
        http_response_code(404);
        exit('Logo no encontrado.');
    }
    header('Content-Type: image/png');
    header('Content-Length: ' . filesize($file));
    header('Cache-Control: private, max-age=86400');
    header('X-Content-Type-Options: nosniff');
    readfile($file);
    exit;
}

if (isset($_GET['page'])) {
    $page = (int)$_GET['page'];
    if ($page < 1 || $page > $totalPages) {
        http_response_code(404);
        exit('Página no encontrada.');
    }
    $file = $base . '/pages/page-' . str_pad((string)$page, 2, '0', STR_PAD_LEFT) . '.jpg';
    if (!is_file($file)) {
        http_response_code(404);
        exit('Página no encontrada.');
    }
    header('Content-Type: image/jpeg');
    header('Content-Length: ' . filesize($file));
    header('Cache-Control: private, max-age=86400');
    header('X-Content-Type-Options: nosniff');
    readfile($file);
    exit;
}

if (isset($_GET['pdf'])) {
    $file = $base . '/manual-de-marca-hogar-que-sana.pdf';
    if (!is_file($file)) {
        http_response_code(404);
        exit('Manual no encontrado.');
    }
    $disposition = $_GET['pdf'] === 'view' ? 'inline' : 'attachment';
    header('Content-Type: application/pdf');
    header('Content-Length: ' . filesize($file));
    header('Content-Disposition: ' . $disposition . '; filename="manual-de-marca-hogar-que-sana.pdf"');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    readfile($file);
    exit;
}

http_response_code(400);
exit('Solicitud no válida.');
