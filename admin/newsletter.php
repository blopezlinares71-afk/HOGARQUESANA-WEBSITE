<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';

// Registro público de la newsletter de Hogar Que Sana.
// - POST: alta con nombre opcional, correo y consentimiento obligatorio.
// - GET ?action=unsubscribe&token=...: baja con token firmado (HMAC).
// La lista vive en data/subscribers.json, protegida por data/.htaccess.
// No se envía ningún correo desde aquí: el envío masivo requiere conectar
// un servicio de correo (ver README).

$allowedOrigins = hqs_config()['allowed_origins'] ?? ['https://hogarquesana.com', 'https://www.hogarquesana.com'];
$origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function hqs_newsletter_clean($value, int $max): string {
    $text = trim(strip_tags((string)$value));
    $text = preg_replace('/[\x00-\x1F\x7F]/u', '', $text) ?? '';
    return mb_substr($text, 0, $max);
}

function hqs_newsletter_wants_json(array $payload): bool {
    $accept = (string)($_SERVER['HTTP_ACCEPT'] ?? '');
    $contentType = (string)($_SERVER['CONTENT_TYPE'] ?? '');
    $requestedWith = (string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
    return strpos($accept, 'application/json') !== false
        || strpos($contentType, 'application/json') !== false
        || $requestedWith === 'XMLHttpRequest'
        || (string)($payload['format'] ?? $_GET['format'] ?? '') === 'json';
}

function hqs_newsletter_respond(bool $wantsJson, int $status, bool $ok, string $message, string $state = ''): void {
    http_response_code($status);
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            ['ok' => $ok, 'message' => $message, 'status' => $state],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }
    hqs_page_head($ok ? 'Gracias por unirte' : 'Newsletter');
    hqs_brand_header('Newsletter');
    echo '<main class="wrap"><div class="login-box card">';
    echo '<p class="kicker">La carta de Hogar Que Sana</p>';
    echo '<h2>' . hqs_e($ok ? 'Ya eres parte de la casa' : 'Un momento') . '</h2>';
    echo '<p>' . hqs_e($message) . '</p>';
    echo '<p><a class="btn" href="https://www.hogarquesana.com/">Volver a Hogar Que Sana</a></p>';
    echo '</div></main>';
    echo '<footer>Hogar Que Sana · Newsletter</footer>';
    hqs_page_foot();
    exit;
}

// --- Baja con token firmado -------------------------------------------------
if (in_array(($_SERVER['REQUEST_METHOD'] ?? ''), ['GET','POST'], true) && (string)($_REQUEST['action'] ?? '') === 'unsubscribe') {
    $token = trim((string)($_REQUEST['token'] ?? ''));
    $lock = hqs_subscribers_lock();
    $subscriber = $token !== '' ? hqs_find_subscriber_by_token($token) : null;
    if ($subscriber === null) {
        hqs_subscribers_unlock($lock);
        hqs_newsletter_respond(false, 400, false, 'Este enlace de baja no es válido. Si quieres salir de la newsletter, escríbenos desde la página y te ayudamos.');
    }
    $subscribers = hqs_subscribers();
    foreach ($subscribers as $i => $existing) {
        if ((string)($existing['id'] ?? '') === (string)$subscriber['id']) {
            $subscribers[$i]['status'] = 'inactive';
            $subscribers[$i]['updated_at'] = gmdate('c');
            $subscribers[$i]['unsubscribed_at'] = gmdate('c');
            break;
        }
    }
    hqs_write_json('subscribers.json', array_values($subscribers));
    hqs_subscribers_unlock($lock);
    hqs_newsletter_respond(false, 200, true, 'Tu correo quedó dado de baja de la newsletter. Gracias por el tiempo que compartiste con Hogar Que Sana; la puerta de la casa sigue abierta para ti.');
}

// --- Formulario simple sin JS (GET sin acción) ------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    hqs_page_head('Newsletter');
    hqs_brand_header('Newsletter');
    echo '<main class="wrap"><div class="login-box card">';
    echo '<p class="kicker">La carta de Hogar Que Sana</p>';
    echo '<h2>Recibe la carta en tu correo</h2>';
    echo '<p class="muted">Historias, episodios y novedades de la casa, sin ruido. Puedes darte de baja cuando quieras.</p>';
    echo '<form method="post" action="newsletter.php">';
    echo '<label>Tu nombre (opcional)</label><input type="text" name="name" autocomplete="name" maxlength="120">';
    echo '<label>Tu correo</label><input type="email" name="email" autocomplete="email" required maxlength="190">';
    echo '<input type="text" name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">';
    echo '<label><input type="checkbox" name="consent" value="1" required> Acepto recibir la newsletter de Hogar Que Sana.</label>';
    echo '<button type="submit">Quiero unirme</button>';
    echo '</form></div></main>';
    echo '<footer>Hogar Que Sana · Newsletter</footer>';
    hqs_page_foot();
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit;
}

