<?php
declare(strict_types=1);

// Plantillas de newsletter y envío con Resend para Hogar Que Sana.
// Las plantillas viven en data/templates.json, la API key de Resend en
// data/resend.json (ambos protegidos por data/.htaccess, nunca en GitHub).

function hqs_templates_seed(): array {
    return [
        [
            'id' => 'la-carta-de-hoy',
            'name' => 'La carta de hoy',
            'subject' => 'La carta de hoy, desde mi hogar',
            'preheader' => 'Una carta breve para volver a ti, paso a paso.',
            'title' => 'La carta de hoy',
            'frame' => 'carta-clasica',
            'hero_url' => '',
            'hero_alt' => '',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'Hola, {{nombre}}. Edita este texto con tu carta de hoy: una idea, una historia breve, algo que te haya hecho volver a ti.'],
                ['type' => 'quote', 'text' => 'Escribe aquí la frase que quieres que se quede en su corazón.'],
                ['type' => 'paragraph', 'text' => 'Cierra con una invitación sencilla: responder a este correo, escuchar un episodio o pasar por la tienda.'],
                ['type' => 'button', 'text' => 'Visitar Hogar Que Sana', 'url' => 'https://www.hogarquesana.com/'],
            ],
            'updated_at' => '',
        ],
        [
            'id' => 'nuevo-episodio-musica',
            'name' => 'Nuevo episodio / música',
            'subject' => 'Nuevo episodio y música para tu hogar',
            'preheader' => 'Escucha el episodio nuevo y la música de ARWEN QUEEN.',
            'title' => 'Para escuchar en casa',
            'frame' => 'salvia-dorado',
            'hero_url' => '',
            'hero_alt' => '',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'Hola, {{nombre}}. Edita este texto contando el episodio nuevo o la canción que quieres compartir hoy.'],
                ['type' => 'button', 'text' => 'Ver episodios en YouTube', 'url' => 'https://www.youtube.com/@hogar_que_sana'],
                ['type' => 'button', 'text' => 'Escuchar en Spotify', 'url' => 'https://open.spotify.com/artist/1ZE2EzNsvP5ItBmuOGg82k'],
            ],
            'updated_at' => '',
        ],
        [
            'id' => 'tienda-libro',
            'name' => 'Tienda / libro',
            'subject' => '«De vuelta a mí» y la tienda de la casa',
            'preheader' => 'El libro original y las agendas, en la tienda de Hogar Que Sana.',
            'title' => 'De vuelta a mí',
            'frame' => 'portada-revista',
            'hero_url' => '',
            'hero_alt' => '',
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'Hola, {{nombre}}. Edita este texto presentando el libro o el producto de la tienda que quieres anunciar.'],
                ['type' => 'quote', 'text' => 'El día que decidí dejar de sobrevivir.'],
                ['type' => 'button', 'text' => 'Comprar el libro en Amazon', 'url' => 'https://www.amazon.com/dp/B0HN5M46XB'],
                ['type' => 'button', 'text' => 'Ver la tienda', 'url' => 'https://www.hogarquesana.com/'],
            ],
            'updated_at' => '',
        ],
    ];
}

