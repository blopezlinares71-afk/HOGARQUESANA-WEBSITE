<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
hqs_session_start();

if (hqs_admin_record() === null) {
    header('Location: setup.php');
    exit;
}
if (!empty($_SESSION['admin_email']) && $_SESSION['admin_email'] === hqs_config()['admin_email']) {
    header('Location: index.php');
    exit;
}

function hqs_attempt_key(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    return hash('sha256', hqs_config()['analytics_salt'] . '|' . $ip);
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    hqs_csrf_check();
    $attempts = hqs_read_json('login_attempts.json', []);
    if (!is_array($attempts)) {
        $attempts = [];
    }
    $key = hqs_attempt_key();
    $now = time();
    $entry = $attempts[$key] ?? ['count' => 0, 'locked_until' => 0];

    if ((int)($entry['locked_until'] ?? 0) > $now) {
        $minutes = (int)ceil(((int)$entry['locked_until'] - $now) / 60);
        $error = 'Demasiados intentos. Espera ' . $minutes . ' minuto(s) e inténtalo de nuevo.';
    } else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $record = hqs_admin_record();
        $valid = $record !== null
            && $email === hqs_config()['admin_email']
            && password_verify($password, (string)$record['password_hash']);

        if ($valid) {
            unset($attempts[$key]);
            hqs_write_json('login_attempts.json', $attempts);
            if (password_needs_rehash((string)$record['password_hash'], PASSWORD_DEFAULT)) {
                $record['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
                hqs_write_json('admin.json', $record);
            }
            session_regenerate_id(true);
            $_SESSION['admin_email'] = $email;
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            header('Location: index.php');
            exit;
        }

        $count = (int)($entry['count'] ?? 0) + 1;
        $attempts[$key] = [
            'count' => $count,
            'locked_until' => $count >= 5 ? $now + 900 : 0,
            'last_attempt' => gmdate('c'),
        ];
        hqs_write_json('login_attempts.json', $attempts);
        $error = 'Correo o contraseña incorrectos.';
    }
}

hqs_page_head('Acceso de administración');
hqs_brand_header('Administración privada');
echo '<main class="wrap"><div class="card login-box">';
echo '<h2>Entrar a tu admin</h2>';
echo '<p class="muted">Solo para ' . hqs_e(hqs_config()['admin_email']) . '.</p>';
if ($error !== '') {
    echo '<div class="error">' . hqs_e($error) . '</div>';
}
echo '<form method="post">';
echo hqs_csrf_field();
echo '<label for="email">Correo</label>';
echo '<input id="email" name="email" type="email" autocomplete="username" required>';
echo '<label for="password">Contraseña</label>';
echo '<input id="password" name="password" type="password" autocomplete="current-password" required>';
echo '<button type="submit">Entrar</button>';
echo '</form></div></main>';
hqs_page_foot();
