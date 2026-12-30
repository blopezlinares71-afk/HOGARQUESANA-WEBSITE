<?php
declare(strict_types=1);

if (!function_exists('mb_substr')) {
    function mb_substr(string $text, int $start, ?int $length = null): string {
        return $length === null ? substr($text, $start) : substr($text, $start, $length);
    }
}

function hqs_config(): array {
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/config.php';
    }
    return $config;
}

function hqs_security_headers(): void {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; script-src 'self'; base-uri 'self'; form-action 'self'");
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

function hqs_session_start(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_name('hqs_admin');
    session_start();
}

function hqs_e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function hqs_data_path(string $file): string {
    return hqs_config()['data_dir'] . '/' . $file;
}

function hqs_read_json(string $file, $default) {
    $path = hqs_data_path($file);
    if (!is_file($path)) {
        return $default;
    }
    $raw = file_get_contents($path);
    if ($raw === false || trim($raw) === '') {
        return $default;
    }
    $data = json_decode($raw, true);
    return $data === null ? $default : $data;
}

function hqs_write_json(string $file, $data): bool {
    $path = hqs_data_path($file);
    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $tmp = $path . '.tmp';
    $ok = file_put_contents($tmp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    if ($ok === false) {
        return false;
    }
    chmod($tmp, 0640);
    return rename($tmp, $path);
}

function hqs_csrf_token(): string {
    hqs_session_start();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function hqs_csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . hqs_e(hqs_csrf_token()) . '">';
}

function hqs_csrf_check(): void {
    hqs_session_start();
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        http_response_code(403);
        exit('Token de seguridad inválido. Vuelve atrás e inténtalo de nuevo.');
    }
}

function hqs_admin_record(): ?array {
    $record = hqs_read_json('admin.json', null);
    return is_array($record) && !empty($record['password_hash']) ? $record : null;
}

function hqs_require_login(): void {
    hqs_session_start();
    $email = hqs_config()['admin_email'];
    if (empty($_SESSION['admin_email']) || $_SESSION['admin_email'] !== $email) {
        header('Location: login.php');
        exit;
    }
}

function hqs_products(): array {
    $products = hqs_read_json('products.json', []);
    if (!is_array($products)) {
        return [];
    }
    usort($products, function ($a, $b) {
        return ((int)($a['order'] ?? 0)) <=> ((int)($b['order'] ?? 0));
    });
    return $products;
}

function hqs_settings(): array {
    $settings = hqs_read_json('settings.json', []);
    return array_merge(['ga_measurement_id' => ''], is_array($settings) ? $settings : []);
}

function hqs_events(): array {
    $path = hqs_data_path('events.jsonl');
    if (!is_file($path)) {
        return [];
    }
    $events = [];
    $handle = fopen($path, 'rb');
    if ($handle === false) {
        return [];
    }
    while (($line = fgets($handle)) !== false) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        $event = json_decode($line, true);
        if (is_array($event)) {
            $events[] = $event;
        }
    }
    fclose($handle);
    return $events;
}

function hqs_page_head(string $title): void {
    hqs_security_headers();
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<meta name="robots" content="noindex, nofollow">';
    echo '<title>' . hqs_e($title) . ' · Hogar Que Sana</title>';
    echo '<link rel="stylesheet" href="assets/admin.css">';
    echo '</head><body>';
}

function hqs_page_foot(): void {
    echo '</body></html>';
}

function hqs_brand_header(string $kicker): void {
    echo '<header class="masthead">';
    echo '<svg class="mark" viewBox="0 0 48 48" aria-hidden="true"><path d="M6 24 L24 8 L42 24" fill="none" stroke="currentColor" stroke-width="2"/><path d="M11 21 V41 H37 V21" fill="none" stroke="currentColor" stroke-width="2"/><path d="M24 35 C17 29 15 25 18 21 C21 18 24 20 24 23 C24 20 27 18 30 21 C33 25 31 29 24 35 Z" fill="none" stroke="currentColor" stroke-width="2"/></svg>';
    echo '<div><p class="kicker">' . hqs_e($kicker) . '</p><h1>Hogar Que Sana</h1></div>';
    echo '</header>';
}
