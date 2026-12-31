<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
require __DIR__ . '/mail.php';
hqs_require_login();

$section = (string)($_GET['section'] ?? 'dashboard');
if (!in_array($section, ['dashboard', 'analytics', 'products', 'news', 'newsletter', 'templates', 'gallery', 'manual', 'settings'], true)) {
    $section = 'dashboard';
}
// Panel Newsletter unificado: suscriptoras, plantillas/marcos, envíos y Resend.
// La antigua sección «templates» sigue funcionando como alias.
$view = (string)($_GET['view'] ?? '');
if ($section === 'templates') {
    $section = 'newsletter';
    if ($view === '') {
        $view = 'plantillas';
    }
}
if (!in_array($view, ['suscriptoras', 'plantillas', 'envios', 'resend'], true)) {
    $view = 'suscriptoras';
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


function hqs_icon(string $name): string {
    $paths = [
        'resumen' => '<rect x="5" y="5" width="14" height="14"/><path d="M5 12h14M12 5v14"/>',
        'analytics' => '<path d="M5 19V5M5 19h14"/><path d="M8 16v-5M12 16V8M16 16v-8"/>',
        'productos' => '<path d="M6 8h12l-1 11H7L6 8Z"/><path d="M9 8a3 3 0 0 1 6 0"/>',
        'noticias' => '<path d="M5 5h14v14H5z"/><path d="M8 9h8M8 13h8M8 17h5"/>',
        'newsletter' => '<rect x="4" y="6" width="16" height="12"/><path d="m4 7 8 6 8-6"/>',
        'ajustes' => '<circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1"/>',
        'salir' => '<path d="M9 5H5v14h4M14 8l4 4-4 4M18 12H9"/>',
        'sitio' => '<path d="M5 19 19 5M9 5h10v10"/>',
        'carta' => '<path d="M5 4h14v16H5z"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'mas' => '<path d="M12 5v14M5 12h14"/>',
        'galeria' => '<rect x="4" y="5" width="16" height="14"/><circle cx="9" cy="10" r="2"/><path d="m4 17 5-4 4 3 3-2 4 3"/>',
        'manual' => '<path d="M12 6c-2-1.5-5-2-8-2v14c3 0 6 .5 8 2 2-1.5 5-2 8-2V4c-3 0-6 .5-8 2Z"/><path d="M12 6v14"/>',
    ];
    $path = $paths[$name] ?? $paths['resumen'];
    return '<svg class="nav-icon" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">' . $path . '</svg>';
}

function hqs_chart_svg(array $byDay): string {
    $values = array_values($byDay);
    $labels = array_keys($byDay);
    $max = max(1, max($values));
    $w = 720; $h = 220; $padL = 34; $padB = 28; $padT = 14;
    $plotW = $w - $padL - 12; $plotH = $h - $padB - $padT;
    $n = max(1, count($values));
    $step = $plotW / $n;
    $barW = max(3, $step * 0.62);
    $points = [];
    $bars = '';
    foreach ($values as $i => $value) {
        $x = $padL + $i * $step + ($step - $barW) / 2;
        $bh = $plotH * ($value / $max);
        $y = $padT + $plotH - $bh;
        $bars .= '<rect x="' . round($x, 1) . '" y="' . round($y, 1) . '" width="' . round($barW, 1)
            . '" height="' . round(max(1, $bh), 1) . '" fill="#aebfa3"><title>'
            . hqs_e($labels[$i]) . ': ' . (int)$value . ' visitas</title></rect>';
        $points[] = round($padL + $i * $step + $step / 2, 1) . ',' . round($y, 1);
    }
    $grid = '';
    foreach ([0, 0.5, 1] as $frac) {
        $y = $padT + $plotH * (1 - $frac);
        $grid .= '<line x1="' . $padL . '" y1="' . round($y, 1) . '" x2="' . ($w - 12) . '" y2="' . round($y, 1)
            . '" stroke="#d9cdb4" stroke-width="1"/><text x="2" y="' . round($y + 4, 1)
            . '" font-family="Arial" font-size="11" fill="#6f675a">' . (int)round($max * $frac) . '</text>';
    }
    $first = hqs_e(substr((string)($labels[0] ?? ''), 5));
    $last = hqs_e(substr((string)end($labels), 5));
    return '<svg class="chart" width="720" height="220" style="width:100%;height:auto;max-width:720px" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="Gráfica de visitas de los últimos 30 días">'
        . $grid . $bars
        . '<polyline fill="none" stroke="#6e2434" stroke-width="2.5" points="' . implode(' ', $points) . '"/>'
        . '<text x="' . $padL . '" y="' . ($h - 6) . '" font-family="Arial" font-size="11" fill="#6f675a">' . $first . '</text>'
        . '<text x="' . ($w - 48) . '" y="' . ($h - 6) . '" font-family="Arial" font-size="11" fill="#6f675a">' . $last . '</text></svg>';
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
    $size = @getimagesize((string)$file['tmp_name']);
    if ($size === false || ($size[0] ?? 0) < 1 || ($size[1] ?? 0) < 1) {
        return ['', 'El archivo no es una imagen válida.'];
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


function hqs_create_news_template(array $item): array {
    // Crea o actualiza el borrador de newsletter de una noticia. No envía nada.
    $templates = hqs_templates();
    $draftId = 'noticia-' . (string)$item['id'];
    $blocks = [
        ['type' => 'paragraph', 'text' => 'Hola, {{nombre}}. Tenemos una noticia en Hogar Que Sana.'],
        ['type' => 'paragraph', 'text' => (string)($item['summary'] ?? '')],
    ];
    if (trim((string)($item['body'] ?? '')) !== '') {
        $blocks[] = ['type' => 'paragraph', 'text' => (string)$item['body']];
    }
    if (!empty($item['link_url'])) {
        $blocks[] = ['type' => 'button', 'text' => 'Ver la noticia', 'url' => (string)$item['link_url']];
    }
    $productUrl = trim((string)($item['product_url'] ?? ''));
    $productName = '';
    if (!empty($item['product_id'])) {
        foreach (hqs_products() as $prod) {
            if (($prod['id'] ?? '') === (string)$item['product_id']) {
                $productName = (string)($prod['title'] ?? '');
                if ($productUrl === '') { $productUrl = (string)($prod['amazon_url'] ?? ''); }
                break;
            }
        }
    }
    if ($productUrl !== '') {
        $blocks[] = ['type' => 'button', 'text' => $productName !== '' ? 'Ver producto: ' . $productName : 'Ver producto', 'url' => $productUrl];
    }
    $template = [
        'id' => $draftId,
        'name' => 'Noticia: ' . (string)$item['title'],
        'subject' => (string)$item['title'],
        'preheader' => (string)($item['summary'] ?? ''),
        'title' => (string)$item['title'],
        'frame' => !empty($item['image_url']) ? 'portada-revista' : 'carta-clasica',
        'hero_url' => hqs_absolute_cover_url((string)($item['image_url'] ?? '')),
        'hero_alt' => (string)$item['title'],
        'blocks' => $blocks,
        'updated_at' => gmdate('c'),
        'source_news_id' => (string)$item['id'],
        'is_news_draft' => true,
    ];
    $found = false;
    foreach ($templates as $i => $existing) {
        if (($existing['id'] ?? '') === $draftId || (($existing['source_news_id'] ?? '') === (string)$item['id'] && !empty($existing['is_news_draft']))) {
            $template['id'] = (string)$existing['id'];
            $templates[$i] = $template;
            $found = true;
            break;
        }
    }
    if (!$found) { $templates[] = $template; }
    return [hqs_write_json('templates.json', array_values($templates)), $template['id']];
}


function hqs_send_news_newsletter(array $item, string $templateId): array {
    // Devuelve [notice, error]. Archiva la campaña; nunca envía sin Resend.
    $template = hqs_find_template($templateId);
    if ($template === null) { return ['', 'No se encontró el borrador newsletter de la noticia.']; }
    $settings = hqs_resend_settings();
    if (trim((string)$settings['api_key']) === '') {
        return ['Resend no está configurado: el artículo quedó como borrador listo en Plantillas, sin enviar. Pega tu API key en Newsletter, Ajustes Resend, y envíalo desde Plantillas.', ''];
    }
    $active = array_values(array_filter(hqs_subscribers(), function ($sub) {
        return (($sub['status'] ?? 'active') === 'active') && filter_var((string)($sub['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    }));
    if ($active === []) { return ['No hay suscriptoras activas: el artículo quedó como borrador en Plantillas, sin enviar.', '']; }
    $sent = 0; $failed = 0; $firstError = ''; $recipients = [];
    foreach ($active as $sub) {
        $unsub = hqs_unsubscribe_url($sub);
        $name = (string)($sub['name'] ?? '');
        [$ok, $sendError] = hqs_resend_send($settings, (string)$sub['email'],
            hqs_personalize((string)$template['subject'], $name, $unsub),
            hqs_render_email($template, $name, $unsub),
            hqs_render_email_text($template, $name, $unsub), $unsub);
        if ($ok) { $sent++; } else { $failed++; if ($firstError === '') { $firstError = $sendError; } }
        $recipients[] = ['name'=>$name,'email'=>(string)$sub['email'],'status'=>$ok?'sent':'failed','error'=>$ok?'':$sendError];
        usleep(600000);
    }
    $frame = hqs_frame($template);
    $previewUnsub = 'https://www.hogarquesana.com/admin/newsletter.php?action=unsubscribe&token=<redacted>';
    hqs_log_campaign([
        'id' => 'envio-' . gmdate('YmdHis') . '-' . bin2hex(random_bytes(3)),
        'date' => gmdate('c'), 'type' => 'news', 'source_news_id' => (string)$item['id'],
        'template_id' => (string)$template['id'], 'template' => (string)$template['name'],
        'frame' => $frame['id'], 'frame_name' => $frame['name'],
        'subject' => (string)$template['subject'],
        'total' => count($active), 'sent' => $sent, 'failed' => $failed,
        'html' => hqs_render_email($template, 'Betty', $previewUnsub),
        'text' => hqs_render_email_text($template, 'Betty', $previewUnsub),
        'recipients' => $recipients,
    ]);
    if ($failed === 0) { return ['Noticia enviada automáticamente a ' . $sent . ' suscriptoras activas y archivada en Envíos.', '']; }
    return ['', 'Envío automático: enviados ' . $sent . ', fallos ' . $failed . '. ' . $firstError];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    hqs_csrf_check();
    $action = (string)($_POST['action'] ?? '');


    if ($action === 'upload_gallery' || $action === 'delete_gallery' || $action === 'toggle_gallery'
        || $action === 'rename_gallery' || $action === 'toggle_gallery_public' || $action === 'regenerate_gallery_token') {
        $section = 'gallery';
        if ($action === 'upload_gallery') {
            [$saved, $errors, $duplicates] = hqs_gallery_handle_uploads('panel', hqs_gallery_profile((string)($_POST['profile'] ?? 'mama')));
            if ($saved || $duplicates) { $notice = count($saved) . ' archivo(s) nuevos guardados en la galería privada de mamá' . ($duplicates ? '; ' . $duplicates . ' ya existían y no se duplicaron' : '') . '.'; }
            if ($errors) { $error = implode(' ', $errors); }
        } elseif ($action === 'regenerate_gallery_token') {
            hqs_gallery_token(hqs_gallery_profile((string)($_POST['profile'] ?? 'mama')), true);
            $notice = 'Enlace privado nuevo creado. El enlace anterior ya no funciona.';
        } else {
            $id = trim((string)($_POST['id'] ?? ''));
            $items = hqs_gallery_items();
            foreach ($items as $i => $item) {
                if ((string)$item['id'] !== $id) { continue; }
                if ($action === 'delete_gallery') {
                    $path = hqs_gallery_dir() . '/' . basename((string)$item['file']);
                    if (is_file($path)) { unlink($path); }
                    unset($items[$i]);
                    $notice = 'Archivo borrado de la galería.';
                } elseif ($action === 'toggle_gallery_public') {
                    $items[$i]['public'] = empty($item['public']);
                    $notice = !empty($items[$i]['public'])
                        ? 'Archivo público: ya se muestra en Galerías de la página web.'
                        : 'Archivo privado otra vez: ya no se muestra en la página.';
                } elseif ($action === 'toggle_gallery') {
                    $items[$i]['hidden'] = empty($item['hidden']);
                    $notice = !empty($items[$i]['hidden']) ? 'Archivo oculto en la galería.' : 'Archivo visible otra vez.';
                } else {
                    $items[$i]['title'] = mb_substr(trim((string)($_POST['title'] ?? '')), 0, 120);
                    $notice = 'Título guardado.';
                }
                break;
            }
            hqs_gallery_save(array_values($items));
        }
    } elseif ($action === 'save_product') {
        $products = hqs_products();
        $id = trim((string)($_POST['id'] ?? ''));
        $title = trim((string)($_POST['title'] ?? ''));
        $priceRaw = trim((string)($_POST['price'] ?? ''));
        $amazonUrl = trim((string)($_POST['amazon_url'] ?? ''));
        $coverUrl = trim((string)($_POST['cover_url'] ?? ''));

        if ($title === '') {
            $error = 'El título es obligatorio.';
        } elseif ($priceRaw !== '' && (!is_numeric(str_replace(',', '.', $priceRaw)) || (float)str_replace(',', '.', $priceRaw) < 0)) {
            $error = 'El precio debe ser un número de 0 en adelante, o déjalo vacío.';
        } elseif ($amazonUrl !== '' && !preg_match('#^https://([a-z0-9-]+\.)*amazon\.[a-z.]+/#i', $amazonUrl)
            && !preg_match('#^https://a\.co/#i', $amazonUrl)) {
            $error = 'El link debe ser de Amazon (amazon.com o a.co), o déjalo vacío si está pendiente.';
        } elseif ($coverUrl !== '' && !preg_match('#^https://#i', $coverUrl)
            && strpos($coverUrl, 'uploads/') !== 0
            && strpos($coverUrl, '/admin/uploads/') !== 0
            && strpos($coverUrl, '/assets/') !== 0) {
            $error = 'La portada por URL debe empezar con https://.';
        } else {
            [$uploadedUrl, $uploadError] = hqs_handle_cover_upload();
            if ($uploadError !== '') {
                $error = $uploadError;
            } else {
                if ($uploadedUrl !== '') {
                    $coverUrl = '/admin/' . $uploadedUrl;
                } elseif (!empty($_POST['remove_cover'])) {
                    $coverUrl = '';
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
                $existingProduct = [];
                foreach ($products as $existing) {
                    if (($existing['id'] ?? '') === $id) { $existingProduct = $existing; break; }
                }
                $num = function ($key) {
                    $raw = trim((string)($_POST[$key] ?? ''));
                    return $raw === '' ? null : (float)str_replace(',', '.', $raw);
                };
                $url = function ($key) use ($existingProduct) {
                    $raw = trim((string)($_POST[$key] ?? ''));
                    if ($raw === '') { return ''; }
                    return preg_match('#^https://#i', $raw) || strpos($raw, '/assets/') === 0 ? $raw : (string)($existingProduct[$key] ?? '');
                };
                /* Una sola base de datos: se conservan todos los campos del
                   producto y se actualizan los del formulario. */
                $product = array_merge($existingProduct, [
                    'id' => $id,
                    'title' => $title,
                    'description' => trim((string)($_POST['description'] ?? '')),
                    'price' => $priceRaw === '' ? null : (float)str_replace(',', '.', $priceRaw),
                    'regular_price' => $num('regular_price'),
                    'amazon_url' => $amazonUrl,
                    'kindle_url' => $url('kindle_url'),
                    'kindle_price' => $num('kindle_price'),
                    'stripe_url' => $url('stripe_url'),
                    'pdf_url' => $url('pdf_url'),
                    'pdf_text' => trim((string)($_POST['pdf_text'] ?? '')),
                    'cover_url' => $coverUrl,
                    'format' => trim((string)($_POST['format'] ?? '')),
                    'category' => trim((string)($_POST['category'] ?? 'libros')) ?: 'libros',
                    'label' => trim((string)($_POST['label'] ?? '')),
                    'note' => trim((string)($_POST['note'] ?? '')),
                    'status_note' => trim((string)($_POST['status_note'] ?? '')),
                    'icon' => trim((string)($_POST['icon'] ?? 'i-libro')) ?: 'i-libro',
                    'featured' => !empty($_POST['featured']),
                    'free' => !empty($_POST['free']),
                    'coming_soon' => !empty($_POST['coming_soon']),
                    'order' => (int)($_POST['order'] ?? 0),
                    'active' => !empty($_POST['active']),
                ]);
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
    } elseif ($action === 'save_news') {
        $news = hqs_news();
        $id = trim((string)($_POST['id'] ?? ''));
        $title = trim((string)($_POST['title'] ?? ''));
        $date = trim((string)($_POST['date'] ?? ''));
        $linkUrl = trim((string)($_POST['link_url'] ?? ''));
        $imageUrl = trim((string)($_POST['cover_url'] ?? ''));
        $productUrl = trim((string)($_POST['product_url'] ?? ''));
        if ($title === '') {
            $error = 'El título de la noticia es obligatorio.';
        } elseif ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $error = 'La fecha debe verse como 2026-11-14, o déjala vacía.';
        } elseif ($linkUrl !== '' && !preg_match('#^https://#i', $linkUrl)) {
            $error = 'El enlace debe empezar con https://, o déjalo vacío.';
        } elseif ($productUrl !== '' && !preg_match('#^https://#i', $productUrl)) {
            $error = 'El enlace de producto debe empezar con https://, o déjalo vacío.';
        } elseif ($imageUrl !== '' && !preg_match('#^https://#i', $imageUrl)
            && strpos($imageUrl, 'uploads/') !== 0 && strpos($imageUrl, '/admin/uploads/') !== 0) {
            $error = 'La imagen por URL debe empezar con https://.';
        } else {
            [$uploadedUrl, $uploadError] = hqs_handle_cover_upload();
            if ($uploadError !== '') {
                $error = $uploadError;
            } else {
                if ($uploadedUrl !== '') { $imageUrl = '/admin/' . $uploadedUrl; }
                elseif (!empty($_POST['remove_cover'])) { $imageUrl = ''; }
                if ($id === '') {
                    $id = hqs_slug($title); $baseId = $id; $n = 2;
                    $ids = array_column($news, 'id');
                    while (in_array($id, $ids, true)) { $id = $baseId . '-' . $n; $n++; }
                }
                $previous = null;
                foreach ($news as $existingNews) { if (($existingNews['id'] ?? '') === $id) { $previous = $existingNews; break; } }
                $item = ['id'=>$id,'title'=>$title,'date'=>$date,
                    'summary'=>trim((string)($_POST['summary'] ?? '')),
                    'body'=>trim((string)($_POST['body'] ?? '')),
                    'image_url'=>$imageUrl,'link_url'=>$linkUrl,
                    'category'=>trim((string)($_POST['category'] ?? '')),
                    'order'=>(int)($_POST['order'] ?? 0),'active'=>!empty($_POST['active']),
                    'product_id'=>trim((string)($_POST['product_id'] ?? '')),'product_url'=>$productUrl,
                    'newsletter_sent_at'=>(string)($previous['newsletter_sent_at'] ?? ''),
                    'newsletter_sent_hash'=>(string)($previous['newsletter_sent_hash'] ?? '')];
                $found = false;
                foreach ($news as $i => $existing) {
                    if (($existing['id'] ?? '') === $id) { $news[$i] = $item; $found = true; break; }
                }
                if (!$found) { $news[] = $item; }
                if (hqs_write_json('news.json', array_values($news))) {
                    $notice = 'Noticia guardada: ' . $title;
                    if (!empty($item['active'])) {
                        [$draftOk, $draftId] = hqs_create_news_template($item);
                        $notice .= $draftOk
                            ? ' Artículo newsletter creado como borrador en Plantillas.'
                            : ' No se pudo crear el borrador newsletter.';
                        if ($draftOk && !empty($_POST['auto_send'])) {
                            $sendHash = hash('sha256', $item['title'] . '|' . $item['summary'] . '|' . $item['link_url']);
                            if (($item['newsletter_sent_hash'] ?? '') === $sendHash && !empty($item['newsletter_sent_at'])) {
                                $notice .= ' Ya se había enviado esta misma noticia; no se envió duplicado.';
                            } else {
                                [$sendNotice, $sendError] = hqs_send_news_newsletter($item, $draftId);
                                if ($sendNotice !== '') { $notice .= ' ' . $sendNotice; }
                                if ($sendError !== '') { $error = $sendError; }
                                if (strpos($sendNotice, 'enviada automáticamente') !== false) {
                                    foreach ($news as $ni => $nn) {
                                        if (($nn['id'] ?? '') === $id) {
                                            $news[$ni]['newsletter_sent_at'] = gmdate('c');
                                            $news[$ni]['newsletter_sent_hash'] = $sendHash;
                                        }
                                    }
                                    hqs_write_json('news.json', array_values($news));
                                }
                            }
                        } elseif ($draftOk) {
                            $notice .= ' Sin enviar: márcalo automático o envíalo desde Plantillas.';
                        }
                    }
                } else { $error = 'No se pudo guardar. Revisa permisos de data/.'; }
            }
        }
        $section = 'news';
    } elseif ($action === 'delete_news' || $action === 'toggle_news' || $action === 'create_news_template') {
        $id = trim((string)($_POST['id'] ?? ''));
        $news = hqs_news();
        if ($action === 'delete_news') {
            $news = array_values(array_filter($news, function ($n) use ($id) { return ($n['id'] ?? '') !== $id; }));
            $notice = hqs_write_json('news.json', $news) ? 'Noticia borrada.' : '';
            if ($notice === '') { $error = 'No se pudo borrar. Revisa permisos de data/.'; }
        } elseif ($action === 'toggle_news') {
            foreach ($news as $i => $n) {
                if (($n['id'] ?? '') === $id) {
                    $news[$i]['active'] = empty($n['active']);
                    if (!empty($news[$i]['active'])) { hqs_create_news_template($news[$i]); }
                    break;
                }
            }
            hqs_write_json('news.json', array_values($news));
            $notice = 'Estado de la noticia actualizado.';
        } else {
            foreach ($news as $n) {
                if (($n['id'] ?? '') === $id) {
                    [$draftOk, $draftId] = hqs_create_news_template($n);
                    $notice = $draftOk ? 'Artículo newsletter creado como borrador en Plantillas. Revísalo y envíalo cuando quieras.' : '';
                    if (!$draftOk) { $error = 'No se pudo crear el borrador newsletter.'; }
                    break;
                }
            }
        }
        $section = 'news';
    } elseif ($action === 'toggle_subscriber' || $action === 'delete_subscriber') {
        $id = trim((string)($_POST['id'] ?? ''));
        $lock = hqs_subscribers_lock();
        $subscribers = hqs_subscribers();
        if ($action === 'delete_subscriber') {
            $subscribers = array_values(array_filter($subscribers, function ($sub) use ($id) {
                return (string)($sub['id'] ?? '') !== $id;
            }));
            $notice = 'Suscriptor borrado.';
        } else {
            foreach ($subscribers as $i => $sub) {
                if ((string)($sub['id'] ?? '') === $id) {
                    $subscribers[$i]['status'] = (($sub['status'] ?? 'active') === 'active') ? 'inactive' : 'active';
                    $subscribers[$i]['updated_at'] = gmdate('c');
                    break;
                }
            }
            $notice = 'Estado del suscriptor actualizado.';
        }
        if (!hqs_write_json('subscribers.json', array_values($subscribers))) {
            $error = 'No se pudo guardar. Revisa permisos de data/.';
            $notice = '';
        }
        hqs_subscribers_unlock($lock);
        $section = 'newsletter';
        $view = 'suscriptoras';
    } elseif ($action === 'import_preview' || $action === 'import_confirm') {
        if ($action === 'import_preview') {
            $contacts=[];$invalid=0;$dupFile=0;
            if (!empty($_FILES['import_file']['tmp_name']) && is_uploaded_file($_FILES['import_file']['tmp_name'])) {
                $ext=strtolower(pathinfo((string)($_FILES['import_file']['name']??''),PATHINFO_EXTENSION));
                if ((int)($_FILES['import_file']['size']??0) > 5*1024*1024) { $error='El archivo supera 5 MB.'; }
                elseif ($ext==='xlsx') { [$contacts,$invalid,$dupFile]=hqs_parse_contacts_xlsx((string)$_FILES['import_file']['tmp_name']); }
                elseif (in_array($ext,['csv','txt'],true)) { [$contacts,$invalid,$dupFile]=hqs_parse_contacts_text((string)file_get_contents((string)$_FILES['import_file']['tmp_name'])); }
                else { $error='Sube un archivo CSV o XLSX.'; }
            }
            $paste=trim((string)($_POST['import_paste']??''));
            if ($paste!=='') { [$c2,$i2,$d2]=hqs_parse_contacts_text($paste); $contacts=array_merge($contacts,$c2); $invalid+=$i2; $dupFile+=$d2; }
            // dedupe merged
            $seen=[];$uniq=[];foreach($contacts as $c){if(isset($seen[$c['email']])){$dupFile++;continue;}$seen[$c['email']]=1;$uniq[]=$c;}
            hqs_session_start(); $_SESSION['import_contacts']=$uniq;
            $existing=[];foreach(hqs_subscribers() as $sub)$existing[strtolower((string)$sub['email'])]=1;
            $new=0;foreach($uniq as $c)if(!isset($existing[$c['email']]))$new++;
            $notice='Vista previa: '.count($uniq).' contactos válidos · '.$new.' nuevos · '.(count($uniq)-$new).' ya existentes · '.$dupFile.' duplicados en la lista · '.$invalid.' inválidos descartados. Confirma para importar.';
        } else {
            hqs_session_start(); $contacts=$_SESSION['import_contacts']??[]; unset($_SESSION['import_contacts']);
            if (!$contacts) { $error='No hay importación en vista previa. Sube o pega la lista primero.'; }
            else { $r=hqs_import_contacts($contacts,'importado-dashboard-'.gmdate('Y-m-d'));
                if($r['ok']) $notice='Importación lista: '.$r['added'].' agregados · '.$r['duplicates'].' duplicados · '.$r['active'].' suscriptoras activas en total.';
                else $error='No se pudo guardar la importación.'; }
        }
        $section='newsletter'; $view='suscriptoras';
    } elseif ($action === 'export_subscribers') {
        $subscribers = hqs_subscribers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="newsletter-hogar-que-sana-' . gmdate('Y-m-d') . '.csv"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'wb');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['nombre', 'correo', 'estado', 'fecha_registro', 'origen', 'consentimiento', 'enlace_baja']);
        foreach ($subscribers as $sub) {
            $row = [
                (string)($sub['name'] ?? ''),
                (string)($sub['email'] ?? ''),
                (($sub['status'] ?? 'active') === 'active') ? 'activo' : 'inactivo',
                (string)($sub['created_at'] ?? ''),
                (string)($sub['source'] ?? ''),
                (string)($sub['consent_at'] ?? ''),
                hqs_unsubscribe_url($sub),
            ];
            foreach ($row as $j => $cell) {
                if ($cell !== '' && strpos('=+-@', $cell[0]) !== false) {
                    $row[$j] = "'" . $cell;
                }
            }
            fputcsv($out, $row);
        }
        fclose($out);
        exit;
    } elseif ($action === 'save_template') {
        $templates = hqs_templates();
        $id = trim((string)($_POST['id'] ?? ''));
        $name = trim((string)($_POST['name'] ?? ''));
        $subject = trim((string)($_POST['subject'] ?? ''));
        $frameId = (string)($_POST['frame'] ?? 'carta-clasica');
        $heroUrl = trim((string)($_POST['hero_url'] ?? ''));
        if ($name === '' || $subject === '') {
            $error = 'La plantilla necesita nombre y asunto.';
        } elseif (!isset(hqs_frames()[$frameId])) {
            $error = 'Elige uno de los marcos de la galería.';
        } elseif ($heroUrl !== '' && !hqs_valid_email_url($heroUrl)) {
            $error = 'La imagen de portada debe ser una URL https válida, o déjala vacía.';
        } else {
            if ($id === '') {
                $id = hqs_slug($name);
                $base = $id;
                $n = 2;
                $ids = array_column($templates, 'id');
                while (in_array($id, $ids, true)) {
                    $id = $base . '-' . $n;
                    $n++;
                }
            }
            $template = [
                'id' => $id,
                'name' => $name,
                'subject' => $subject,
                'preheader' => trim((string)($_POST['preheader'] ?? '')),
                'title' => trim((string)($_POST['title'] ?? '')),
                'frame' => $frameId,
                'hero_url' => $heroUrl,
                'hero_alt' => trim((string)($_POST['hero_alt'] ?? '')),
                'blocks' => hqs_text_to_blocks((string)($_POST['blocks'] ?? '')),
                'updated_at' => gmdate('c'),
            ];
            $found = false;
            foreach ($templates as $i => $existing) {
                if (($existing['id'] ?? '') === $id) {
                    foreach (['source_news_id', 'is_news_draft'] as $keepKey) {
                        if (isset($existing[$keepKey])) { $template[$keepKey] = $existing[$keepKey]; }
                    }
                    $templates[$i] = $template;
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $templates[] = $template;
            }
            if (hqs_write_json('templates.json', array_values($templates))) {
                $notice = 'Plantilla guardada: ' . $name;
            } else {
                $error = 'No se pudo guardar. Revisa permisos de data/.';
            }
        }
        $section = 'newsletter';
        $view = 'plantillas';
    } elseif ($action === 'delete_template' || $action === 'duplicate_template') {
        $id = trim((string)($_POST['id'] ?? ''));
        $templates = hqs_templates();
        if ($action === 'delete_template') {
            $templates = array_values(array_filter($templates, function ($t) use ($id) {
                return ($t['id'] ?? '') !== $id;
            }));
            $notice = 'Plantilla borrada.';
        } else {
            $original = hqs_find_template($id);
            if ($original !== null) {
                $copy = $original;
                $copy['id'] = $id . '-copia-' . bin2hex(random_bytes(2));
                $copy['name'] = (string)$original['name'] . ' (copia)';
                $copy['updated_at'] = gmdate('c');
                $templates[] = $copy;
                $notice = 'Plantilla duplicada: ' . $copy['name'];
            }
        }
        if (!hqs_write_json('templates.json', array_values($templates))) {
            $error = 'No se pudo guardar. Revisa permisos de data/.';
            $notice = '';
        }
        $section = 'newsletter';
        $view = 'plantillas';
    } elseif ($action === 'save_resend') {
        $current = hqs_resend_settings();
        $newKey = trim((string)($_POST['resend_api_key'] ?? ''));
        $from = trim((string)($_POST['resend_from'] ?? ''));
        $replyTo = trim((string)($_POST['resend_reply_to'] ?? ''));
        $fromEmail = '';
        if (preg_match('/<([^>]+)>/', $from, $m)) {
            $fromEmail = trim($m[1]);
        } else {
            $fromEmail = $from;
        }
        if ($from === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            $error = 'El remitente debe verse como: Betty de Hogar Que Sana <carta@hogarquesana.com>';
        } elseif ($replyTo !== '' && !filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $error = 'El correo de respuesta no es válido.';
        } elseif ($newKey !== '' && strpos($newKey, 're_') !== 0) {
            $error = 'Esa no parece una API key de Resend (empiezan con re_). Pégala de nuevo desde Resend.';
        } else {
            $settings = [
                'api_key' => $newKey !== '' ? $newKey : (string)$current['api_key'],
                'from' => $from,
                'reply_to' => $replyTo,
            ];
            if (!empty($_POST['clear_resend_key'])) {
                $settings['api_key'] = '';
            }
            if (hqs_write_json('resend.json', $settings)) {
                $notice = $settings['api_key'] === ''
                    ? 'Ajustes de envío guardados. Sin API key de Resend no se envía nada.'
                    : 'Resend conectado. La key quedó guardada solo en el servidor.';
            } else {
                $error = 'No se pudo guardar. Revisa permisos de data/.';
            }
        }
        $section = 'newsletter';
        $view = 'resend';
    } elseif ($action === 'send_test' || $action === 'send_campaign') {
        $template = hqs_find_template(trim((string)($_POST['id'] ?? '')));
        $settings = hqs_resend_settings();
        if ($template === null) {
            $error = 'Plantilla no encontrada.';
        } elseif (trim((string)$settings['api_key']) === '') {
            $error = 'Primero pega tu API key de Resend en Ajustes de envío. Sin key no se envía nada.';
        } elseif ($action === 'send_test') {
            $to = trim((string)($_POST['test_email'] ?? ''));
            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
                $error = 'Escribe un correo válido para la prueba.';
            } else {
                $unsub = 'https://www.hogarquesana.com/admin/newsletter.php?action=unsubscribe&token=prueba';
                [$ok, $sendError] = hqs_resend_send(
                    $settings,
                    $to,
                    '[Prueba] ' . hqs_personalize((string)$template['subject'], 'Betty', $unsub),
                    hqs_render_email($template, 'Betty', $unsub),
                    hqs_render_email_text($template, 'Betty', $unsub),
                    $unsub
                );
                if ($ok) {
                    $notice = 'Prueba enviada a ' . $to . '. Revisa tu bandeja y el spam.';
                } else {
                    $error = $sendError;
                }
                $frame = hqs_frame($template);
                hqs_log_campaign([
                    'id' => 'envio-' . gmdate('YmdHis') . '-' . bin2hex(random_bytes(3)),
                    'date' => gmdate('c'), 'type' => 'test',
                    'template_id' => (string)$template['id'],
                    'template' => (string)$template['name'],
                    'frame' => $frame['id'], 'frame_name' => $frame['name'],
                    'subject' => (string)$template['subject'],
                    'total' => 1, 'sent' => $ok ? 1 : 0, 'failed' => $ok ? 0 : 1,
                    'html' => hqs_render_email($template, 'Betty', $unsub),
                    'text' => hqs_render_email_text($template, 'Betty', $unsub),
                    'recipients' => [[
                        'name' => 'Betty (prueba)', 'email' => $to,
                        'status' => $ok ? 'sent' : 'failed',
                        'error' => $ok ? '' : $sendError,
                    ]],
                ]);
            }
        } else {
            $active = array_values(array_filter(hqs_subscribers(), function ($sub) {
                return (($sub['status'] ?? 'active') === 'active')
                    && filter_var((string)($sub['email'] ?? ''), FILTER_VALIDATE_EMAIL);
            }));
            if ($active === []) {
                $error = 'No hay suscriptores activos para enviar.';
            } else {
                $sent = 0;
                $failed = 0;
                $firstError = '';
                $recipients = [];
                foreach ($active as $sub) {
                    $unsub = hqs_unsubscribe_url($sub);
                    $name = (string)($sub['name'] ?? '');
                    [$ok, $sendError] = hqs_resend_send(
                        $settings,
                        (string)$sub['email'],
                        hqs_personalize((string)$template['subject'], $name, $unsub),
                        hqs_render_email($template, $name, $unsub),
                        hqs_render_email_text($template, $name, $unsub),
                        $unsub
                    );
                    if ($ok) {
                        $sent++;
                    } else {
                        $failed++;
                        if ($firstError === '') {
                            $firstError = $sendError;
                        }
                    }
                    $recipients[] = [
                        'name' => $name, 'email' => (string)$sub['email'],
                        'status' => $ok ? 'sent' : 'failed',
                        'error' => $ok ? '' : $sendError,
                    ];
                    usleep(600000); // Resend: respetar el límite de envíos por segundo.
                }
                $frame = hqs_frame($template);
                $previewUnsub = 'https://www.hogarquesana.com/admin/newsletter.php?action=unsubscribe&token=vista-previa';
                hqs_log_campaign([
                    'id' => 'envio-' . gmdate('YmdHis') . '-' . bin2hex(random_bytes(3)),
                    'date' => gmdate('c'), 'type' => 'campaign',
                    'template_id' => (string)$template['id'],
                    'template' => (string)$template['name'],
                    'frame' => $frame['id'], 'frame_name' => $frame['name'],
                    'subject' => (string)$template['subject'],
                    'total' => count($active), 'sent' => $sent, 'failed' => $failed,
                    // Copia de archivo sin datos personales ni tokens de baja reales.
                    'html' => hqs_render_email($template, 'Betty', $previewUnsub),
                    'text' => hqs_render_email_text($template, 'Betty', $previewUnsub),
                    'recipients' => $recipients,
                ]);
                if ($failed === 0) {
                    $notice = 'Carta enviada a ' . $sent . ' suscriptores activos.';
                } else {
                    $error = 'Enviados: ' . $sent . ' · Fallos: ' . $failed . '. ' . $firstError;
                }
            }
        }
        $section = 'newsletter';
        $view = 'envios';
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
$sectionTitles = ['dashboard' => 'Resumen', 'analytics' => 'Analytics', 'products' => 'Productos', 'news' => 'Noticias',
    'newsletter' => 'Newsletter', 'gallery' => 'Galerías', 'manual' => 'Manual de Marca', 'settings' => 'Ajustes'];
echo '<div class="shell">';
echo '<aside class="sidebar" id="sidebar">';
echo '<a class="brand" href="index.php?section=dashboard">';
echo '<svg class="mark" width="52" height="52" viewBox="0 0 48 48" aria-hidden="true"><path d="M6 24 L24 8 L42 24" fill="none" stroke="currentColor" stroke-width="2"/><path d="M11 21 V41 H37 V21" fill="none" stroke="currentColor" stroke-width="2"/><path d="M24 35 C17 29 15 25 18 21 C21 18 24 20 24 23 C24 20 27 18 30 21 C33 25 31 29 24 35 Z" fill="none" stroke="currentColor" stroke-width="2"/></svg>';
echo '<span><small>Panel privado</small><strong>Hogar Que Sana</strong><em>por Betty López</em></span></a>';
echo '<nav class="side-nav" aria-label="Secciones del panel">';
$navItems = [
    'dashboard' => ['Resumen', 'resumen', 'index.php?section=dashboard'],
    'analytics' => ['Analytics', 'analytics', 'index.php?section=analytics'],
    'products' => ['Productos', 'productos', 'index.php?section=products'],
    'news' => ['Noticias', 'noticias', 'index.php?section=news'],
    'newsletter' => ['Newsletter', 'newsletter', 'index.php?section=newsletter&view=suscriptoras'],
    'gallery' => ['Galerías', 'galeria', 'index.php?section=gallery'],
    'manual' => ['Manual de Marca', 'manual', 'index.php?section=manual'],
    'settings' => ['Ajustes', 'ajustes', 'index.php?section=settings'],
];
foreach ($navItems as $key => $item) {
    echo '<a class="side-link' . ($section === $key ? ' active' : '') . '" href="' . $item[2] . '">'
        . hqs_icon($item[1]) . '<span>' . $item[0] . '</span></a>';
    if ($key === 'newsletter') {
        echo '<div class="side-sub">';
        foreach (['suscriptoras' => 'Suscriptoras', 'plantillas' => 'Plantillas y marcos',
                  'envios' => 'Envíos', 'resend' => 'Ajustes Resend'] as $subKey => $subLabel) {
            $subActive = ($section === 'newsletter' && $view === $subKey) ? ' active' : '';
            echo '<a class="side-sublink' . $subActive . '" href="index.php?section=newsletter&view='
                . $subKey . '">' . $subLabel . '</a>';
        }
        echo '</div>';
    }
}
echo '</nav>';
echo '<div class="side-foot"><p class="side-user">' . hqs_e(hqs_config()['admin_email']) . '</p>';
echo '<a class="side-link" href="https://www.hogarquesana.com" target="_blank" rel="noopener">'
    . hqs_icon('sitio') . '<span>Ver el sitio</span></a>';
echo '<a class="side-link logout" id="logout-link" href="login.php">' . hqs_icon('salir') . '<span>Salir</span></a>';
echo '</div></aside>';
echo '<div class="content">';
echo '<header class="topbar"><button type="button" class="menu-toggle" id="menu-toggle" aria-expanded="false" aria-controls="sidebar">'
    . '<span></span><span></span><span></span><em>Menú</em></button>';
echo '<div><p class="kicker">Hogar Que Sana · Administración</p><h1>' . hqs_e($sectionTitles[$section]) . '</h1></div>';
echo '<a class="btn ghost top-site" href="https://www.hogarquesana.com" target="_blank" rel="noopener">Ver el sitio</a></header>';
echo '<main class="wrap">';
echo '<form id="logout-form" method="post" action="logout.php" style="display:none">' . hqs_csrf_field() . '</form>';

if ($notice !== '') {
    echo '<div class="notice">' . hqs_e($notice) . '</div>';
}
if ($error !== '') {
    echo '<div class="error">' . hqs_e($error) . '</div>';
}

if ($section === 'dashboard' || $section === 'analytics') {
    $events = hqs_events();
    $since = gmdate('Y-m-d', time() - 29 * 86400);
    $pageviews = 0;
    $viewsToday = 0;
    $views7 = 0;
    $today = gmdate('Y-m-d');
    $since7 = gmdate('Y-m-d', time() - 6 * 86400);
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
            if ($date === $today) { $viewsToday++; }
            if ($date >= $since7) { $views7++; }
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

    $subsAll = hqs_subscribers();
    $subsActive = 0; $subsRecent7 = 0; $subsRecent30 = 0;
    foreach ($subsAll as $sub) {
        if (($sub['status'] ?? 'active') === 'active') { $subsActive++; }
        $createdSub = strtotime((string)($sub['created_at'] ?? ''));
        if ($createdSub !== false) {
            if ($createdSub >= time() - 7 * 86400) { $subsRecent7++; }
            if ($createdSub >= time() - 30 * 86400) { $subsRecent30++; }
        }
    }
    $campaignsAll = hqs_campaigns();
    $emailsSentAll = 0;
    foreach ($campaignsAll as $campaign) { $emailsSentAll += (int)($campaign['sent'] ?? 0); }
    $lastCampaignAll = $campaignsAll !== [] ? end($campaignsAll) : null;
    $productsActive = count(array_filter(hqs_products(), function ($p) { return !empty($p['active']); }));

    if ($section === 'dashboard') {
        echo '<p class="kicker">Tu casa, de un vistazo</p><h2>Resumen</h2>';
        echo '<div class="quick-actions">';
        echo '<a class="quick" href="index.php?section=newsletter&view=plantillas#plantilla-form">' . hqs_icon('mas') . '<span><strong>Nueva plantilla</strong><small>Escribe tu próxima carta</small></span></a>';
        echo '<a class="quick" href="index.php?section=newsletter&view=plantillas">' . hqs_icon('carta') . '<span><strong>Enviar carta</strong><small>A tus suscriptoras activas</small></span></a>';
        echo '<a class="quick" href="index.php?section=products">' . hqs_icon('productos') . '<span><strong>Añadir producto</strong><small>Para la tienda de la casa</small></span></a>';
        echo '<a class="quick" href="https://www.hogarquesana.com" target="_blank" rel="noopener">' . hqs_icon('sitio') . '<span><strong>Ver el sitio</strong><small>hogarquesana.com</small></span></a>';
        echo '</div>';
    } else {
        echo '<p class="kicker">Últimos 30 días</p><h2>Quién entra a tu página</h2>';
    }
    echo '<div class="grid stats-advanced">';
    echo '<div class="stat"><b>' . $viewsToday . '</b><span>Visitas hoy</span></div>';
    echo '<div class="stat"><b>' . $views7 . '</b><span>Visitas 7 días</span></div>';
    echo '<div class="stat"><b>' . $pageviews . '</b><span>Visitas 30 días</span></div>';
    echo '<div class="stat"><b>' . count($visitors) . '</b><span>Visitantes aprox.</span></div>';
    echo '<div class="stat wine"><b>' . $subsActive . '</b><span>Suscriptoras activas</span><small>+' . $subsRecent7 . ' en 7 días · +' . $subsRecent30 . ' en 30 días</small></div>';
    echo '<div class="stat"><b>' . $productsActive . '</b><span>Productos activos</span></div>';
    echo '<div class="stat wine"><b>' . $emailsSentAll . '</b><span>Correos enviados</span><small>'
        . ($lastCampaignAll ? 'Última: ' . hqs_e($lastCampaignAll['subject'] ?? '') : 'Sin campañas todavía') . '</small></div>';
    echo '<div class="stat"><b>' . $clicks . '</b><span>Clics a Amazon</span></div>';
    echo '</div>';

    echo '<h3>Visitas de los últimos 30 días</h3><div class="card chart-card">';
    if ($pageviews === 0) {
        echo '<div class="empty"><strong>Todavía sin visitas registradas</strong><p>Cuando la página reciba visitas, aquí verás la gráfica crecer día a día.</p></div>';
    }
    echo hqs_chart_svg($byDay);
    echo '</div>';
    if ($section === 'dashboard') {
        echo '<div class="grid two-col">';
        echo '<div><h3>Páginas más vistas</h3>';
        if (!$byPage) {
            echo '<div class="card empty"><strong>Sin datos todavía</strong><p>Las páginas que más se visiten aparecerán aquí.</p></div>';
        } else {
            echo '<div class="table-wrap"><table><tr><th>Página</th><th>Visitas</th></tr>';
            foreach (array_slice($byPage, 0, 8, true) as $name => $count) {
                echo '<tr><td>' . hqs_e($name) . '</td><td>' . (int)$count . '</td></tr>';
            }
            echo '</table></div>';
        }
        echo '</div><div><h3>Tu newsletter</h3><div class="card">';
        echo '<p><strong>' . $subsActive . '</strong> suscriptoras activas de ' . count($subsAll) . ' en total.</p>';
        echo '<p class="muted">' . ($lastCampaignAll
            ? 'Última carta: «' . hqs_e($lastCampaignAll['subject'] ?? '') . '» el ' . hqs_e(substr((string)($lastCampaignAll['date'] ?? ''), 0, 10)) . '.'
            : 'Todavía no has enviado tu primera carta.') . '</p>';
        echo '<p><a class="btn" href="index.php?section=newsletter&view=plantillas">Escribir una carta</a> ';
        echo '<a class="btn ghost" href="index.php?section=analytics">Ver analytics</a></p>';
        echo '</div></div></div>';
    }

    if ($section === 'analytics') {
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
    echo '<p class="muted">Una sola base de datos: estos productos son exactamente los de la tienda. Lo que edites aquí se refleja al instante en hogarquesana.com (portada, tienda completa y Finanzas). Link de Amazon vacío = pendiente, no se inventa ninguno.</p>';

    foreach ($products as $p) {
        echo '<div class="card"><div class="product-head">';
        if (!empty($p['cover_url'])) {
            echo '<img src="' . hqs_e(hqs_absolute_cover_url((string)$p['cover_url'])) . '" alt="Portada de ' . hqs_e($p['title'] ?? '') . '">';
        } else {
            echo '<div class="cover-placeholder">Sin portada<br><span>Edita y sube la imagen</span></div>';
        }
        echo '<div>';
        echo '<span class="badge">' . (!empty($p['active']) ? 'Activo' : 'Oculto') . '</span> ';
        if (!empty($p['format'])) {
            echo '<span class="badge">' . hqs_e($p['format']) . '</span> ';
        }
        if (!empty($p['category'])) {
            echo '<span class="badge">' . hqs_e($p['category']) . '</span> ';
        }
        if (!empty($p['featured'])) {
            echo '<span class="badge">Destacado en portada</span>';
        }
        echo '<h3 style="border:0;margin:10px 0 6px">' . hqs_e($p['title'] ?? '') . '</h3>';
        echo '<p class="muted">' . hqs_e($p['description'] ?? '') . '</p>';
        echo '<p class="small">Orden: ' . (int)($p['order'] ?? 0);
        if (isset($p['price']) && $p['price'] !== null && $p['price'] !== '') {
            echo ' · Precio: $' . hqs_e(number_format((float)$p['price'], 2));
        }
        $buyUrl = (string)($p['amazon_url'] ?? '') ?: (string)($p['stripe_url'] ?? '');
        echo '<br>Compra: ' . ($buyUrl !== ''
            ? '<a href="' . hqs_e($buyUrl) . '" target="_blank" rel="noopener">' . hqs_e($buyUrl) . '</a>'
            : (!empty($p['free']) ? 'Gratis por correo' : '<strong>Sin enlace de compra todavía</strong>'));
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
    echo '<label>Categoría en la tienda</label><select name="category">';
    foreach (['libros' => 'Libros y agendas', 'otros' => 'Formatos y kits', 'tecnologia' => 'Tecnología'] as $catValue => $catLabel) {
        echo '<option value="' . $catValue . '"' . (($form['category'] ?? 'libros') === $catValue ? ' selected' : '') . '>' . $catLabel . '</option>';
    }
    echo '</select>';
    echo '<label>Precio regular tachado (opcional)</label><input type="number" step="0.01" min="0" name="regular_price" value="' . hqs_e($form['regular_price'] ?? '') . '">';
    echo '<label>Link Kindle (opcional)</label><input type="url" name="kindle_url" value="' . hqs_e($form['kindle_url'] ?? '') . '">';
    echo '<label>Precio Kindle (opcional)</label><input type="number" step="0.01" min="0" name="kindle_price" value="' . hqs_e($form['kindle_price'] ?? '') . '">';
    echo '<label>Link de compra Stripe u otro (opcional)</label><input type="url" name="stripe_url" value="' . hqs_e($form['stripe_url'] ?? '') . '">';
    echo '<label>Link del PDF guía (opcional)</label><input type="text" name="pdf_url" value="' . hqs_e($form['pdf_url'] ?? '') . '">';
    echo '<label>Texto del botón PDF</label><input type="text" name="pdf_text" value="' . hqs_e($form['pdf_text'] ?? '') . '">';
    echo '<label>Etiqueta en portada (solo destacados)</label><input type="text" name="label" value="' . hqs_e($form['label'] ?? '') . '">';
    echo '<label>Nota en portada (solo destacados)</label><input type="text" name="note" value="' . hqs_e($form['note'] ?? '') . '">';
    echo '<label>Nota de estado en portada</label><input type="text" name="status_note" value="' . hqs_e($form['status_note'] ?? '') . '">';
    echo '<label>Icono (si no hay foto)</label><input type="text" name="icon" value="' . hqs_e($form['icon'] ?? 'i-libro') . '">';
    echo '<label><input type="checkbox" name="featured" value="1"' . (!empty($form['featured']) ? ' checked' : '') . '> Destacado en la portada</label>';
    echo '<label><input type="checkbox" name="free" value="1"' . (!empty($form['free']) ? ' checked' : '') . '> Gratis (se pide por correo)</label>';
    echo '<label><input type="checkbox" name="coming_soon" value="1"' . (!empty($form['coming_soon']) ? ' checked' : '') . '> Muy pronto</label>';
    echo '<label>Imagen / portada del producto</label>';
    echo '<div class="cover-editor">';
    if (!empty($form['cover_url'])) {
        echo '<img id="cover-preview" src="' . hqs_e(hqs_absolute_cover_url((string)$form['cover_url'])) . '" alt="Vista previa de la portada">';
    } else {
        echo '<div id="cover-preview-empty" class="cover-placeholder">Sin portada todavía</div><img id="cover-preview" alt="Vista previa de la portada" hidden>';
    }
    echo '<div>';
    echo '<label>Sube la imagen (JPG, PNG, WebP o GIF, máximo 5 MB)</label><input type="file" id="cover-file" name="cover_file" accept="image/jpeg,image/png,image/webp,image/gif">';
    echo '<label>O pega la URL https de la imagen</label><input type="url" id="cover-url" name="cover_url" value="' . hqs_e($form['cover_url'] ?? '') . '">';
    if (!empty($form['cover_url'])) {
        echo '<label><input type="checkbox" name="remove_cover" value="1"> Quitar la portada actual al guardar</label>';
    }
    echo '<p class="muted small">La imagen que subas reemplaza la actual. Al guardar, la tienda la recibe en api/products.php como cover_url completa.</p>';
    echo '</div></div>';
    echo '<label><input type="checkbox" name="active" value="1"' . (!empty($form['active']) ? ' checked' : '') . '> Activo en la tienda</label>';
    echo '<button type="submit">Guardar producto</button>';
    if ($editing) {
        echo ' <a class="btn ghost" href="index.php?section=products">Cancelar edición</a>';
    }
    echo '</form></div>';
}


if ($section === 'news') {
    $news = hqs_news();
    $editId = (string)($_GET['edit'] ?? '');
    $editing = null;
    foreach ($news as $n) { if (($n['id'] ?? '') === $editId) { $editing = $n; break; } }
    $drafts = [];
    foreach (hqs_templates() as $t) {
        if (!empty($t['is_news_draft']) && !empty($t['source_news_id'])) { $drafts[(string)$t['source_news_id']] = $t; }
    }
    echo '<p class="kicker">Periódico de la casa</p><h2>Noticias</h2>';
    echo '<p class="muted">La página lee las noticias activas desde <strong>api/news.php</strong>. Al guardar una noticia activa se crea sola su plantilla borrador en Newsletter, sin enviar nada: el envío sigue siendo manual con confirmación por Resend.</p>';
    foreach ($news as $n) {
        echo '<div class="card"><div class="product-head news-head">';
        if (!empty($n['image_url'])) {
            echo '<img src="' . hqs_e(hqs_absolute_cover_url((string)$n['image_url'])) . '" alt="Imagen de ' . hqs_e($n['title'] ?? '') . '">';
        } else {
            echo '<div class="cover-placeholder">Sin imagen<br><span>Edita y sube la foto</span></div>';
        }
        echo '<div><span class="badge">' . (!empty($n['active']) ? 'Activa' : 'Oculta') . '</span> ';
        if (!empty($n['category'])) { echo '<span class="badge">' . hqs_e($n['category']) . '</span> '; }
        if (!empty($n['date'])) { echo '<span class="badge">' . hqs_e($n['date']) . '</span>'; }
        echo '<h3 style="border:0;margin:10px 0 6px">' . hqs_e($n['title'] ?? '') . '</h3>';
        echo '<p class="muted">' . hqs_e($n['summary'] ?? '') . '</p>';
        echo '<p class="small">Orden: ' . (int)($n['order'] ?? 0);
        if (!empty($n['newsletter_sent_at'])) { echo ' · Newsletter enviado: ' . hqs_e(substr((string)$n['newsletter_sent_at'], 0, 10)); }
        if (!empty($n['link_url'])) { echo '<br>Enlace: <a href="' . hqs_e($n['link_url']) . '" target="_blank" rel="noopener">' . hqs_e($n['link_url']) . '</a>'; }
        echo '</p><p>';
        echo '<a class="btn ghost" href="index.php?section=news&edit=' . urlencode((string)$n['id']) . '">Editar</a> ';
        echo '<form method="post" style="display:inline">' . hqs_csrf_field();
        echo '<input type="hidden" name="action" value="toggle_news"><input type="hidden" name="id" value="' . hqs_e($n['id']) . '">';
        echo '<button type="submit" class="ghost">' . (!empty($n['active']) ? 'Ocultar' : 'Activar') . '</button></form> ';
        echo '<form method="post" style="display:inline">' . hqs_csrf_field();
        echo '<input type="hidden" name="action" value="create_news_template"><input type="hidden" name="id" value="' . hqs_e($n['id']) . '">';
        echo '<button type="submit">Crear artículo newsletter</button></form> ';
        echo '<form method="post" style="display:inline" data-confirm="¿Borrar esta noticia para siempre?">' . hqs_csrf_field();
        echo '<input type="hidden" name="action" value="delete_news"><input type="hidden" name="id" value="' . hqs_e($n['id']) . '">';
        echo '<button type="submit" class="danger">Borrar</button></form></p>';
        if (isset($drafts[(string)$n['id']])) {
            echo '<p class="small">Borrador newsletter: <a href="index.php?section=newsletter&view=plantillas&edit=' . urlencode((string)$drafts[(string)$n['id']]['id']) . '">' . hqs_e($drafts[(string)$n['id']]['name']) . '</a></p>';
        }
        echo '</div></div></div>';
    }
    $form = $editing ?? ['id'=>'','title'=>'','date'=>gmdate('Y-m-d'),'summary'=>'','body'=>'','image_url'=>'','link_url'=>'','category'=>'','order'=>count($news)+1,'active'=>true];
    echo '<h3>' . ($editing ? 'Editar noticia' : 'Agregar noticia nueva') . '</h3>';
    echo '<div class="card"><form method="post" enctype="multipart/form-data" data-confirm-auto="¿Enviar esta noticia ahora a todas tus suscriptoras activas por Resend?">';
    echo hqs_csrf_field();
    echo '<input type="hidden" name="action" value="save_news">';
    echo '<input type="hidden" name="id" value="' . hqs_e($form['id'] ?? '') . '">';
    echo '<label>Título</label><input type="text" name="title" required value="' . hqs_e($form['title'] ?? '') . '">';
    echo '<label>Fecha</label><input type="date" name="date" value="' . hqs_e($form['date'] ?? '') . '">';
    echo '<label>Categoría o etiqueta</label><input type="text" name="category" placeholder="Libro, Miniserie, Taller" value="' . hqs_e($form['category'] ?? '') . '">';
    echo '<label>Resumen</label><textarea name="summary">' . hqs_e($form['summary'] ?? '') . '</textarea>';
    echo '<label>Cuerpo del artículo</label><textarea name="body" rows="6">' . hqs_e($form['body'] ?? '') . '</textarea>';
    echo '<label>Enlace (video, artículo, tienda)</label><input type="url" name="link_url" placeholder="https://..." value="' . hqs_e($form['link_url'] ?? '') . '">';
    echo '<label>Orden</label><input type="number" name="order" value="' . hqs_e($form['order'] ?? 0) . '">';
    echo '<label>Imagen de la noticia</label><div class="cover-editor">';
    if (!empty($form['image_url'])) {
        echo '<img id="cover-preview" src="' . hqs_e(hqs_absolute_cover_url((string)$form['image_url'])) . '" alt="Vista previa">';
    } else {
        echo '<div id="cover-preview-empty" class="cover-placeholder">Sin imagen todavía</div><img id="cover-preview" alt="Vista previa" hidden>';
    }
    echo '<div><label>Sube la imagen (JPG, PNG, WebP o GIF, máximo 5 MB)</label><input type="file" id="cover-file" name="cover_file" accept="image/jpeg,image/png,image/webp,image/gif">';
    echo '<label>O pega la URL https de la imagen</label><input type="url" id="cover-url" name="cover_url" value="' . hqs_e($form['image_url'] ?? '') . '">';
    if (!empty($form['image_url'])) { echo '<label><input type="checkbox" name="remove_cover" value="1"> Quitar la imagen actual al guardar</label>'; }
    echo '</div></div>';
    echo '<label>Producto relacionado (opcional)</label><select name="product_id"><option value="">Sin producto</option>';
    foreach (hqs_products() as $prod) {
        echo '<option value="' . hqs_e($prod['id'] ?? '') . '"' . ((string)($form['product_id'] ?? '') === (string)($prod['id'] ?? '') ? ' selected' : '') . '>' . hqs_e($prod['title'] ?? '') . '</option>';
    }
    echo '</select>';
    echo '<label>O enlace de producto</label><input type="url" name="product_url" placeholder="https://..." value="' . hqs_e($form['product_url'] ?? '') . '">';
    echo '<label><input type="checkbox" name="active" value="1"' . (!empty($form['active']) ? ' checked' : '') . '> Activa en la página (crea su borrador newsletter)</label>';
    echo '<label><input type="checkbox" name="auto_send" value="1"> Enviar automáticamente a las suscriptoras en el newsletter al guardar</label>';
    echo '<p class="muted small">Si marcas el envío automático te pediremos confirmación. Si Resend no está configurado, quedará el borrador listo sin enviar. Reeditar sin marcar no reenvía, y la misma noticia no se duplica.</p>';
    echo '<button type="submit">Guardar noticia</button>';
    if ($editing) { echo ' <a class="btn ghost" href="index.php?section=news">Cancelar edición</a>'; }
    echo '</form></div>';
}


if ($section === 'newsletter') {
    $subscribers = hqs_subscribers();
    $total = count($subscribers);
    $active = 0;
    $recent7 = 0;
    $recent30 = 0;
    foreach ($subscribers as $sub) {
        if (($sub['status'] ?? 'active') === 'active') {
            $active++;
        }
        $created = strtotime((string)($sub['created_at'] ?? ''));
        if ($created !== false) {
            if ($created >= time() - 7 * 86400) {
                $recent7++;
            }
            if ($created >= time() - 30 * 86400) {
                $recent30++;
            }
        }
    }
    $allCampaigns = hqs_campaigns();
    $emailsSent = 0;
    foreach ($allCampaigns as $campaign) {
        $emailsSent += (int)($campaign['sent'] ?? 0);
    }
    $lastCampaign = $allCampaigns !== [] ? end($allCampaigns) : null;
    echo '<p class="kicker">La carta de la casa</p><h2>Newsletter</h2>';
    echo '<p class="muted">Todo en un solo lugar: tus suscriptoras, las plantillas con sus marcos elegantes, todos los correos enviados y los ajustes de Resend. El registro llega desde la página en <strong>/admin/newsletter.php</strong>.</p>';
    echo '<div class="grid">';
    echo '<div class="stat"><b>' . $active . '</b><span>Suscriptoras activas</span></div>';
    echo '<div class="stat"><b>' . $recent7 . '</b><span>Altas últimos 7 días</span></div>';
    echo '<div class="stat"><b>' . $recent30 . '</b><span>Altas últimos 30 días</span></div>';
    echo '<div class="stat"><b>' . $emailsSent . '</b><span>Correos enviados</span></div>';
    echo '<div class="stat"><b>' . ($lastCampaign ? hqs_e(substr((string)($lastCampaign['date'] ?? ''), 0, 10)) : '—') . '</b><span>Última campaña' . ($lastCampaign ? ': ' . hqs_e($lastCampaign['subject'] ?? '') : '') . '</span></div>';
    echo '</div>';
    echo '<nav class="subtabs">';
    foreach (['suscriptoras' => 'Suscriptoras', 'plantillas' => 'Plantillas y marcos', 'envios' => 'Envíos', 'resend' => 'Ajustes Resend'] as $key => $label) {
        echo '<a class="' . ($view === $key ? 'active' : '') . '" href="index.php?section=newsletter&view=' . $key . '">' . $label . '</a>';
    }
    echo '</nav>';
}
if ($section === 'newsletter' && $view === 'suscriptoras') {
    echo '<h3>Suscriptoras (' . $total . ' en total · ' . $active . ' activas · ' . ($total - $active) . ' inactivas)</h3>';

    $query = trim((string)($_GET['q'] ?? ''));
    echo '<div class="card"><form method="get" action="index.php">';
    echo '<input type="hidden" name="section" value="newsletter">';
    echo '<input type="hidden" name="view" value="suscriptoras">';
    echo '<label>Buscar por nombre o correo</label>';
    echo '<input type="text" name="q" value="' . hqs_e($query) . '" placeholder="nombre o correo">';
    echo '<button type="submit">Buscar</button>';
    if ($query !== '') {
        echo ' <a class="btn ghost" href="index.php?section=newsletter&view=suscriptoras">Ver todos</a>';
    }
    echo '</form>';
    echo '<form method="post">' . hqs_csrf_field();
    echo '<input type="hidden" name="action" value="export_subscribers">';
    echo '<button type="submit" class="ghost">Exportar CSV</button>';
    echo '<span class="muted small"> Incluye el enlace de baja de cada suscriptor para tu servicio de correo.</span>';
    echo '</form></div>';

    echo '<div class="card"><h4>Importar contactos</h4>';
    echo '<p class="muted small">Sube un CSV o XLSX, o pega correos (uno por línea, nombre opcional). Primero verás la vista previa con conteos y luego confirmas. No se duplican los existentes y cada contacto queda con su enlace de baja personal.</p>';
    echo '<form method="post" enctype="multipart/form-data">' . hqs_csrf_field();
    echo '<input type="hidden" name="action" value="import_preview">';
    echo '<label>Archivo CSV o XLSX</label><input type="file" name="import_file" accept=".csv,.xlsx,.txt">';
    echo '<label>O pegar correos</label><textarea name="import_paste" rows="4" placeholder="Nombre, correo@ejemplo.com"></textarea>';
    echo '<button type="submit">Vista previa de importación</button></form>';
    hqs_session_start();
    if (!empty($_SESSION['import_contacts'])) {
        echo '<form method="post" data-confirm="¿Importar los contactos de la vista previa?">' . hqs_csrf_field();
        echo '<input type="hidden" name="action" value="import_confirm">';
        echo '<button type="submit">Confirmar importación (' . count($_SESSION['import_contacts']) . ' contactos)</button></form>';
    }
    echo '</div>';
    $visible = $subscribers;
    if ($query !== '') {
        $needle = strtolower($query);
        $visible = array_values(array_filter($subscribers, function ($sub) use ($needle) {
            return strpos(strtolower((string)($sub['name'] ?? '')), $needle) !== false
                || strpos(strtolower((string)($sub['email'] ?? '')), $needle) !== false;
        }));
    }
    if (!$visible) {
        echo '<div class="card muted">' . ($query !== ''
            ? 'Nadie coincide con esa búsqueda.'
            : 'Todavía no hay suscriptores. Cuando alguien se registre en la página, aparecerá aquí.') . '</div>';
    } else {
        echo '<div class="table-wrap"><table><tr><th>Nombre</th><th>Correo</th><th>Fecha</th><th>Origen</th><th>Estado</th><th>Acciones</th></tr>';
        foreach ($visible as $sub) {
            $isActive = (($sub['status'] ?? 'active') === 'active');
            echo '<tr>';
            echo '<td>' . hqs_e($sub['name'] ?? '') . '</td>';
            echo '<td>' . hqs_e($sub['email'] ?? '') . '</td>';
            echo '<td>' . hqs_e(substr((string)($sub['created_at'] ?? ''), 0, 10)) . '</td>';
            echo '<td>' . hqs_e($sub['source'] ?? '') . '</td>';
            echo '<td><span class="badge">' . ($isActive ? 'Activo' : 'Inactivo') . '</span></td>';
            echo '<td>';
            echo '<form method="post" style="display:inline">' . hqs_csrf_field();
            echo '<input type="hidden" name="action" value="toggle_subscriber">';
            echo '<input type="hidden" name="id" value="' . hqs_e($sub['id'] ?? '') . '">';
            echo '<button type="submit" class="ghost">' . ($isActive ? 'Desactivar' : 'Activar') . '</button></form> ';
            echo '<form method="post" style="display:inline" data-confirm="¿Borrar este suscriptor para siempre?">' . hqs_csrf_field();
            echo '<input type="hidden" name="action" value="delete_subscriber">';
            echo '<input type="hidden" name="id" value="' . hqs_e($sub['id'] ?? '') . '">';
            echo '<button type="submit" class="danger">Borrar</button></form>';
            echo '</td></tr>';
        }
        echo '</table></div>';
    }
}

if ($section === 'newsletter' && in_array($view, ['plantillas', 'resend'], true)) {
    $templates = hqs_templates();
    $resend = hqs_resend_settings();
    $hasKey = trim((string)$resend['api_key']) !== '';
    $activeCount = 0;
    foreach (hqs_subscribers() as $sub) {
        if (($sub['status'] ?? 'active') === 'active') {
            $activeCount++;
        }
    }
    $editId = (string)($_GET['edit'] ?? '');
    $editing = $editId !== '' ? hqs_find_template($editId) : null;

    if ($view === 'plantillas') {
    echo '<h3>Plantillas y marcos</h3>';
    echo '<p class="muted">Cartas editoriales elegantes, nunca un correo cualquiera. Elige el marco de cada plantilla en la galería; se envían con <strong>Resend</strong> a tus suscriptoras activas, cada una con su enlace de baja personalizado.</p>';
    echo '<div class="frame-gallery">';
    foreach (hqs_frames() as $frameId => $frame) {
        echo '<div class="frame-card">';
        echo '<div class="frame-mini" style="background:' . hqs_e($frame['bg']) . '">';
        echo '<div style="background:' . hqs_e($frame['masthead_bg']) . ';color:' . hqs_e($frame['masthead_text']) . ';border-bottom:3px solid ' . hqs_e($frame['accent']) . ';padding:14px;text-align:' . (($frame['masthead_align'] ?? 'center') === 'left' ? 'left' : 'center') . '">';
        echo '<span style="font:9px Arial,sans-serif;letter-spacing:3px;text-transform:uppercase;color:' . hqs_e($frame['accent']) . '">' . hqs_e($frame['kicker']) . '</span>';
        echo '<div style="font-size:20px;padding-top:4px">Hogar Que Sana</div></div>';
        if (!empty($frame['hero'])) {
            echo '<div style="background:linear-gradient(135deg,#aebfa3,#efe6d2);color:#123528;padding:18px 14px;font:10px Arial,sans-serif;letter-spacing:2px;text-transform:uppercase">Imagen de portada</div>';
        }
        echo '<div style="background:' . hqs_e($frame['page']) . ';padding:14px">';
        echo '<div style="width:44px;height:3px;background:' . hqs_e($frame['accent']) . '"></div>';
        echo '<div style="color:' . hqs_e($frame['title']) . ';font-size:17px;padding-top:8px">Título de tu carta</div>';
        echo '<div style="color:' . hqs_e($frame['text']) . ';font-size:13px;line-height:1.6;padding-top:6px">Hola, amiga. Tu carta se ve así de elegante…</div>';
        echo '<span style="display:inline-block;margin-top:10px;background:' . hqs_e($frame['button_bg']) . ';color:' . hqs_e($frame['button_text']) . ';border:1px solid ' . hqs_e($frame['accent']) . ';padding:8px 16px;font:10px Arial,sans-serif;letter-spacing:2px;text-transform:uppercase">Botón</span>';
        echo '</div>';
        echo '<div style="background:' . hqs_e($frame['footer_bg']) . ';color:' . hqs_e($frame['footer_text']) . ';padding:10px 14px;font:9px Arial,sans-serif;letter-spacing:2px;text-transform:uppercase">La casa · Episodios · Música</div>';
        echo '</div>';
        echo '<h4>' . hqs_e($frame['name']) . '</h4>';
        echo '<p class="muted small">' . hqs_e($frame['description']) . '</p>';
        echo '<a class="btn ghost" href="index.php?section=newsletter&view=plantillas&frame=' . urlencode($frameId) . '#plantilla-form">Usar este marco</a>';
        echo '</div>';
    }
    echo '</div>';
    }
    if ($view === 'resend') {
    echo '<h3>Ajustes de envío (Resend)</h3><div class="card">';
    if (!$hasKey) {
        echo '<div class="error">Todavía no hay API key de Resend: sin key no se envía nada. Crea tu cuenta en resend.com, verifica el dominio hogarquesana.com con los registros DNS que Resend te dará, crea una API key y pégala aquí. Nunca la pegues en un chat.</div>';
    } else {
        echo '<p><span class="badge">Resend conectado</span> Key guardada solo en el servidor: <strong>' . hqs_e(hqs_resend_masked_key()) . '</strong></p>';
    }
    echo '<form method="post">' . hqs_csrf_field();
    echo '<input type="hidden" name="action" value="save_resend">';
    echo '<label>API key de Resend (déjala vacía para conservar la guardada)</label>';
    echo '<input type="password" name="resend_api_key" autocomplete="off" placeholder="re_...">';
    echo '<label>Remitente</label>';
    echo '<input type="text" name="resend_from" value="' . hqs_e($resend['from']) . '">';
    echo '<label>Responder a (reply-to)</label>';
    echo '<input type="email" name="resend_reply_to" value="' . hqs_e($resend['reply_to']) . '">';
    if ($hasKey) {
        echo '<label><input type="checkbox" name="clear_resend_key" value="1"> Borrar la API key guardada</label>';
    }
    echo '<button type="submit">Guardar ajustes de envío</button></form>';
    echo '<p class="muted small">El dominio del remitente debe estar verificado en Resend (registros DNS en Namecheap) o Resend rechazará el envío.</p>';
    echo '</div>';
    }
    if ($view === 'plantillas') {
    foreach ($templates as $template) {
        echo '<div class="card">';
        echo '<span class="badge">Plantilla</span> <span class="badge">Marco: ' . hqs_e(hqs_frame($template)['name']) . '</span>';
        echo '<h3 style="border:0;margin:10px 0 6px">' . hqs_e($template['name']) . '</h3>';
        echo '<p class="muted"><strong>Asunto:</strong> ' . hqs_e($template['subject']) . '<br>';
        echo '<strong>Título:</strong> ' . hqs_e($template['title'] ?? '') . '</p>';
        echo '<p><a class="btn ghost" href="index.php?section=newsletter&view=plantillas&edit=' . urlencode((string)$template['id']) . '">Editar y ver vista previa</a> ';
        echo '<form method="post" style="display:inline">' . hqs_csrf_field();
        echo '<input type="hidden" name="action" value="duplicate_template">';
        echo '<input type="hidden" name="id" value="' . hqs_e($template['id']) . '">';
        echo '<button type="submit" class="ghost">Duplicar</button></form> ';
        echo '<form method="post" style="display:inline" data-confirm="¿Borrar esta plantilla para siempre?">' . hqs_csrf_field();
        echo '<input type="hidden" name="action" value="delete_template">';
        echo '<input type="hidden" name="id" value="' . hqs_e($template['id']) . '">';
        echo '<button type="submit" class="danger">Borrar</button></form></p>';

        echo '<form method="post">' . hqs_csrf_field();
        echo '<input type="hidden" name="action" value="send_test">';
        echo '<input type="hidden" name="id" value="' . hqs_e($template['id']) . '">';
        echo '<label>Enviar prueba a</label>';
        echo '<input type="email" name="test_email" value="' . hqs_e(hqs_config()['admin_email']) . '">';
        echo '<button type="submit" class="ghost"' . ($hasKey ? '' : ' disabled') . '>Enviar prueba</button></form>';

        echo '<form method="post" data-confirm="¿Enviar «' . hqs_e($template['name']) . '» a ' . $activeCount . ' suscriptores activos?">' . hqs_csrf_field();
        echo '<input type="hidden" name="action" value="send_campaign">';
        echo '<input type="hidden" name="id" value="' . hqs_e($template['id']) . '">';
        echo '<button type="submit"' . ($hasKey && $activeCount > 0 ? '' : ' disabled') . '>Enviar a suscriptores activos (' . $activeCount . ')</button>';
        if (!$hasKey) {
            echo '<span class="muted small"> Conecta Resend primero.</span>';
        } elseif ($activeCount === 0) {
            echo '<span class="muted small"> Todavía no hay suscriptores activos.</span>';
        }
        echo '</form></div>';
    }

    $requestedFrame = (string)($_GET['frame'] ?? '');
    $form = $editing ?? ['id' => '', 'name' => '', 'subject' => '', 'preheader' => '', 'title' => '',
        'frame' => isset(hqs_frames()[$requestedFrame]) ? $requestedFrame : 'carta-clasica',
        'hero_url' => '', 'hero_alt' => '', 'blocks' => []];
    echo '<h3 id="plantilla-form">' . ($editing ? 'Editar plantilla' : 'Crear plantilla nueva') . '</h3>';
    echo '<div class="card"><form method="post" id="template-form">';
    echo hqs_csrf_field();
    echo '<input type="hidden" name="action" value="save_template">';
    echo '<input type="hidden" name="id" value="' . hqs_e($form['id'] ?? '') . '">';
    echo '<label>Nombre de la plantilla</label><input type="text" name="name" required value="' . hqs_e($form['name'] ?? '') . '">';
    echo '<label>Asunto del correo</label><input type="text" name="subject" required value="' . hqs_e($form['subject'] ?? '') . '">';
    echo '<label>Preheader (texto que se ve junto al asunto)</label><input type="text" name="preheader" value="' . hqs_e($form['preheader'] ?? '') . '">';
    echo '<label>Título de la carta</label><input type="text" name="title" id="tpl-title" value="' . hqs_e($form['title'] ?? '') . '">';
    echo '<label>Marco de la carta</label><div class="frame-picker">';
    foreach (hqs_frames() as $frameId => $frame) {
        $checked = (($form['frame'] ?? 'carta-clasica') === $frameId) ? ' checked' : '';
        echo '<label class="frame-option"><input type="radio" name="frame" value="' . hqs_e($frameId) . '"' . $checked . '> ';
        echo '<span class="swatches"><span style="background:' . hqs_e($frame['masthead_bg']) . '"></span>'
            . '<span style="background:' . hqs_e($frame['accent']) . '"></span>'
            . '<span style="background:' . hqs_e($frame['page']) . '"></span></span> ';
        echo '<strong>' . hqs_e($frame['name']) . '</strong></label>';
    }
    echo '</div>';
    echo '<label>Imagen de portada https (marco Portada de revista)</label>';
    echo '<input type="url" name="hero_url" id="tpl-hero" placeholder="https://..." value="' . hqs_e($form['hero_url'] ?? '') . '">';
    echo '<label>Texto alternativo de la portada</label>';
    echo '<input type="text" name="hero_alt" value="' . hqs_e($form['hero_alt'] ?? '') . '">';
    echo '<label>Cuerpo, un bloque por línea</label>';
    echo '<p class="muted small">P: párrafo · CITA: frase destacada · BOTON: texto | https://enlace · IMAGEN: https://imagen | texto alternativo · DIVISOR. Usa {{nombre}} para saludar por su nombre.</p>';
    echo '<textarea name="blocks" id="tpl-blocks" style="min-height:220px">' . hqs_e(hqs_blocks_to_text($form['blocks'] ?? [])) . '</textarea>';
    echo '<button type="submit">Guardar plantilla</button>';
    if ($editing) {
        echo ' <a class="btn ghost" href="index.php?section=newsletter&view=plantillas">Cancelar edición</a>';
    }
    echo '</form></div>';

    $previewTemplate = $editing ?? array_merge($templates[0], [
        'frame' => $form['frame'], 'hero_url' => $form['hero_url'], 'hero_alt' => $form['hero_alt'],
    ]);
    echo '<h3>Vista previa de la carta</h3>';
    echo '<div class="card" style="background:#efe6d2">';
    echo '<div id="tpl-preview">';
    $previewHtml = hqs_render_email($previewTemplate, 'Betty', 'https://www.hogarquesana.com/admin/newsletter.php?action=unsubscribe&token=vista-previa');
    $previewHtml = preg_replace('#^.*?<body[^>]*>#s', '', $previewHtml) ?? $previewHtml;
    $previewHtml = preg_replace('#</body></html>$#', '', $previewHtml) ?? $previewHtml;
    echo $previewHtml;
    echo '</div></div>';
    echo '<p class="muted small">La vista previa se actualiza mientras escribes y al cambiar de marco. El correo real lleva el nombre y el enlace de baja de cada suscriptor.</p>';

    }
}

if ($section === 'newsletter' && $view === 'envios') {
    echo '<h3>Todos los correos enviados</h3>';
    $campaignId = trim((string)($_GET['campaign'] ?? ''));
    $detail = $campaignId !== '' ? hqs_find_campaign($campaignId) : null;
    if ($detail !== null) {
        echo '<p><a class="btn ghost" href="index.php?section=newsletter&view=envios">Volver a todos los envíos</a></p>';
        echo '<div class="card">';
        echo '<span class="badge">' . (($detail['type'] ?? '') === 'test' ? 'Prueba' : 'Campaña') . '</span> ';
        if (!empty($detail['frame_name'])) {
            echo '<span class="badge">Marco: ' . hqs_e($detail['frame_name']) . '</span>';
        }
        echo '<h3 style="border:0;margin:10px 0 6px">' . hqs_e($detail['subject'] ?? '') . '</h3>';
        echo '<p class="muted"><strong>Fecha:</strong> ' . hqs_e(str_replace('T', ' ', substr((string)($detail['date'] ?? ''), 0, 16))) . ' UTC<br>';
        echo '<strong>Plantilla:</strong> ' . hqs_e($detail['template'] ?? '') . '<br>';
        echo '<strong>Resultado:</strong> ' . (int)($detail['sent'] ?? 0) . ' enviados · '
            . (int)($detail['failed'] ?? 0) . ' fallos · ' . (int)($detail['total'] ?? 0) . ' en total</p>';
        echo '</div>';
        if (!empty($detail['html'])) {
            echo '<h3>El correo tal como salió</h3>';
            echo '<div class="card" style="background:#efe6d2">';
            echo '<iframe class="mail-preview" sandbox="" title="Vista previa del correo enviado" srcdoc="'
                . hqs_e((string)$detail['html']) . '"></iframe>';
            echo '</div>';
            echo '<p class="muted small">Copia de archivo con nombre de ejemplo y sin enlaces de baja reales; cada destinataria recibió el suyo personalizado.</p>';
        } else {
            echo '<div class="card muted">Este envío es anterior al archivo de correos: no se guardó copia del HTML.</div>';
        }
        $recipients = is_array($detail['recipients'] ?? null) ? $detail['recipients'] : [];
        echo '<h3>Destinatarias (' . count($recipients) . ')</h3>';
        if (!$recipients) {
            echo '<div class="card muted">Este envío no tiene detalle por destinataria guardado.</div>';
        } else {
            echo '<div class="table-wrap"><table><tr><th>Nombre</th><th>Correo</th><th>Estado</th><th>Detalle</th></tr>';
            foreach ($recipients as $recipient) {
                $ok = (($recipient['status'] ?? '') === 'sent');
                echo '<tr><td>' . hqs_e($recipient['name'] ?? '') . '</td>';
                echo '<td>' . hqs_e($recipient['email'] ?? '') . '</td>';
                echo '<td><span class="badge">' . ($ok ? 'Enviado' : 'Fallo') . '</span></td>';
                echo '<td>' . hqs_e($recipient['error'] ?? '') . '</td></tr>';
            }
            echo '</table></div>';
        }
    } else {
        $query = trim((string)($_GET['q'] ?? ''));
        echo '<div class="card"><form method="get" action="index.php">';
        echo '<input type="hidden" name="section" value="newsletter">';
        echo '<input type="hidden" name="view" value="envios">';
        echo '<label>Buscar por asunto, plantilla o marco</label>';
        echo '<input type="text" name="q" value="' . hqs_e($query) . '" placeholder="asunto, plantilla o marco">';
        echo '<button type="submit">Buscar</button>';
        if ($query !== '') {
            echo ' <a class="btn ghost" href="index.php?section=newsletter&view=envios">Ver todos</a>';
        }
        echo '</form></div>';
        $campaigns = array_reverse(hqs_campaigns());
        if ($query !== '') {
            $needle = strtolower($query);
            $campaigns = array_values(array_filter($campaigns, function ($campaign) use ($needle) {
                $haystack = strtolower((string)($campaign['subject'] ?? '') . ' '
                    . (string)($campaign['template'] ?? '') . ' '
                    . (string)($campaign['frame_name'] ?? ''));
                return strpos($haystack, $needle) !== false;
            }));
        }
        if (!$campaigns) {
            echo '<div class="card muted">' . ($query !== ''
                ? 'Ningún envío coincide con esa búsqueda.'
                : 'Todavía no se ha enviado ninguna carta. Cuando envíes una prueba o una campaña, quedará archivada aquí con su copia completa.') . '</div>';
        } else {
            echo '<div class="table-wrap"><table><tr><th>Fecha</th><th>Tipo</th><th>Asunto</th><th>Plantilla</th><th>Marco</th><th>Enviados</th><th>Fallos</th><th></th></tr>';
            foreach ($campaigns as $campaign) {
                echo '<tr><td>' . hqs_e(str_replace('T', ' ', substr((string)($campaign['date'] ?? ''), 0, 16))) . '</td>';
                echo '<td>' . (($campaign['type'] ?? '') === 'test' ? 'Prueba' : 'Campaña') . '</td>';
                echo '<td>' . hqs_e($campaign['subject'] ?? '') . '</td>';
                echo '<td>' . hqs_e($campaign['template'] ?? '') . '</td>';
                echo '<td>' . hqs_e($campaign['frame_name'] ?? 'Carta clásica crema') . '</td>';
                echo '<td>' . (int)($campaign['sent'] ?? 0) . ' / ' . (int)($campaign['total'] ?? 0) . '</td>';
                echo '<td>' . (int)($campaign['failed'] ?? 0) . '</td>';
                echo '<td><a class="btn ghost" href="index.php?section=newsletter&view=envios&campaign='
                    . urlencode((string)($campaign['id'] ?? '')) . '">Ver correo</a></td></tr>';
            }
            echo '</table></div>';
        }
    }

}

if ($section === 'gallery') {
    hqs_gallery_import_inbox();
    $items = hqs_gallery_items();
    $token = hqs_gallery_token();
    $uploadUrl = 'https://www.hogarquesana.com/admin/gallery-upload.php?token=' . urlencode($token);
    echo '<p class="kicker">Privado · Solo con tu sesión</p><h2>Galerías de los lentes</h2>';
    echo '<p class="muted">Fotos y videos de tus lentes Meta y de los lentes de mamá. Todo nace privado. Solo lo que marques «Hacer pública» se muestra en Galerías de la página web; por ahora no hay ninguna pública.</p>';
    echo '<div class="card"><h3 style="margin-top:0">Lentes de mamá</h3>';
    echo '<p>Ya tienes los lentes: toma la foto y guárdalos en el estuche.<br>Meta AI pasa las fotos al Android solo.<br>De ahí suben a esta galería, privadas.</p>';
    echo '<details class="lens-manual"><summary class="btn">Abrir manual</summary>';
    echo '<style>.lens-manual summary{cursor:pointer;display:inline-block}.lens-pages{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-top:16px}.lens-page{background:#FBF7EE;border:1px solid #B08D4F;padding:18px 14px;text-align:center}.lens-page b{display:block;font-size:30px;color:#571E28}.lens-page h4{margin:8px 0}.lens-page p{margin:0}</style>';
    echo '<div class="lens-pages">';
    echo '<div class="lens-page"><b>1</b><h4>Foto</h4><p>Mamá toma la foto con sus lentes.</p></div>';
    echo '<div class="lens-page"><b>2</b><h4>Estuche</h4><p>Guarda los lentes en el estuche, cerca del Android.</p></div>';
    echo '<div class="lens-page"><b>3</b><h4>Meta AI</h4><p>Abre Meta AI: Ajustes del dispositivo → Multimedia → Importación automática.</p></div>';
    echo '<div class="lens-page"><b>4</b><h4>Subida</h4><p>Abre el enlace privado de abajo y elige las fotos nuevas.</p></div>';
    echo '<div class="lens-page"><b>5</b><h4>Listo</h4><p>Aparecen aquí, privadas. Tú decides si alguna se hace pública.</p></div>';
    echo '</div></details>';
echo '<h4>Centro de sincronización: Lentes de mamá</h4>';
    echo '<p>Solo existen los lentes de mamá: usa su enlace privado en el teléfono. Todo nace privado.</p>';
    foreach (hqs_gallery_profiles() as $profileKey => $profileLabel) {
        $profileUrl = 'https://www.hogarquesana.com/admin/gallery-upload.php?profile=' . $profileKey . '&token=' . urlencode(hqs_gallery_token($profileKey));
        $last = hqs_gallery_last_upload($profileKey);
        $countProfile = 0;
        foreach ($items as $it) { if (($it['profile'] ?? 'mama') === $profileKey) { $countProfile++; } }
        echo '<div class="card" style="margin:14px 0"><h4 style="margin-top:0">' . hqs_e($profileLabel) . '</h4>';
        echo '<p class="small muted">Estado: ' . ($last !== '' ? 'última subida ' . hqs_e(substr($last, 0, 16)) . ' UTC' : 'todavía sin subidas') . ' · ' . $countProfile . ' archivo(s) en la galería.</p>';
        echo '<label>Enlace privado de ' . hqs_e($profileLabel) . ' (no lo compartas públicamente)</label>';
        echo '<input type="text" id="gallery-url-' . $profileKey . '" readonly value="' . hqs_e($profileUrl) . '" data-select-on-click>';
        echo '<div class="gallery-actions"><button type="button" data-copy-target="gallery-url-' . $profileKey . '">Copiar enlace privado</button>';
        echo '<a class="btn ghost" href="' . hqs_e($profileUrl) . '" target="_blank" rel="noopener">Probar subida</a></div>';
        echo '<p class="small muted" id="gallery-copy-' . $profileKey . '" aria-live="polite"></p>';
        echo '<form method="post" data-confirm="Se crea un enlace nuevo para ' . hqs_e($profileLabel) . ' y el anterior deja de funcionar. Hay que actualizar el atajo de ese teléfono. ¿Continuar?">' . hqs_csrf_field();
        echo '<input type="hidden" name="action" value="regenerate_gallery_token"><input type="hidden" name="profile" value="' . $profileKey . '">';
        echo '<button type="submit" class="ghost">Crear enlace nuevo</button></form></div>';
    }
    echo '</div>';

    echo '<div class="card"><h3 style="margin-top:0">Subir aquí</h3>';
    echo '<form method="post" enctype="multipart/form-data">' . hqs_csrf_field();
    echo '<input type="hidden" name="action" value="upload_gallery">';
    echo '<input type="hidden" name="profile" value="mama">';
    echo '<label>Fotos o videos (puedes elegir varios)</label>';
    echo '<input type="file" name="media[]" accept="image/*,video/mp4,video/quicktime,.heic,.heif" multiple required>';
    echo '<p class="small muted">JPG, PNG, WebP o HEIC hasta 25 MB; MP4 o MOV hasta 100 MB.</p>';
    echo '<button type="submit">Subir a la galería privada</button></form></div>';

    if ($items === []) {
        echo '<div class="empty"><strong>Todavía no hay fotos</strong><p>Cuando mamá comparta la primera desde sus lentes, aparecerá aquí.</p></div>';
    } else {
        echo '<div class="gallery-grid">';
        foreach ($items as $item) {
            $src = 'gallery-file.php?id=' . urlencode((string)$item['id']);
            $date = substr((string)($item['created_at'] ?? ''), 0, 10);
            echo '<figure class="gallery-card' . (!empty($item['hidden']) ? ' is-hidden' : '') . '">';
            if (($item['kind'] ?? '') === 'video') {
                echo '<video class="gallery-media" src="' . $src . '" controls preload="metadata" playsinline></video>';
            } elseif (in_array(strtolower(pathinfo((string)$item['file'], PATHINFO_EXTENSION)), ['heic','heif'], true)) {
                echo '<a class="gallery-media gallery-heic" href="' . $src . '" target="_blank" rel="noopener">HEIC<br><span>Ver o descargar</span></a>';
            } else {
                echo '<button type="button" class="gallery-thumb" data-gallery-open="' . $src . '" data-gallery-title="' . hqs_e($item['title'] ?? '') . '">';
                echo '<img class="gallery-media" src="' . $src . '" alt="' . hqs_e($item['title'] ?? 'Foto de mamá') . '" loading="lazy"></button>';
            }
            echo '<figcaption><strong>' . hqs_e($item['title'] ?? '') . '</strong>';
            echo '<span>' . hqs_e(hqs_gallery_profiles()[hqs_gallery_profile((string)($item['profile'] ?? 'mama'))]) . ' · ' . hqs_e($date) . ' · ' . (!empty($item['public']) ? 'Pública' : 'Privada') . (!empty($item['hidden']) ? ' · Oculto' : '') . '</span>';
            echo '<form method="post" class="gallery-rename">' . hqs_csrf_field();
            echo '<input type="hidden" name="action" value="rename_gallery"><input type="hidden" name="id" value="' . hqs_e($item['id']) . '">';
            echo '<input type="text" name="title" value="' . hqs_e($item['title'] ?? '') . '" aria-label="Título">';
            echo '<button type="submit" class="ghost">Guardar</button></form>';
            echo '<div class="gallery-actions"><a class="btn ghost" href="' . $src . '&download=1">Descargar</a>';
            echo '<form method="post">' . hqs_csrf_field() . '<input type="hidden" name="action" value="toggle_gallery">';
            echo '<input type="hidden" name="id" value="' . hqs_e($item['id']) . '">';
            echo '<button type="submit" class="ghost">' . (!empty($item['hidden']) ? 'Mostrar' : 'Ocultar') . '</button></form>';
            echo '<form method="post">' . hqs_csrf_field() . '<input type="hidden" name="action" value="toggle_gallery_public">';
            echo '<input type="hidden" name="id" value="' . hqs_e($item['id']) . '">';
            echo '<button type="submit" class="ghost">' . (!empty($item['public']) ? 'Hacer privada' : 'Hacer pública') . '</button></form>';
            echo '<form method="post" data-confirm="¿Borrar este archivo para siempre?">' . hqs_csrf_field();
            echo '<input type="hidden" name="action" value="delete_gallery"><input type="hidden" name="id" value="' . hqs_e($item['id']) . '">';
            echo '<button type="submit" class="danger">Borrar</button></form></div>';
            echo '</figcaption></figure>';
        }
        echo '</div>';
    }
    echo '<div class="gallery-lightbox" id="gallery-lightbox" hidden><button type="button" id="gallery-lightbox-close" aria-label="Cerrar">Cerrar</button>';
    echo '<img id="gallery-lightbox-img" alt=""><p id="gallery-lightbox-title"></p></div>';
}

if ($section === 'manual') {
    ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Marcellus&family=Jost:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
    .manual-wrap{max-width:860px;margin:0 auto}
    .manual-head{text-align:center;padding:10px 0 22px}
    .manual-seal{width:160px;height:160px;object-fit:contain;display:block;margin:0 auto 16px}
    .manual-head .kicker{color:#B08D4F}
    .manual-head h2{font-family:Marcellus,Georgia,serif;font-weight:400;letter-spacing:.06em;text-transform:uppercase;color:#122B21;font-size:clamp(26px,4.5vw,42px);margin:10px 0 6px}
    .manual-head p{font-family:'Cormorant Garamond',Georgia,serif;font-style:italic;font-size:21px;color:#571E28;margin:0}
    .manual-meta{display:flex;flex-wrap:wrap;gap:0;border:1px solid #B08D4F;background:#FBF7EE;margin:22px 0}
    .manual-meta div{flex:1 1 150px;padding:14px 16px;border-right:1px solid #E7DCC4}
    .manual-meta div:last-child{border-right:0}
    .manual-meta b{display:block;font-family:Jost,Arial,sans-serif;font-weight:500;font-size:11px;letter-spacing:.22em;text-transform:uppercase;color:#B08D4F;margin-bottom:5px}
    .manual-meta span{font-family:'Cormorant Garamond',Georgia,serif;font-size:18px;color:#211A12}
    .flip-stage{background:#0B1E16;border:1px solid #122B21;padding:clamp(12px,3vw,30px)}
    .flip-book{position:relative;margin:0 auto;width:min(620px,100%);aspect-ratio:1000/1415;perspective:1800px;background:#FBF7EE;box-shadow:0 24px 60px rgba(0,0,0,.45);overflow:hidden;transition:transform .32s ease,opacity .32s ease}.flip-book.spread{width:min(980px,100%);aspect-ratio:2000/1415}.flip-book.turn-next{transform:rotateY(-4deg);opacity:.55}.flip-book.turn-prev{transform:rotateY(4deg);opacity:.55}.flip-book::after{content:'';position:absolute;top:0;bottom:0;left:50%;width:28px;transform:translateX(-50%);background:linear-gradient(90deg,transparent,rgba(18,43,33,.22),transparent);z-index:2;pointer-events:none}
    @media (max-width:640px){.flip-book{max-height:none}}
    .flip-book img{position:absolute;top:0;left:0;width:100%;height:100%;object-fit:contain;background:#FBF7EE;display:block;user-select:none;-webkit-user-drag:none}.flip-book.spread img{width:50%}.flip-book.spread #flip-right{left:50%}
    .flip-leaf{position:absolute;inset:0;transform-style:preserve-3d;pointer-events:none;z-index:3}
    .flip-leaf img{backface-visibility:hidden}
    .flip-leaf .back{transform:rotateY(180deg)}
    .flip-leaf.go-next{transform-origin:left center;transition:transform .65s cubic-bezier(.3,.1,.3,1);transform:rotateY(-180deg)}
    .flip-leaf.go-prev{transform-origin:right center;transition:transform .65s cubic-bezier(.3,.1,.3,1);transform:rotateY(180deg)}
    .flip-zone{position:absolute;top:0;bottom:0;width:22%;z-index:4;background:transparent;border:0;cursor:pointer;padding:0}
    .flip-zone:hover{background:rgba(176,141,79,.10)}
    .flip-zone.prev{left:0}.flip-zone.next{right:0}
    .flip-bar{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:18px;flex-wrap:wrap}
    .flip-btn{font-family:Jost,Arial,sans-serif;letter-spacing:.18em;text-transform:uppercase;font-size:12px;background:transparent;color:#FBF7EE;border:1px solid #B08D4F;padding:12px 20px;cursor:pointer}
    .flip-btn:hover:not(:disabled){background:#571E28;border-color:#571E28}
    .flip-btn:disabled{opacity:.35;cursor:default}
    .flip-count{font-family:Jost,Arial,sans-serif;letter-spacing:.24em;font-size:12px;text-transform:uppercase;color:#C9A86A;text-align:center}
    .flip-progress{height:3px;background:rgba(251,247,238,.18);margin-top:14px}
    .flip-progress i{display:block;height:100%;background:#B08D4F;transition:width .4s}
    .manual-actions{display:flex;gap:12px;flex-wrap:wrap;justify-content:center;margin:24px 0 6px}
    .manual-actions .btn{font-family:Jost,Arial,sans-serif;letter-spacing:.18em;text-transform:uppercase;font-size:12px;padding:14px 26px}
    .manual-note{text-align:center;color:#6E6252;font-family:'Cormorant Garamond',Georgia,serif;font-size:17px;margin:12px 0 0}
    </style>
    <div class="manual-wrap">
      <div class="manual-head">
        <img class="manual-seal" src="manual-file.php?logo=1" alt="Sello oficial Hogar Que Sana by Betty">
        <p class="kicker">Hogar Que Sana · Identidad</p>
        <h2>Manual de Marca</h2>
        <p>El hogar también sana cuando tú vuelves a ti.</p>
      </div>
      <div class="manual-meta">
        <div><b>Edición</b><span>2026 · Revista editorial</span></div>
        <div><b>Páginas</b><span>25</span></div>
        <div><b>Colores</b><span>Verde Hogar · Vino · Dorado · Papel Marfil</span></div>
        <div><b>Fuentes</b><span>Marcellus · Cormorant Garamond · Jost</span></div>
      </div>
      <div class="flip-stage">
        <div class="flip-book" id="flip-book">
          <img id="flip-left" src="manual-file.php?page=1" alt="Manual de Marca Hogar Que Sana, página 1"><img id="flip-right" alt="" style="display:none">
          <button type="button" class="flip-zone prev" id="flip-zone-prev" aria-label="Página anterior"></button>
          <button type="button" class="flip-zone next" id="flip-zone-next" aria-label="Página siguiente"></button>
        </div>
        <div class="flip-bar">
          <button type="button" class="flip-btn" id="flip-prev">&#8592; Anterior</button>
          <div class="flip-count" id="flip-count">Página 1 de 25</div>
          <button type="button" class="flip-btn" id="flip-next">Siguiente &#8594;</button>
        </div>
        <div class="flip-progress"><i id="flip-progress" style="width:4%"></i></div>
      </div>
      <div class="manual-actions">
        <a class="btn" href="manual-file.php?pdf=1">Descargar PDF</a>
        <a class="btn ghost" href="manual-file.php?pdf=view" target="_blank" rel="noopener">Abrir PDF completo</a>
      </div>
      <p class="manual-note">Documento privado de la casa: solo se ve con tu sesión de administradora. Toca los bordes de la página, desliza o usa las flechas para hojear.</p>
    </div>
    <script src="assets/manual-flipbook.js?v=<?php echo is_file(__DIR__ . '/assets/manual-flipbook.js') ? filemtime(__DIR__ . '/assets/manual-flipbook.js') : '1'; ?>" defer></script>
    <?php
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
echo '<footer>Hogar Que Sana · Panel privado · ' . hqs_e(hqs_config()['admin_email']) . '</footer>';
echo '</div></div>';
echo '<script src="assets/admin.js?v=' . (is_file(__DIR__ . '/assets/admin.js') ? filemtime(__DIR__ . '/assets/admin.js') : '1') . '" defer></script>';
hqs_page_foot();
