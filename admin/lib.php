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

function hqs_absolute_cover_url(string $coverUrl): string {
    $coverUrl = trim($coverUrl);
    if ($coverUrl === '' || preg_match('#^https://#i', $coverUrl)) {
        return $coverUrl;
    }
    if (strpos($coverUrl, '/admin/uploads/') === 0) {
        return 'https://www.hogarquesana.com' . $coverUrl;
    }
    if (strpos($coverUrl, 'uploads/') === 0) {
        return 'https://www.hogarquesana.com/admin/' . $coverUrl;
    }
    if (strpos($coverUrl, '/') === 0) {
        return 'https://www.hogarquesana.com' . $coverUrl;
    }
    return $coverUrl;
}

function hqs_news_seed(): array {
    return [
        ['id'=>'lanzamiento-de-vuelta-a-mi','title'=>'Lanzamiento de «De vuelta a mí»','date'=>'2026-11-14',
         'summary'=>'El 14 de noviembre presentamos en vivo «De vuelta a mí», el libro de Betty López.',
         'body'=>'Una noche para celebrar el nacimiento de «De vuelta a mí» junto a la comunidad de Hogar Que Sana. Revive el lanzamiento completo en YouTube.',
         'image_url'=>'','link_url'=>'https://www.youtube.com/live/TFZ2ZbOwu1c?si=wOsMtPO0XKHEeMDL',
         'category'=>'Libro','order'=>1,'active'=>true],
        ['id'=>'capitulo-1-el-hombre-de-los-ojos-verdes','title'=>'Capítulo 1: El hombre de los ojos verdes','date'=>'',
         'summary'=>'Primer capítulo de la miniserie De Vuelta a Mí.',
         'body'=>'Comienza la miniserie De Vuelta a Mí con «El hombre de los ojos verdes». Míralo en el canal de Hogar Que Sana en YouTube.',
         'image_url'=>'','link_url'=>'https://www.youtube.com/watch?v=-s9D6rgmM0E',
         'category'=>'Miniserie','order'=>2,'active'=>true],
        ['id'=>'capitulo-2-un-amor-a-escondidas','title'=>'Capítulo 2: Un amor a escondidas','date'=>'',
         'summary'=>'Segundo capítulo de la miniserie De Vuelta a Mí.',
         'body'=>'La historia continúa con «Un amor a escondidas», segundo capítulo de la miniserie De Vuelta a Mí. Míralo en YouTube.',
         'image_url'=>'','link_url'=>'https://www.youtube.com/watch?v=HDAk9EtNqOY',
         'category'=>'Miniserie','order'=>3,'active'=>true],
    ];
}

function hqs_news(): array {
    $news = hqs_read_json('news.json', null);
    if (!is_array($news)) {
        $news = hqs_news_seed();
    }
    $clean = [];
    foreach ($news as $item) {
        if (is_array($item) && !empty($item['id']) && !empty($item['title'])) {
            $clean[] = $item;
        }
    }
    usort($clean, function ($a, $b) {
        $byOrder = ((int)($a['order'] ?? 0)) <=> ((int)($b['order'] ?? 0));
        return $byOrder !== 0 ? $byOrder : strcmp((string)($b['date'] ?? ''), (string)($a['date'] ?? ''));
    });
    return $clean;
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
    $cssV = is_file(__DIR__ . '/assets/admin.css') ? filemtime(__DIR__ . '/assets/admin.css') : '1';
    echo '<link rel="stylesheet" href="assets/admin.css?v=' . $cssV . '">';
    echo '<style>.nav-icon{width:21px!important;height:21px!important;flex:none}.mark{width:52px!important;height:52px!important;flex:none}.chart{width:100%;height:auto}svg{max-width:100%}</style>';
    echo '</head><body>';
}

function hqs_page_foot(): void {
    echo '</body></html>';
}

