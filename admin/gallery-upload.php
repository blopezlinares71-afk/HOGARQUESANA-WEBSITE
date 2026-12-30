<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
hqs_security_headers();
$profile = hqs_gallery_profile((string)($_SERVER['HTTP_X_GALLERY_PROFILE'] ?? ($_POST['profile'] ?? ($_GET['profile'] ?? 'mama'))));
$profileLabel = hqs_gallery_profiles()[$profile];
$token = (string)($_SERVER['HTTP_X_GALLERY_TOKEN'] ?? ($_POST['token'] ?? ($_GET['token'] ?? '')));
$valid = $token !== '' && hash_equals(hqs_gallery_token($profile), $token);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    if (!$valid) { http_response_code(403); echo json_encode(['ok'=>false,'error'=>'Enlace privado inválido.']); exit; }
    [$saved, $errors, $duplicates] = hqs_gallery_handle_uploads('enlace-privado', $profile);
    echo json_encode(['ok'=>count($saved)>0 || $duplicates>0,'saved'=>count($saved),'duplicates'=>$duplicates,'private'=>true,'profile'=>$profile,'errors'=>$errors], JSON_UNESCAPED_UNICODE);
    exit;
}
hqs_page_head('Galería · ' . $profileLabel);
echo '<main class="wrap"><div class="login-box card">';
echo '<p class="kicker">Hogar Que Sana · Privado</p><h2>' . hqs_e($profileLabel) . '</h2>';
if (!$valid) {
    echo '<p>Este enlace privado no es válido. Pide a Betty el enlace nuevo desde su panel.</p>';
} else {
    echo '<p>Elige las fotos o videos de los lentes Meta y se cargan solos en la galería privada.</p>';
    echo '<form id="gallery-upload-form" method="post" enctype="multipart/form-data">';
    echo '<input type="hidden" name="token" value="' . hqs_e($token) . '"><input type="hidden" name="profile" value="' . hqs_e($profile) . '">';
    echo '<label>Fotos o videos</label><input type="file" name="media[]" accept="image/*,video/mp4,video/quicktime,.heic,.heif" multiple required>';
    echo '<button type="submit">Subir a la galería</button></form>';
    echo '<p class="muted" id="gallery-upload-status"></p>';
}
echo '</div></main>';
echo '<script src="assets/gallery-upload.js?v=' . (is_file(__DIR__.'/assets/gallery-upload.js') ? filemtime(__DIR__.'/assets/gallery-upload.js') : '1') . '" defer></script>';
hqs_page_foot();