// Marcos editoriales elegibles: la misma carta, seis presentaciones de lujo.
// Cada marco define paleta y carácter; el contenido (bloques) no cambia.
function hqs_frames(): array {
    return [
        'carta-clasica' => [
            'name' => 'Carta clásica crema',
            'description' => 'La carta íntima de la casa: papel crema, filete dorado y firma de Betty.',
            'bg' => '#efe6d2', 'page' => '#fffdf7', 'border' => '#d9cdb4',
            'masthead_bg' => '#123528', 'masthead_text' => '#f7f1e5', 'masthead_sub' => '#d9cdb4',
            'accent' => '#b98a2f', 'title' => '#123528', 'text' => '#2b2519', 'quote' => '#6e2434',
            'button_bg' => '#123528', 'button_text' => '#f7f1e5',
            'footer_bg' => '#123528', 'footer_text' => '#f7f1e5', 'footer_sub' => '#d9cdb4',
            'kicker' => 'La carta de la casa', 'hero' => false, 'masthead_align' => 'center',
        ],
        'masthead-verde' => [
            'name' => 'Masthead verde oscuro',
            'description' => 'Cabecera de revista en verde profundo con dorado, presencia editorial fuerte.',
            'bg' => '#e9e2cf', 'page' => '#fffdf7', 'border' => '#b98a2f',
            'masthead_bg' => '#0b241a', 'masthead_text' => '#f7f1e5', 'masthead_sub' => '#c9b98a',
            'accent' => '#b98a2f', 'title' => '#0b241a', 'text' => '#2b2519', 'quote' => '#123528',
            'button_bg' => '#b98a2f', 'button_text' => '#0b241a',
            'footer_bg' => '#0b241a', 'footer_text' => '#f7f1e5', 'footer_sub' => '#c9b98a',
            'kicker' => 'Hogar Que Sana · Edición de la casa', 'hero' => false, 'masthead_align' => 'center',
        ],
        'salvia-dorado' => [
            'name' => 'Salvia y dorado',
            'description' => 'Luminoso y relajante: verde salvia, crema y toques dorados, como la cocina de la casa.',
            'bg' => '#eef0e4', 'page' => '#fffef8', 'border' => '#cfd6bd',
            'masthead_bg' => '#aebfa3', 'masthead_text' => '#123528', 'masthead_sub' => '#33473a',
            'accent' => '#b98a2f', 'title' => '#123528', 'text' => '#33302a', 'quote' => '#5c6e52',
            'button_bg' => '#5c6e52', 'button_text' => '#fffef8',
            'footer_bg' => '#123528', 'footer_text' => '#f7f1e5', 'footer_sub' => '#cfd6bd',
            'kicker' => 'La carta de la casa', 'hero' => false, 'masthead_align' => 'center',
        ],
        'vino-editorial' => [
            'name' => 'Vino editorial',
            'description' => 'Vino profundo y dorado para cartas íntimas, lanzamientos y noches de tertulia.',
            'bg' => '#f0e4dd', 'page' => '#fffaf5', 'border' => '#d8bfae',
            'masthead_bg' => '#6e2434', 'masthead_text' => '#f7f1e5', 'masthead_sub' => '#e3c3b8',
            'accent' => '#b98a2f', 'title' => '#6e2434', 'text' => '#33241f', 'quote' => '#6e2434',
            'button_bg' => '#6e2434', 'button_text' => '#f7f1e5',
            'footer_bg' => '#4c1622', 'footer_text' => '#f7f1e5', 'footer_sub' => '#e3c3b8',
            'kicker' => 'Cartas que sanan', 'hero' => false, 'masthead_align' => 'center',
        ],
        'portada-revista' => [
            'name' => 'Portada de revista',
            'description' => 'Imagen grande de portada bajo la cabecera, como una revista de lujo. Pega la URL de la imagen de portada en la plantilla.',
            'bg' => '#efe6d2', 'page' => '#fffdf7', 'border' => '#d9cdb4',
            'masthead_bg' => '#123528', 'masthead_text' => '#f7f1e5', 'masthead_sub' => '#d9cdb4',
            'accent' => '#b98a2f', 'title' => '#123528', 'text' => '#2b2519', 'quote' => '#6e2434',
            'button_bg' => '#123528', 'button_text' => '#f7f1e5',
            'footer_bg' => '#123528', 'footer_text' => '#f7f1e5', 'footer_sub' => '#d9cdb4',
            'kicker' => 'Portada · Hogar Que Sana', 'hero' => true, 'masthead_align' => 'left',
        ],
        'minimalista-luminosa' => [
            'name' => 'Minimalista luminosa',
            'description' => 'Blanco cálido, líneas finas y mucho aire: elegante y serena, sin cabecera oscura.',
            'bg' => '#f7f3ea', 'page' => '#ffffff', 'border' => '#e4dcc9',
            'masthead_bg' => '#ffffff', 'masthead_text' => '#123528', 'masthead_sub' => '#8a7a5c',
            'accent' => '#b98a2f', 'title' => '#123528', 'text' => '#3a352c', 'quote' => '#6e2434',
            'button_bg' => '#ffffff', 'button_text' => '#123528',
            'footer_bg' => '#f7f3ea', 'footer_text' => '#123528', 'footer_sub' => '#8a7a5c',
            'kicker' => 'La carta de la casa', 'hero' => false, 'masthead_align' => 'left',
        ],
    ];
}

function hqs_frame(array $template): array {
    $frames = hqs_frames();
    $id = (string)($template['frame'] ?? 'carta-clasica');
    if (!isset($frames[$id])) {
        $id = 'carta-clasica';
    }
    return ['id' => $id] + $frames[$id];
}