function hqs_brand_header(string $kicker): void {
    echo '<header class="masthead">';
    echo '<svg class="mark" width="52" height="52" viewBox="0 0 48 48" aria-hidden="true"><path d="M6 24 L24 8 L42 24" fill="none" stroke="currentColor" stroke-width="2"/><path d="M11 21 V41 H37 V21" fill="none" stroke="currentColor" stroke-width="2"/><path d="M24 35 C17 29 15 25 18 21 C21 18 24 20 24 23 C24 20 27 18 30 21 C33 25 31 29 24 35 Z" fill="none" stroke="currentColor" stroke-width="2"/></svg>';
    echo '<div><p class="kicker">' . hqs_e($kicker) . '</p><h1>Hogar Que Sana</h1></div>';
    echo '</header>';
}

function hqs_subscribers(): array {
    $subscribers = hqs_read_json('subscribers.json', []);
    if (!is_array($subscribers)) {
        return [];
    }
    $clean = [];
    foreach ($subscribers as $subscriber) {
        if (is_array($subscriber) && !empty($subscriber['email'])) {
            $clean[] = $subscriber;
        }
    }
    usort($clean, function ($a, $b) {
        return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
    });
    return $clean;
}

function hqs_newsletter_secret(): string {
    $config = hqs_config();
    if (!empty($config['newsletter_secret'])) {
        return (string)$config['newsletter_secret'];
    }
    // Compatibilidad con config.php anteriores a la newsletter.
    return hash('sha256', 'newsletter|' . (string)($config['analytics_salt'] ?? 'hogar-que-sana'));
}

function hqs_unsubscribe_token(array $subscriber): string {
    $id = (string)($subscriber['id'] ?? '');
    $email = strtolower(trim((string)($subscriber['email'] ?? '')));
    $signature = hash_hmac('sha256', $id . '|' . $email, hqs_newsletter_secret());
    return $id . '.' . $signature;
}

function hqs_unsubscribe_url(array $subscriber): string {
    return 'https://www.hogarquesana.com/admin/newsletter.php?action=unsubscribe&token='
        . urlencode(hqs_unsubscribe_token($subscriber));
}

function hqs_find_subscriber_by_token(string $token): ?array {
    $parts = explode('.', $token, 2);
    if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
        return null;
    }
    foreach (hqs_subscribers() as $subscriber) {
        if ((string)($subscriber['id'] ?? '') !== $parts[0]) {
            continue;
        }
        $expected = hqs_unsubscribe_token($subscriber);
        return hash_equals($expected, $token) ? $subscriber : null;
    }
    return null;
}

function hqs_subscribers_lock() {
    $path = hqs_data_path('.subscribers.lock');
    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $handle = fopen($path, 'c');
    if ($handle !== false) {
        flock($handle, LOCK_EX);
    }
    return $handle;
}

