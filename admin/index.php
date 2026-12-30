<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
hqs_require_login();

$section = (string)($_GET['section'] ?? 'dashboard');
if (!in_array($section, ['dashboard', 'products', 'settings'], true)) {
    $section = 'dashboard';
}
$notice = '';
$error = '';
if (isset($_GET['setup'])) {
    $notice = 'Contraseña creada. Por seguridad, borra setup.php del servidor ahora.';
}

function hqs_slug(string $text): string {
    $text = strtolower(trim($text));
    $text = strtr($text, ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n','ü'=>'u']);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'producto-' . bin2hex(random_bytes(3));
}

function hqs_handle_cover_upload(): array {
    // Devuelve [url, error]
    if (empty($_FILES['cover_file']) || ($_FILES['cover_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['', ''];
    }
    $file = $_FILES['cover_file'];
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['', 'La portada no se pudo subir.'];
    }
    if ((int)($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return ['', 'La portada supera 5 MB.'];
    }
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];
    $mime = '';
    if (function_exists('mime_content_type')) {
        $mime = (string)mime_content_type((string)$file['tmp_name']);
    }
    if (!isset($allowed[$mime])) {
        return ['', 'La portada debe ser JPG, PNG, WebP o GIF.'];
    }
    $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    $dest = hqs_config()['uploads_dir'] . '/' . $name;
    if (!is_dir(dirname($dest))) {
        mkdir(dirname($dest), 0755, true);
    }
    if (!move_uploaded_file((string)$file['tmp_name'], $dest)) {
        return ['', 'No se pudo guardar la portada. Revisa permisos de uploads/.'];
    }
    chmod($dest, 0644);
    return [hqs_config()['uploads_url'] . '/' . $name, ''];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    hqs_csrf_check();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save_product') {
        $products = hqs_products();
        $id = trim((string)($_POST['id'] ?? ''));
        $title = trim((string)($_POST['title'] ?? ''));
        $priceRaw = trim((string)($_POST['price'] ?? ''));
        $amazonUrl = trim((string)($_POST['amazon_url'] ?? ''));
        $coverUrl = trim((string)($_POST['cover_url'] ?? ''));

        if ($title === '') {
            $error = 'El título es obligatorio.';
        } elseif ($amazonUrl !== '' && !preg_match('#^https://([a-z0-9-]+\.)*amazon\.[a-z.]+/#i', $amazonUrl)
            && !preg_match('#^https://a\.co/#i', $amazonUrl)) {
            $error = 'El link debe ser de Amazon (amazon.com o a.co), o déjalo vacío si está pendiente.';
        } elseif ($coverUrl !== '' && !preg_match('#^https://#i', $coverUrl)
            && strpos($coverUrl, 'uploads/') !== 0
            && strpos($coverUrl, '/admin/uploads/') !== 0) {
            $error = 'La portada por URL debe empezar con https://.';
        } else {
            [$uploadedUrl, $uploadError] = hqs_handle_cover_upload();
            if ($uploadError !== '') {
                $error = $uploadError;
            } else {
                if ($uploadedUrl !== '') {
                    $coverUrl = '/admin/' . $uploadedUrl;
                }
                if ($id === '') {
                    $id = hqs_slug($title);
                    $base = $id;
                    $n = 2;
                    $ids = array_column($products, 'id');
                    while (in_array($id, $ids, true)) {
                        $id = $base . '-' . $n;
                        $n++;
                    }
                }
                $product = [
                    'id' => $id,
                    'title' => $title,
                    'description' => trim((string)($_POST['description'] ?? '')),
                    'price' => $priceRaw === '' ? null : (float)str_replace(',', '.', $priceRaw),
                    'amazon_url' => $amazonUrl,
                    'cover_url' => $coverUrl,
                    'format' => trim((string)($_POST['format'] ?? '')),
                    'order' => (int)($_POST['order'] ?? 0),
                    'active' => !empty($_POST['active']),
                ];
                $found = false;
                foreach ($products as $i => $existing) {
                    if (($existing['id'] ?? '') === $id) {
                        $products[$i] = $product;
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    $products[] = $product;
                }
                if (hqs_write_json('products.json', array_values($products))) {
                    $notice = 'Producto guardado: ' . $title;
                    $section = 'products';
                } else {
                    $error = 'No se pudo guardar. Revisa permisos de data/.';
                }
            }
        }
    } elseif ($action === 'delete_product') {
        $id = trim((string)($_POST['id'] ?? ''));
        $products = array_values(array_filter(hqs_products(), function ($p) use ($id) {
            return ($p['id'] ?? '') !== $id;
        }));
        if (hqs_write_json('products.json', $products)) {
            $notice = 'Producto borrado.';
        } else {
            $error = 'No se pudo borrar. Revisa permisos de data/.';
        }
        $section = 'products';
    } elseif ($action === 'toggle_product') {
        $id = trim((string)($_POST['id'] ?? ''));
        $products = hqs_products();
        foreach ($products as $i => $p) {
            if (($p['id'] ?? '') === $id) {
                $products[$i]['active'] = empty($p['active']);
                break;
            }
        }
        hqs_write_json('products.json', array_values($products));
        $notice = 'Estado del producto actualizado.';
        $section = 'products';
    } elseif ($action === 'save_settings') {
        $gaId = strtoupper(trim((string)($_POST['ga_measurement_id'] ?? '')));
        if ($gaId !== '' && !preg_match('/^(G|GTM)-[A-Z0-9]+$/', $gaId)) {
            $error = 'El código debe verse como G-XXXXXXXXXX o GTM-XXXXXXX, o déjalo vacío.';
        } elseif (hqs_write_json('settings.json', ['ga_measurement_id' => $gaId])) {
            $notice = $gaId === '' ? 'Google Analytics desactivado.' : 'Measurement ID guardado. analytics.js lo cargará en la página.';
        } else {
            $error = 'No se pudo guardar. Revisa permisos de data/.';
        }
        $section = 'settings';
    } elseif ($action === 'change_password') {
        $current = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['new_password_confirm'] ?? '');
        $record = hqs_admin_record();
        if ($record === null || !password_verify($current, (string)$record['password_hash'])) {
            $error = 'La contraseña actual no es correcta.';
        } elseif (strlen($new) < 12) {
            $error = 'La contraseña nueva debe tener al menos 12 caracteres.';
        } elseif ($new !== $confirm) {
            $error = 'Las contraseñas nuevas no coinciden.';
        } else {
            $record['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
            $record['updated_at'] = gmdate('c');
            if (hqs_write_json('admin.json', $record)) {
                session_regenerate_id(true);
                $notice = 'Contraseña cambiada.';
            } else {
                $error = 'No se pudo guardar. Revisa permisos de data/.';
            }
        }
        $section = 'settings';
    }
}

hqs_page_head('Panel de administración');
hqs_brand_header('Panel de administración');
echo '<main class="wrap">';
echo '<nav class="tabs">';
foreach (['dashboard' => 'Dashboard', 'products' => 'Productos', 'settings' => 'Ajustes'] as $key => $label) {
    echo '<a class="' . ($section === $key ? 'active' : '') . '" href="index.php?section=' . $key . '">' . $label . '</a>';
}
echo '<a class="logout" id="logout-link" href="login.php">Salir</a>';
echo '</nav>';
echo '<form id="logout-form" method="post" action="logout.php" style="display:none">' . hqs_csrf_field() . '</form>';

if ($notice !== '') {
    echo '<div class="notice">' . hqs_e($notice) . '</div>';
}
if ($error !== '') {
    echo '<div class="error">' . hqs_e($error) . '</div>';
}

if ($section === 'dashboard') {
    $events = hqs_events();
    $since = gmdate('Y-m-d', time() - 29 * 86400);
    $pageviews = 0;
    $clicks = 0;
    $visitors = [];
    $byDay = [];
    $byPage = [];
    $byProduct = [];
    $byDevice = [];
    $byCountry = [];
    $byReferrer = [];
    for ($i = 29; $i >= 0; $i--) {
        $byDay[gmdate('Y-m-d', time() - $i * 86400)] = 0;
    }
    foreach ($events as $event) {
        $date = (string)($event['date'] ?? '');
        if ($date < $since) {
            continue;
        }
        if (($event['type'] ?? '') === 'pageview') {
            $pageviews++;
            if (isset($byDay[$date])) {
                $byDay[$date]++;
            }
            $path = (string)($event['path'] ?? '/');
            $byPage[$path] = ($byPage[$path] ?? 0) + 1;
            if (!empty($event['visitor'])) {
                $visitors[(string)$event['visitor']] = true;
            }
            $device = (string)($event['device'] ?? 'Sin dato');
            $byDevice[$device] = ($byDevice[$device] ?? 0) + 1;
            $country = (string)($event['country'] ?? 'Sin dato');
            $byCountry[$country] = ($byCountry[$country] ?? 0) + 1;
            $ref = (string)($event['referrer_host'] ?? '');
            if ($ref !== '') {
                $byReferrer[$ref] = ($byReferrer[$ref] ?? 0) + 1;
            }
        } elseif (($event['type'] ?? '') === 'amazon_click') {
            $clicks++;
            $product = (string)($event['product'] ?? 'Sin nombre');
            if ($product === '') {
                $product = 'Sin nombre';
            }
            $byProduct[$product] = ($byProduct[$product] ?? 0) + 1;
        }
    }
    arsort($byPage);
    arsort($byProduct);
    arsort($byDevice);
    arsort($byCountry);
    arsort($byReferrer);

    echo '<p class="kicker">Últimos 30 días</p><h2>Quién entra a tu página</h2>';
    echo '<div class="grid">';
    echo '<div class="stat"><b>' . $pageviews . '</b><span>Visitas a páginas</span></div>';
    echo '<div class="stat"><b>' . count($visitors) . '</b><span>Visitantes aprox.</span></div>';
    echo '<div class="stat"><b>' . $clicks . '</b><span>Clics a Amazon</span></div>';
    echo '<div class="stat"><b>' . count(array_filter(hqs_products(), function ($p) { return !empty($p['active']); })) . '</b><span>Productos activos</span></div>';
    echo '</div>';

    $maxDay = max(1, max($byDay));
    echo '<h3>Visitas por día</h3><div class="card">';
    foreach ($byDay as $day => $count) {
        $pct = (int)round($count / $maxDay * 100);
        echo '<div class="bar-row"><span>' . hqs_e(substr($day, 5)) . '</span>';
        echo '<span class="bar-track"><span class="bar-fill" style="display:block;width:' . $pct . '%"></span></span>';
        echo '<span>' . $count . '</span></div>';
    }
    echo '</div>';

    $tables = [
        'Páginas más vistas' => $byPage,
        'Clics en Amazon por producto' => $byProduct,
        'Dispositivo' => $byDevice,
        'País (si el servidor lo provee)' => $byCountry,
        'De dónde vienen (referrers)' => $byReferrer,
    ];
    foreach ($tables as $title => $rows) {
        echo '<h3>' . hqs_e($title) . '</h3>';
        if (!$rows) {
            echo '<div class="card muted">Todavía sin datos. Cuando la página tenga el snippet de analytics y reciba visitas, aquí verás los números.</div>';
            continue;
        }
        echo '<table><tr><th>Detalle</th><th>Total</th></tr>';
        foreach (array_slice($rows, 0, 15, true) as $name => $count) {
            echo '<tr><td>' . hqs_e($name) . '</td><td>' . (int)$count . '</td></tr>';
        }
        echo '</table>';
    }
    echo '<p class="muted small">Privacidad: no se guarda la IP en claro; se guarda una huella con sal que cambia cada día. Sin cookies de terceros.</p>';
}

if ($section === 'products') {
    $products = hqs_products();
    $editId = (string)($_GET['edit'] ?? '');
    $editing = null;
    foreach ($products as $p) {
        if (($p['id'] ?? '') === $editId) {
            $editing = $p;
            break;
        }
    }
    echo '<p class="kicker">Tienda</p><h2>Administrador de productos</h2>';
    echo '<p class="muted">La tienda de la página lee los productos activos desde <strong>api/products.php</strong>. Link de Amazon vacío = pendiente, no se inventa ninguno.</p>';

    foreach ($products as $p) {
        echo '<div class="card"><div class="product-head">';
        if (!empty($p['cover_url'])) {
            echo '<img src="' . hqs_e($p['cover_url']) . '" alt="Portada de ' . hqs_e($p['title'] ?? '') . '">';
        }
        echo '<div>';
        echo '<span class="badge">' . (!empty($p['active']) ? 'Activo' : 'Oculto') . '</span> ';
        if (!empty($p['format'])) {
            echo '<span class="badge">' . hqs_e($p['format']) . '</span>';
        }
        echo '<h3 style="border:0;margin:10px 0 6px">' . hqs_e($p['title'] ?? '') . '</h3>';
        echo '<p class="muted">' . hqs_e($p['description'] ?? '') . '</p>';
        echo '<p class="small">Orden: ' . (int)($p['order'] ?? 0);
        if (isset($p['price']) && $p['price'] !== null && $p['price'] !== '') {
            echo ' · Precio: $' . hqs_e(number_format((float)$p['price'], 2));
        }
        echo '<br>Amazon: ' . (!empty($p['amazon_url'])
            ? '<a href="' . hqs_e($p['amazon_url']) . '" target="_blank" rel="noopener">' . hqs_e($p['amazon_url']) . '</a>'
            : '<strong>Pendiente de pegar</strong>');
        echo '</p>';
        echo '<p><a class="btn ghost" href="index.php?section=products&edit=' . urlencode((string)$p['id']) . '">Editar</a> ';
        echo '<form method="post" style="display:inline">' . hqs_csrf_field();
        echo '<input type="hidden" name="action" value="toggle_product">';
        echo '<input type="hidden" name="id" value="' . hqs_e($p['id']) . '">';
        echo '<button type="submit" class="ghost">' . (!empty($p['active']) ? 'Ocultar' : 'Activar') . '</button></form> ';
        echo '<form method="post" style="display:inline" data-confirm="¿Borrar este producto para siempre?">' . hqs_csrf_field();
        echo '<input type="hidden" name="action" value="delete_product">';
        echo '<input type="hidden" name="id" value="' . hqs_e($p['id']) . '">';
        echo '<button type="submit" class="danger">Borrar</button></form></p>';
        echo '</div></div></div>';
    }

    $form = $editing ?? ['id'=>'','title'=>'','description'=>'','price'=>'','amazon_url'=>'','cover_url'=>'','format'=>'','order'=>count($products)+1,'active'=>true];
    echo '<h3>' . ($editing ? 'Editar producto' : 'Agregar producto nuevo') . '</h3>';
    echo '<div class="card"><form method="post" enctype="multipart/form-data">';
    echo hqs_csrf_field();
    echo '<input type="hidden" name="action" value="save_product">';
    echo '<input type="hidden" name="id" value="' . hqs_e($form['id'] ?? '') . '">';
    echo '<label>Título</label><input type="text" name="title" required value="' . hqs_e($form['title'] ?? '') . '">';
    echo '<label>Descripción</label><textarea name="description">' . hqs_e($form['description'] ?? '') . '</textarea>';
    echo '<label>Precio en dólares (opcional)</label><input type="number" step="0.01" min="0" name="price" value="' . hqs_e($form['price'] ?? '') . '">';
    echo '<label>Link de Amazon (vacío = pendiente)</label><input type="url" name="amazon_url" placeholder="https://a.co/..." value="' . hqs_e($form['amazon_url'] ?? '') . '">';
    echo '<label>Formato o etiqueta</label><input type="text" name="format" placeholder="Kindle, Agenda, Papel" value="' . hqs_e($form['format'] ?? '') . '">';
    echo '<label>Orden en la tienda</label><input type="number" name="order" value="' . hqs_e($form['order'] ?? 0) . '">';
    echo '<label>Portada por URL https</label><input type="url" name="cover_url" value="' . hqs_e($form['cover_url'] ?? '') . '">';
    echo '<label>O sube la portada (JPG, PNG, WebP o GIF, máximo 5 MB)</label><input type="file" name="cover_file" accept="image/jpeg,image/png,image/webp,image/gif">';
    echo '<label><input type="checkbox" name="active" value="1"' . (!empty($form['active']) ? ' checked' : '') . '> Activo en la tienda</label>';
    echo '<button type="submit">Guardar producto</button>';
    if ($editing) {
        echo ' <a class="btn ghost" href="index.php?section=products">Cancelar edición</a>';
    }
    echo '</form></div>';
}

if ($section === 'settings') {
    $settings = hqs_settings();
    echo '<p class="kicker">Ajustes</p><h2>Cuenta y medición</h2>';
    echo '<div class="card">';
    echo '<p><strong>Correo administrador:</strong> ' . hqs_e(hqs_config()['admin_email']) . '</p>';
    echo '<p class="muted">Este correo es fijo por seguridad. Solo esta cuenta puede entrar.</p>';
    echo '</div>';

    echo '<h3>Google Analytics 4 (opcional)</h3><div class="card">';
    echo '<p>Si creas una propiedad de GA4 con tu correo y pegas aquí su Measurement ID, la página lo cargará junto al analytics propio. Sin ID, no se carga nada de Google.</p>';
    echo '<form method="post">' . hqs_csrf_field();
    echo '<input type="hidden" name="action" value="save_settings">';
    echo '<label>Measurement ID</label>';
    echo '<input type="text" name="ga_measurement_id" placeholder="G-XXXXXXXXXX o GTM-XXXXXXX" value="' . hqs_e($settings['ga_measurement_id'] ?? '') . '">';
    echo '<button type="submit">Guardar</button></form></div>';

    echo '<h3>Cambiar contraseña</h3><div class="card">';
    echo '<form method="post">' . hqs_csrf_field();
    echo '<input type="hidden" name="action" value="change_password">';
    echo '<label>Contraseña actual</label><input type="password" name="current_password" autocomplete="current-password" required>';
    echo '<label>Contraseña nueva (mínimo 12 caracteres)</label><input type="password" name="new_password" autocomplete="new-password" required>';
    echo '<label>Repite la contraseña nueva</label><input type="password" name="new_password_confirm" autocomplete="new-password" required>';
    echo '<button type="submit">Cambiar contraseña</button></form></div>';

    echo '<h3>Snippet para la página</h3><div class="card">';
    echo '<p>Pega esta línea antes de <strong>&lt;/body&gt;</strong> en la página publicada:</p>';
    echo '<p><code>&lt;script src="/admin/analytics.js" defer&gt;&lt;/script&gt;</code></p>';
    echo '<p class="muted">Y en cada botón de Amazon añade <code>data-product="Nombre del producto"</code> para saber qué producto recibe clics.</p>';
    echo '</div>';
}

echo '</main>';
echo '<script src="assets/admin.js" defer></script>';
echo '<footer>Hogar Que Sana · Panel privado · ' . hqs_e(hqs_config()['admin_email']) . '</footer>';
hqs_page_foot();