function hqs_templates(): array {
    $templates = hqs_read_json('templates.json', null);
    if (!is_array($templates) || $templates === []) {
        return hqs_templates_seed();
    }
    $clean = [];
    foreach ($templates as $template) {
        if (is_array($template) && !empty($template['id']) && !empty($template['name'])) {
            $template['blocks'] = is_array($template['blocks'] ?? null) ? $template['blocks'] : [];
            $template['frame'] = isset(hqs_frames()[(string)($template['frame'] ?? '')])
                ? (string)$template['frame'] : 'carta-clasica';
            $template['hero_url'] = (string)($template['hero_url'] ?? '');
            $template['hero_alt'] = (string)($template['hero_alt'] ?? '');
            $clean[] = $template;
        }
    }
    return $clean !== [] ? $clean : hqs_templates_seed();
}

function hqs_find_template(string $id): ?array {
    foreach (hqs_templates() as $template) {
        if ((string)$template['id'] === $id) {
            return $template;
        }
    }
    return null;
}

// Formato de edición, un bloque por línea:
//   P: párrafo            CITA: frase
//   BOTON: texto | https://...     IMAGEN: https://... | texto alternativo
//   DIVISOR
function hqs_blocks_to_text(array $blocks): string {
    $lines = [];
    foreach ($blocks as $block) {
        $type = (string)($block['type'] ?? 'paragraph');
        if ($type === 'quote') {
            $lines[] = 'CITA: ' . (string)($block['text'] ?? '');
        } elseif ($type === 'button') {
            $lines[] = 'BOTON: ' . (string)($block['text'] ?? '') . ' | ' . (string)($block['url'] ?? '');
        } elseif ($type === 'image') {
            $lines[] = 'IMAGEN: ' . (string)($block['url'] ?? '') . ' | ' . (string)($block['alt'] ?? '');
        } elseif ($type === 'divider') {
            $lines[] = 'DIVISOR';
        } else {
            $lines[] = 'P: ' . (string)($block['text'] ?? '');
        }
    }
    return implode("\n", $lines);
}

function hqs_text_to_blocks(string $text): array {
    $blocks = [];
    foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        if (stripos($line, 'CITA:') === 0) {
            $blocks[] = ['type' => 'quote', 'text' => trim(substr($line, 5))];
        } elseif (stripos($line, 'BOTON:') === 0 || stripos($line, 'BOTÓN:') === 0) {
            $rest = trim(substr($line, strpos($line, ':') + 1));
            $parts = array_map('trim', explode('|', $rest, 2));
            $blocks[] = ['type' => 'button', 'text' => $parts[0] ?? 'Abrir', 'url' => $parts[1] ?? ''];
        } elseif (stripos($line, 'IMAGEN:') === 0) {
            $rest = trim(substr($line, 7));
            $parts = array_map('trim', explode('|', $rest, 2));
            $blocks[] = ['type' => 'image', 'url' => $parts[0] ?? '', 'alt' => $parts[1] ?? ''];
        } elseif (strtoupper($line) === 'DIVISOR') {
            $blocks[] = ['type' => 'divider'];
        } elseif (stripos($line, 'P:') === 0) {
            $blocks[] = ['type' => 'paragraph', 'text' => trim(substr($line, 2))];
        } else {
            $blocks[] = ['type' => 'paragraph', 'text' => $line];
        }
    }
    return $blocks;
}

function hqs_valid_email_url(string $url): bool {
    return (bool)preg_match('#^https://[^\s"\'<>]+$#i', $url);
}

function hqs_personalize(string $text, string $name, string $unsubscribeUrl): string {
    $first = trim(explode(' ', trim($name))[0] ?? '');
    $text = str_replace('{{nombre}}', $first !== '' ? $first : 'amiga', $text);
    return str_replace('{{unsubscribe_url}}', $unsubscribeUrl, $text);
}