function hqs_subscribers_unlock($handle): void {
    if (is_resource($handle)) {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

// --- Importación de contactos newsletter -----------------------------------
// Devuelve [contactos [[name,email],...], inválidos, duplicadosEnArchivo]
function hqs_parse_contacts_text(string $text): array {
    $contacts = []; $invalid = 0; $seen = []; $dup = 0;
    $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') continue;
        if (!preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $line, $m)) {
            if (stripos($line,'correo')===false && stripos($line,'email')===false && stripos($line,'nombre')===false) $invalid++;
            continue;
        }
        $email = strtolower($m[0]);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $invalid++; continue; }
        if (isset($seen[$email])) { $dup++; continue; }
        $seen[$email] = true;
        $parts = str_getcsv($line);
        $name = '';
        foreach ($parts as $part) {
            $part = trim((string)$part);
            if ($part !== '' && stripos($part,'@')===false && stripos($part,'http')!==0 && !preg_match('/^\d{4}-\d{2}-\d{2}/',$part)) { $name = $part; break; }
        }
        $contacts[] = ['name'=>mb_substr($name,0,120), 'email'=>$email];
    }
    return [$contacts,$invalid,$dup];
}
function hqs_parse_contacts_xlsx(string $path): array {
    if (!class_exists('ZipArchive')) return [[],0,0];
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) return [[],0,0];
    $shared = [];
    $ss = $zip->getFromName('xl/sharedStrings.xml');
    if ($ss !== false) {
        $xml = @simplexml_load_string($ss);
        if ($xml) foreach ($xml->si as $si) { $t=''; foreach ($si->xpath('.//*[local-name()="t"]') as $n) $t.=(string)$n; $shared[]=$t; }
    }
    $text = '';
    for ($i=0;$i<$zip->numFiles;$i++) {
        $name = $zip->getNameIndex($i);
        if (!preg_match('#^xl/worksheets/sheet\d+\.xml$#',$name)) continue;
        $xml = @simplexml_load_string((string)$zip->getFromIndex($i));
        if (!$xml) continue;
        foreach ($xml->xpath('//*[local-name()="row"]') as $row) {
            $cells=[];
            foreach ($row->xpath('./*[local-name()="c"]') as $c) {
                $attrs=$c->attributes(); $v=(string)($c->v ?? '');
                if ((string)($attrs['t'] ?? '')==='s') $v=$shared[(int)$v] ?? '';
                elseif ((string)($attrs['t'] ?? '')==='inlineStr') { $v=''; foreach($c->xpath('.//*[local-name()="t"]') as $n)$v.=(string)$n; }
                $cells[]=str_replace([",","\n"],' ',$v);
            }
            $text .= implode(',', $cells)."\n";
        }
    }
    $zip->close();
    return hqs_parse_contacts_text($text);
}
function hqs_import_contacts(array $contacts, string $source): array {
    $lock = hqs_subscribers_lock();
    $subs = hqs_subscribers(); $existing=[];
    foreach ($subs as $s) $existing[strtolower(trim((string)($s['email']??'')))]=true;
    $added=0;$dup=0;
    foreach ($contacts as $c) {
        $email=strtolower(trim((string)($c['email']??'')));
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) continue;
        if (isset($existing[$email])) { $dup++; continue; }
        $existing[$email]=true;
        $subs[]=['id'=>bin2hex(random_bytes(8)),'name'=>mb_substr(trim((string)($c['name']??'')),0,120),'email'=>$email,'status'=>'active','source'=>$source,'consent_at'=>gmdate('c'),'created_at'=>gmdate('c'),'updated_at'=>gmdate('c')];
        $added++;
    }
    $ok = hqs_write_json('subscribers.json', array_values($subs));
    hqs_subscribers_unlock($lock);
    $active=0; foreach($subs as $s) if(($s['status']??'active')==='active')$active++;
    return ['ok'=>$ok,'added'=>$added,'duplicates'=>$dup,'total'=>count($subs),'active'=>$active];
}