if ($origin !== '' && !in_array($origin, $allowedOrigins, true)) {
    http_response_code(403);
    exit;
}

$payload = [];
$raw = file_get_contents('php://input');
if (is_string($raw) && trim($raw) !== '') {
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $payload = $decoded;
    }
}
if (!$payload && !empty($_POST)) {
    $payload = $_POST;
}
$wantsJson = hqs_newsletter_wants_json($payload);

// Honeypot: campo invisible para personas, atractivo para bots.
// Si viene lleno, respondemos como si todo hubiera salido bien.
if (trim((string)($payload['website'] ?? $payload['company_url'] ?? '')) !== '') {
    hqs_newsletter_respond($wantsJson, 200, true, 'Gracias por unirte a la newsletter de Hogar Que Sana.', 'subscribed');
}

// Límite simple por IP hasheada: máximo 5 intentos por hora.
$ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
$ipHash = hash('sha256', hqs_newsletter_secret() . '|' . $ip);
$now = time();
$lock = hqs_subscribers_lock();
$attempts = hqs_read_json('newsletter-rate.json', []);
if (!is_array($attempts)) {
    $attempts = [];
}
foreach ($attempts as $hash => $times) {
    $attempts[$hash] = array_values(array_filter((array)$times, function ($t) use ($now) {
        return is_int($t) && $t > $now - 3600;
    }));
    if (!$attempts[$hash]) {
        unset($attempts[$hash]);
    }
}
if (count($attempts[$ipHash] ?? []) >= 5) {
    hqs_write_json('newsletter-rate.json', $attempts);
    hqs_subscribers_unlock($lock);
    hqs_newsletter_respond($wantsJson, 429, false, 'Recibimos varios intentos seguidos desde tu conexión. Espera un poco e inténtalo de nuevo.', 'rate_limited');
}
$attempts[$ipHash][] = $now;
hqs_write_json('newsletter-rate.json', $attempts);

$name = hqs_newsletter_clean($payload['name'] ?? '', 120);
$email = strtolower(trim((string)($payload['email'] ?? '')));
$source = hqs_newsletter_clean($payload['source'] ?? 'web', 80);
if ($source === '') {
    $source = 'web';
}
$consentRaw = $payload['consent'] ?? '';
$consent = $consentRaw === true
    || in_array(strtolower(trim((string)$consentRaw)), ['1', 'yes', 'si', 'sí', 'on', 'true'], true);

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
    hqs_subscribers_unlock($lock);
    hqs_newsletter_respond($wantsJson, 422, false, 'Revisa tu correo: parece que no está completo.', 'invalid_email');
}
if (!$consent) {
    hqs_subscribers_unlock($lock);
    hqs_newsletter_respond($wantsJson, 422, false, 'Para unirte, marca la casilla de aceptación de la newsletter.', 'consent_required');
}

$subscribers = hqs_subscribers();
foreach ($subscribers as $i => $existing) {
    if (strtolower(trim((string)($existing['email'] ?? ''))) !== $email) {
        continue;
    }
    if (($existing['status'] ?? 'active') === 'active') {
        hqs_subscribers_unlock($lock);
        hqs_newsletter_respond($wantsJson, 200, true, 'Ya estás en la newsletter de Hogar Que Sana. No hace falta registrarte otra vez.', 'already_subscribed');
    }
    // Estaba dado de baja: se reactiva con su nuevo consentimiento.
    $subscribers[$i]['status'] = 'active';
    $subscribers[$i]['name'] = $name !== '' ? $name : (string)($existing['name'] ?? '');
    $subscribers[$i]['source'] = $source;
    $subscribers[$i]['consent_at'] = gmdate('c');
    $subscribers[$i]['updated_at'] = gmdate('c');
    unset($subscribers[$i]['unsubscribed_at']);
    $saved = hqs_write_json('subscribers.json', array_values($subscribers));
    hqs_subscribers_unlock($lock);
    if (!$saved) {
        hqs_newsletter_respond($wantsJson, 500, false, 'No pudimos guardar tu registro. Inténtalo de nuevo en un momento.', 'save_failed');
    }
    hqs_newsletter_respond($wantsJson, 200, true, 'Bienvenida de nuevo a la newsletter de Hogar Que Sana.', 'resubscribed');
}

$subscribers[] = [
    'id' => bin2hex(random_bytes(12)),
    'name' => $name,
    'email' => $email,
    'status' => 'active',
    'source' => $source,
    'consent_at' => gmdate('c'),
    'created_at' => gmdate('c'),
    'updated_at' => gmdate('c'),
];
$saved = hqs_write_json('subscribers.json', array_values($subscribers));
hqs_subscribers_unlock($lock);
if (!$saved) {
    hqs_newsletter_respond($wantsJson, 500, false, 'No pudimos guardar tu registro. Inténtalo de nuevo en un momento.', 'save_failed');
}
hqs_newsletter_respond($wantsJson, 201, true, 'Gracias por unirte a la newsletter de Hogar Que Sana.', 'subscribed');