// Renderiza el correo completo con el marco elegido: tablas + estilos inline,
// 600px, responsive. $name y $unsubscribeUrl personalizan cada envío.
function hqs_render_email(array $template, string $name, string $unsubscribeUrl): string {
    $f = hqs_frame($template);
    $subject = hqs_personalize((string)($template['subject'] ?? ''), $name, $unsubscribeUrl);
    $preheader = hqs_personalize((string)($template['preheader'] ?? ''), $name, $unsubscribeUrl);
    $title = hqs_personalize((string)($template['title'] ?? ''), $name, $unsubscribeUrl);
    $serif = "Georgia,'Times New Roman',Times,serif";
    $sans = "Arial,Helvetica,sans-serif";
    $align = ($f['masthead_align'] ?? 'center') === 'left' ? 'left' : 'center';

    // Portada de revista: imagen grande arriba (hero_url o primera imagen del cuerpo).
    $heroUrl = trim((string)($template['hero_url'] ?? ''));
    $heroAlt = (string)($template['hero_alt'] ?? '');
    $blocks = is_array($template['blocks'] ?? null) ? $template['blocks'] : [];
    if (!empty($f['hero']) && !hqs_valid_email_url($heroUrl)) {
        foreach ($blocks as $i => $block) {
            if (($block['type'] ?? '') === 'image' && hqs_valid_email_url((string)($block['url'] ?? ''))) {
                $heroUrl = (string)$block['url'];
                $heroAlt = (string)($block['alt'] ?? '');
                unset($blocks[$i]);
                break;
            }
        }
    }
    $heroRow = '';
    if (!empty($f['hero']) && hqs_valid_email_url($heroUrl)) {
        $heroRow = '<tr><td style="padding:0"><img src="' . hqs_e($heroUrl) . '" alt="'
            . hqs_e($heroAlt) . '" width="600" style="display:block;width:100%;max-width:600px;height:auto"></td></tr>'
            . '<tr><td height="4" bgcolor="' . $f['accent'] . '" style="font-size:0;line-height:0">&nbsp;</td></tr>';
    }

    $rows = '';
    foreach ($blocks as $block) {
        $type = (string)($block['type'] ?? 'paragraph');
        if ($type === 'quote') {
            $text = hqs_e(hqs_personalize((string)($block['text'] ?? ''), $name, $unsubscribeUrl));
            $rows .= '<tr><td class="hqs-pad" style="padding:10px 44px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">'
                . '<tr><td style="border-left:3px solid ' . $f['accent'] . ';padding:6px 0 6px 20px;font-family:' . $serif
                . ';font-size:21px;line-height:1.5;font-style:italic;color:' . $f['quote'] . '">' . $text . '</td></tr></table></td></tr>';
        } elseif ($type === 'button') {
            $url = (string)($block['url'] ?? '');
            if (!hqs_valid_email_url($url)) {
                continue;
            }
            $label = hqs_e(hqs_personalize((string)($block['text'] ?? 'Abrir'), $name, $unsubscribeUrl));
            $rows .= '<tr><td align="center" class="hqs-pad" style="padding:16px 44px">'
                . '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>'
                . '<td align="center" bgcolor="' . $f['button_bg'] . '" style="border:1px solid ' . $f['accent'] . '">'
                . '<a href="' . hqs_e($url) . '" target="_blank" style="display:inline-block;padding:15px 34px;'
                . 'font-family:' . $sans . ';font-size:12px;letter-spacing:3px;text-transform:uppercase;'
                . 'color:' . $f['button_text'] . ';text-decoration:none">' . $label . '</a>'
                . '</td></tr></table></td></tr>';
        } elseif ($type === 'image') {
            $url = (string)($block['url'] ?? '');
            if (!hqs_valid_email_url($url)) {
                continue;
            }
            $rows .= '<tr><td class="hqs-pad" style="padding:14px 44px"><img src="' . hqs_e($url) . '" alt="'
                . hqs_e((string)($block['alt'] ?? '')) . '" width="512" style="display:block;width:100%;'
                . 'max-width:512px;height:auto;border:1px solid ' . $f['border'] . '"></td></tr>';
        } elseif ($type === 'divider') {
            $rows .= '<tr><td class="hqs-pad" style="padding:18px 44px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">'
                . '<tr><td align="center" style="font-family:' . $serif . ';color:' . $f['accent'] . ';font-size:14px;letter-spacing:8px">'
                . '&#10022; &#10022; &#10022;</td></tr></table></td></tr>';
        } else {
            $text = hqs_e(hqs_personalize((string)($block['text'] ?? ''), $name, $unsubscribeUrl));
            if (trim($text) === '') {
                continue;
            }
            $rows .= '<tr><td class="hqs-pad" style="padding:8px 44px;font-family:' . $serif
                . ';font-size:17px;line-height:1.75;color:' . $f['text'] . '">' . $text . '</td></tr>';
        }
    }

    $footerLink = 'color:' . $f['footer_text'] . ';text-decoration:none;font-family:' . $sans
        . ';font-size:11px;letter-spacing:2px;text-transform:uppercase';
    return '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . hqs_e($subject) . '</title>'
        . '<style>@media only screen and (max-width:620px){.hqs-wrap{width:100%!important}'
        . '.hqs-pad{padding-left:24px!important;padding-right:24px!important}'
        . '.hqs-title{font-size:27px!important}.hqs-brand{font-size:31px!important}}</style></head>'
        . '<body style="margin:0;padding:0;background:' . $f['bg'] . '">'
        . '<div style="display:none;max-height:0;overflow:hidden;opacity:0">' . hqs_e($preheader) . '</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="' . $f['bg'] . '"><tr>'
        . '<td align="center" style="padding:28px 12px">'
        . '<table role="presentation" class="hqs-wrap" width="600" cellpadding="0" cellspacing="0" border="0" bgcolor="' . $f['page'] . '" style="width:600px;max-width:600px;border:1px solid ' . $f['border'] . '">'
        . '<tr><td align="' . $align . '" bgcolor="' . $f['masthead_bg'] . '" class="hqs-pad" style="padding:34px 44px 26px;border-bottom:4px solid ' . $f['accent'] . '">'
        . '<div style="font-family:' . $sans . ';font-size:10px;letter-spacing:5px;text-transform:uppercase;color:' . $f['accent'] . '">' . hqs_e($f['kicker']) . '</div>'
        . '<div class="hqs-brand" style="font-family:' . $serif . ';font-size:38px;line-height:1.15;color:' . $f['masthead_text'] . ';padding-top:10px">Hogar Que Sana</div>'
        . '<div style="font-family:' . $serif . ';font-size:15px;font-style:italic;color:' . $f['masthead_sub'] . ';padding-top:6px">por Betty L&oacute;pez</div>'
        . '</td></tr>'
        . $heroRow
        . '<tr><td class="hqs-pad" style="padding:36px 44px 6px">'
        . '<div style="font-family:' . $sans . ';font-size:10px;letter-spacing:4px;text-transform:uppercase;color:' . $f['accent'] . '">Hogar Que Sana &middot; Newsletter &middot; ' . hqs_e($f['name']) . '</div>'
        . '<h1 class="hqs-title" style="margin:12px 0 4px;font-family:' . $serif . ';font-size:34px;line-height:1.2;font-weight:normal;color:' . $f['title'] . '">'
        . hqs_e($title) . '</h1>'
        . '<table role="presentation" width="72" cellpadding="0" cellspacing="0" border="0"><tr>'
        . '<td height="3" bgcolor="' . $f['accent'] . '" style="font-size:0;line-height:0">&nbsp;</td></tr></table>'
        . '</td></tr>'
        . $rows
        . '<tr><td class="hqs-pad" style="padding:22px 44px 34px;font-family:' . $serif
        . ';font-size:17px;line-height:1.7;color:' . $f['text'] . '">Con cari&ntilde;o,<br>'
        . '<span style="font-size:22px;font-style:italic;color:' . $f['quote'] . '">Betty</span></td></tr>'
        . '<tr><td align="center" bgcolor="' . $f['footer_bg'] . '" class="hqs-pad" style="padding:26px 44px;border-top:4px solid ' . $f['accent'] . '">'
        . '<a href="https://www.hogarquesana.com/" target="_blank" style="' . $footerLink . '">La casa</a>'
        . '<span style="color:' . $f['accent'] . ';padding:0 10px">&middot;</span>'
        . '<a href="https://www.youtube.com/@hogar_que_sana" target="_blank" style="' . $footerLink . '">Episodios</a>'
        . '<span style="color:' . $f['accent'] . ';padding:0 10px">&middot;</span>'
        . '<a href="https://open.spotify.com/artist/1ZE2EzNsvP5ItBmuOGg82k" target="_blank" style="' . $footerLink . '">M&uacute;sica</a>'
        . '<span style="color:' . $f['accent'] . ';padding:0 10px">&middot;</span>'
        . '<a href="https://www.instagram.com/hogar_que_sana" target="_blank" style="' . $footerLink . '">Instagram</a>'
        . '<div style="font-family:' . $sans . ';font-size:11px;line-height:1.7;color:' . $f['footer_sub'] . ';padding-top:16px">'
        . 'Hogar Que Sana · hogarquesana.com<br>Recibes esta carta porque te registraste en hogarquesana.com.<br>'
        . '<a href="' . hqs_e($unsubscribeUrl) . '" style="color:' . $f['footer_sub'] . ';text-decoration:underline">Cancelar suscripción / Unsubscribe</a>'
        . '</div></td></tr>'
        . '</table></td></tr></table></body></html>';
}