// --- Galería privada de mamá (lentes Meta) --------------------------------
function hqs_gallery_dir(): string { return hqs_data_path('gallery'); }
function hqs_gallery_inbox_dir(): string { return hqs_data_path('gallery-inbox'); }
function hqs_gallery_ensure_dirs(): void {
    foreach ([hqs_gallery_dir(), hqs_gallery_inbox_dir()] as $dir) {
        if (!is_dir($dir)) { mkdir($dir, 0755, true); }
        $ht = $dir . '/.htaccess';
        if (!is_file($ht)) { file_put_contents($ht, "Require all denied\nOptions -Indexes\n"); chmod($ht, 0644); }
    }
}
function hqs_gallery_items(): array {
    $items = hqs_read_json('gallery.json', []);
    if (!is_array($items)) { return []; }
    $clean = [];
    foreach ($items as $item) { if (is_array($item) && !empty($item['id']) && !empty($item['file'])) { $clean[] = $item; } }
    usort($clean, function ($a, $b) { return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')); });
    return $clean;
}
function hqs_gallery_save(array $items): bool { return hqs_write_json('gallery.json', array_values($items)); }
function hqs_gallery_profiles(): array {
    return ['mama' => 'Lentes de mamá'];
}
function hqs_gallery_profile(string $profile): string {
    return array_key_exists($profile, hqs_gallery_profiles()) ? $profile : 'mama';
}
function hqs_gallery_token($profile = 'mama', bool $regenerate = false): string {
    if (is_bool($profile)) { $regenerate = $profile; $profile = 'mama'; }
    $profile = hqs_gallery_profile((string)$profile);
    $settings = hqs_read_json('gallery-settings.json', []);
    if (!is_array($settings)) { $settings = []; }
    if (!isset($settings['tokens']) || !is_array($settings['tokens'])) { $settings['tokens'] = []; }
    if (empty($settings['tokens']['mama']) && !empty($settings['upload_token'])) {
        $settings['tokens']['mama'] = $settings['upload_token'];
    }
    if ($regenerate || empty($settings['tokens'][$profile]) || !is_string($settings['tokens'][$profile])) {
        $settings['tokens'][$profile] = bin2hex(random_bytes(24));
        $settings['updated_at'] = gmdate('c');
        hqs_write_json('gallery-settings.json', $settings);
    }
    return (string)$settings['tokens'][$profile];
}
function hqs_gallery_last_upload(string $profile): string {
    $settings = hqs_read_json('gallery-settings.json', []);
    return is_array($settings) ? (string)($settings['last_upload'][$profile] ?? '') : '';
}
function hqs_gallery_mark_upload(string $profile): void {
    $settings = hqs_read_json('gallery-settings.json', []);
    if (!is_array($settings)) { $settings = []; }
    if (!isset($settings['last_upload']) || !is_array($settings['last_upload'])) { $settings['last_upload'] = []; }
    $settings['last_upload'][hqs_gallery_profile($profile)] = gmdate('c');
    hqs_write_json('gallery-settings.json', $settings);
}
function hqs_gallery_allowed(): array {
    return [
        'image/jpeg' => ['jpg', 'image', 25], 'image/png' => ['png', 'image', 25],
        'image/webp' => ['webp', 'image', 25], 'image/heic' => ['heic', 'image', 25],
        'image/heif' => ['heif', 'image', 25],
        'video/mp4' => ['mp4', 'video', 100], 'video/quicktime' => ['mov', 'video', 100],
    ];
}
function hqs_gallery_mime(string $path, string $originalName): string {
    $mime = '';
    if (function_exists('mime_content_type')) { $mime = (string)mime_content_type($path); }
    if ($mime === 'application/octet-stream' || $mime === '') {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $byExt = ['heic'=>'image/heic','heif'=>'image/heif','mov'=>'video/quicktime','mp4'=>'video/mp4'];
        $mime = $byExt[$ext] ?? $mime;
    }
    return $mime;
}
// Guarda un archivo ya en disco (subido o en inbox). Devuelve [item|null, error]
function hqs_gallery_store_file(string $tmpPath, string $originalName, int $size, string $source, bool $isUpload, string $profile = 'mama'): array {
    hqs_gallery_ensure_dirs();
    $allowed = hqs_gallery_allowed();
    $mime = hqs_gallery_mime($tmpPath, $originalName);
    if (!isset($allowed[$mime])) { return [null, 'Formato no aceptado: ' . $originalName . ' (usa JPG, PNG, WebP, HEIC, MP4 o MOV).', false]; }
    [$ext, $kind, $maxMb] = $allowed[$mime];
    if ($size > $maxMb * 1024 * 1024) { return [null, $originalName . ' supera ' . $maxMb . ' MB.', false]; }
    if ($kind === 'image' && !in_array($ext, ['heic','heif'], true) && @getimagesize($tmpPath) === false) {
        return [null, $originalName . ' no es una imagen válida.', false];
    }
    $hash = hash_file('sha256', $tmpPath);
    if ($hash !== false) {
        foreach (hqs_gallery_items() as $existing) {
            if (hqs_gallery_profile((string)($existing['profile'] ?? 'mama')) !== hqs_gallery_profile($profile)) { continue; }
            $existingHash = (string)($existing['sha256'] ?? '');
            if ($existingHash === '') {
                $existingPath = hqs_gallery_dir() . '/' . basename((string)($existing['file'] ?? ''));
                if (is_file($existingPath)) { $existingHash = (string)hash_file('sha256', $existingPath); }
            }
            if ($existingHash !== '' && hash_equals($existingHash, $hash)) {
                if (!$isUpload) { @unlink($tmpPath); }
                return [null, '', true];
            }
        }
    }
    $id = bin2hex(random_bytes(10));
    $file = $id . '.' . $ext;
    $dest = hqs_gallery_dir() . '/' . $file;
    $ok = $isUpload ? move_uploaded_file($tmpPath, $dest) : rename($tmpPath, $dest);
    if (!$ok) { return [null, 'No se pudo guardar ' . $originalName . '.', false]; }
    chmod($dest, 0640);
    $title = trim(pathinfo($originalName, PATHINFO_FILENAME));
    $item = ['id'=>$id,'file'=>$file,'title'=>$title !== '' ? mb_substr($title,0,120) : 'Foto de mamá',
        'kind'=>$kind,'mime'=>$mime,'size'=>$size,'source'=>$source,'profile'=>hqs_gallery_profile($profile),'hidden'=>false,'public'=>false,
        'created_at'=>gmdate('c'),'original_name'=>mb_substr($originalName,0,160),'sha256'=>$hash ?: ''];
    return [$item, '', false];
}
// Procesa $_FILES['media'] (uno o varios; acepta media y media[]). Devuelve [guardados, errores[], duplicados]
function hqs_gallery_handle_uploads(string $source, string $profile = 'mama'): array {
    $saved = []; $errors = []; $duplicates = 0;
    if (empty($_FILES['media']) || !isset($_FILES['media']['name'])) { return [$saved, ['No llegó ningún archivo.'], 0]; }
    $names = is_array($_FILES['media']['name']) ? $_FILES['media']['name'] : [$_FILES['media']['name']];
    $count = count($names);
    $batchHashes = [];
    for ($i = 0; $i < $count; $i++) {
        $get = function ($key) use ($i) {
            $v = $_FILES['media'][$key] ?? null;
            return is_array($v) ? ($v[$i] ?? null) : $v;
        };
        $err = (int)($get('error') ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) { continue; }
        $name = (string)($get('name') ?? 'archivo');
        if ($err !== UPLOAD_ERR_OK) { $errors[] = $name . ' no se pudo subir (código ' . $err . ').'; continue; }
        $tmp = (string)$get('tmp_name');
        $hash = is_file($tmp) ? hash_file('sha256', $tmp) : false;
        if ($hash !== false && isset($batchHashes[$hash])) { $duplicates++; continue; }
        if ($hash !== false) { $batchHashes[$hash] = true; }
        [$item, $error, $isDuplicate] = hqs_gallery_store_file($tmp, $name, (int)($get('size') ?? 0), $source, true, $profile);
        if ($item) { $saved[] = $item; } elseif ($isDuplicate) { $duplicates++; } else { $errors[] = $error; }
    }
    if ($saved) {
        $items = hqs_gallery_items();
        foreach ($saved as $item) { $items[] = $item; }
        if (!hqs_gallery_save($items)) { $errors[] = 'No se pudo guardar el índice de la galería.'; }
    }
    if ($saved || $duplicates) { hqs_gallery_mark_upload($profile); }
    return [$saved, $errors, $duplicates];
}
// Importa lo que haya en la carpeta vigilada data/gallery-inbox/
function hqs_gallery_import_inbox(): int {
    hqs_gallery_ensure_dirs();
    $files = glob(hqs_gallery_inbox_dir() . '/*') ?: [];
    $saved = [];
    foreach ($files as $path) {
        if (!is_file($path) || basename($path) === '.htaccess') { continue; }
        [$item, $error, $isDuplicate] = hqs_gallery_store_file($path, basename($path), (int)filesize($path), 'carpeta-importacion', false);
        if ($item) { $saved[] = $item; }
    }
    if ($saved) {
        $items = hqs_gallery_items();
        foreach ($saved as $item) { $items[] = $item; }
        hqs_gallery_save($items);
    }
    return count($saved);
}
