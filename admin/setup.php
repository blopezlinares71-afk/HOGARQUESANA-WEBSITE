<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
hqs_session_start();

if (hqs_admin_record() !== null) {
    hqs_page_head('Instalación completada');
    hqs_brand_header('Administración');
    echo '<main class="wrap"><div class="card login-box">';
    echo '<h2>Instalación ya completada</h2>';
    echo '<p>La contraseña de administración ya fue creada. Por seguridad, borra <strong>setup.php</strong> del servidor.</p>';
    echo '<p><a class="btn" href="login.php">Ir al acceso</a></p>';
    echo '</div></main>';
    hqs_page_foot();
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    hqs_csrf_check();
    $token = (string)($_POST['install_token'] ?? '');
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');
    $expectedHash = hqs_config()['install_token_hash'];

    if (!hash_equals($expectedHash, hash('sha256', $token))) {
        $error = 'El token de instalación no es correcto.';
    } elseif ($email !== hqs_config()['admin_email']) {
        $error = 'El correo debe ser ' . hqs_config()['admin_email'] . '.';
    } elseif (strlen($password) < 12) {
        $error = 'La contraseña debe tener al menos 12 caracteres.';
    } elseif ($password !== $confirm) {
        $error = 'Las contraseñas no coinciden.';
    } else {
        $record = [
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'created_at' => gmdate('c'),
        ];
        if (hqs_write_json('admin.json', $record)) {
            session_regenerate_id(true);
            $_SESSION['admin_email'] = $email;
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            header('Location: index.php?setup=done');
            exit;
        }
        $error = 'No se pudo guardar. Revisa que la carpeta data/ tenga permiso de escritura.';
    }
}

hqs_page_head('Crear contraseña de administración');
hqs_brand_header('Primera instalación');
echo '<main class="wrap"><div class="card login-box">';
echo '<h2>Crea tu contraseña</h2>';
echo '<p>Este paso es de un solo uso. Pega el token de instalación, confirma tu correo y crea la contraseña que usarás para entrar a tu admin. Nadie más debe verla.</p>';
if ($error !== '') {
    echo '<div class="error">' . hqs_e($error) . '</div>';
}
echo '<form method="post" autocomplete="off">';
echo hqs_csrf_field();
echo '<label for="install_token">Token de instalación</label>';
echo '<input id="install_token" name="install_token" type="password" required>';
echo '<label for="email">Correo administrador</label>';
echo '<input id="email" name="email" type="email" value="' . hqs_e(hqs_config()['admin_email']) . '" required>';
echo '<label for="password">Contraseña nueva (mínimo 12 caracteres)</label>';
echo '<input id="password" name="password" type="password" autocomplete="new-password" required>';
echo '<label for="password_confirm">Repite la contraseña</label>';
echo '<input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" required>';
echo '<button type="submit">Crear contraseña y entrar</button>';
echo '</form>';
echo '<p class="muted small">Al terminar, borra setup.php del servidor.</p>';
echo '</div></main>';
hqs_page_foot();