function hqs_render_email_text(array $template, string $name, string $unsubscribeUrl): string {
    $lines = ['HOGAR QUE SANA · La carta de la casa', ''];
    $lines[] = hqs_personalize((string)($template['title'] ?? ''), $name, $unsubscribeUrl);
    $lines[] = '';
    foreach (($template['blocks'] ?? []) as $block) {
        $type = (string)($block['type'] ?? 'paragraph');
        if ($type === 'button' && hqs_valid_email_url((string)($block['url'] ?? ''))) {
            $lines[] = hqs_personalize((string)($block['text'] ?? 'Abrir'), $name, $unsubscribeUrl)
                . ': ' . (string)$block['url'];
        } elseif ($type === 'divider') {
            $lines[] = '---';
        } elseif ($type === 'quote' || $type === 'paragraph') {
            $lines[] = hqs_personalize((string)($block['text'] ?? ''), $name, $unsubscribeUrl);
        }
        $lines[] = '';
    }
    $lines[] = 'Con cariño, Betty';
    $lines[] = 'https://www.hogarquesana.com/';
    $lines[] = 'Cancelar suscripción / Unsubscribe: ' . $unsubscribeUrl;
    return implode("\n", $lines);
}

function hqs_resend_settings(): array {
    $settings = hqs_read_json('resend.json', []);
    $defaults = [
        'api_key' => '',
        'from' => 'Betty de Hogar Que Sana <carta@hogarquesana.com>',
        'reply_to' => 'hogarquesana@gmail.com',
    ];
    return array_merge($defaults, is_array($settings) ? $settings : []);
}

function hqs_resend_masked_key(): string {
    $key = (string)hqs_resend_settings()['api_key'];
    if ($key === '') {
        return '';
    }
    return '••••' . substr($key, -4);
}

// Envía un correo con Resend. Devuelve [ok, errorSinSecretos].
function hqs_resend_send(array $settings, string $to, string $subject, string $html, string $text, string $unsubscribeUrl): array {
    $key = trim((string)($settings['api_key'] ?? ''));
    if ($key === '') {
        return [false, 'Falta la API key de Resend en Ajustes de envío.'];
    }
    if (!function_exists('curl_init')) {
        return [false, 'El hosting no tiene cURL activo; pide a Namecheap que lo active.'];
    }
    $payload = [
        'from' => (string)$settings['from'],
        'to' => [$to],
        'subject' => $subject,
        'html' => $html,
        'text' => $text,
        'headers' => ['List-Unsubscribe' => '<' . $unsubscribeUrl . '>', 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click'],
    ];
    if (!empty($settings['reply_to'])) {
        $payload['reply_to'] = (string)$settings['reply_to'];
    }
    $ch = curl_init('https://api.resend.com/emails');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $key,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    if ($body === false || $status === 0) {
        return [false, 'No se pudo conectar con Resend' . ($curlError !== '' ? ': ' . $curlError : '.')];
    }
    if ($status >= 200 && $status < 300) {
        return [true, ''];
    }
    $decoded = json_decode((string)$body, true);
    $message = is_array($decoded) ? (string)($decoded['message'] ?? '') : '';
    // Nunca devolver la key ni el cuerpo crudo completo.
    $message = str_replace($key, '•••', $message);
    return [false, 'Resend respondió ' . $status . ($message !== '' ? ': ' . mb_substr($message, 0, 180) : '.')];
}

function hqs_campaigns(): array {
    $campaigns = hqs_read_json('campaigns.json', []);
    if (!is_array($campaigns)) {
        return [];
    }
    // Compatibilidad: envíos antiguos sin id reciben uno estable por posición.
    foreach ($campaigns as $i => $campaign) {
        if (is_array($campaign) && empty($campaign['id'])) {
            $campaigns[$i]['id'] = 'envio-' . ($i + 1);
        }
    }
    return $campaigns;
}

function hqs_find_campaign(string $id): ?array {
    foreach (hqs_campaigns() as $campaign) {
        if (is_array($campaign) && (string)($campaign['id'] ?? '') === $id) {
            return $campaign;
        }
    }
    return null;
}

function hqs_log_campaign(array $entry): void {
    $campaigns = hqs_campaigns();
    $campaigns[] = $entry;
    hqs_write_json('campaigns.json', array_values($campaigns));
}
