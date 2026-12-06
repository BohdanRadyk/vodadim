<?php
/**
 * SVG-іконки (лінійні, 24×24), бутлі, помпа, кулер і карта зон — з дизайн-системи макета ЛР3.
 */
if (!defined('ABSPATH')) exit;

function vd_icons() {
    static $p = [
        'drop' => '<path d="M12 2.5s-6.5 7.2-6.5 12A6.5 6.5 0 0 0 12 21a6.5 6.5 0 0 0 6.5-6.5c0-4.8-6.5-12-6.5-12z"/>',
        'truck' => '<path d="M1 6h13v10H1z"/><path d="M14 9h4l3 3v4h-7z"/><circle cx="5.5" cy="17.5" r="1.8"/><circle cx="17.5" cy="17.5" r="1.8"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'shield' => '<path d="M12 2.5 4 6v6c0 5 3.4 8.4 8 9.5 4.6-1.1 8-4.5 8-9.5V6z"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
        'cal' => '<rect x="3" y="4.5" width="18" height="16" rx="2.5"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.2-4 4.2-6 8-6s6.8 2 8 6"/>',
        'cart' => '<path d="M3 4h2.5l2.2 11h10.6L20.5 7H7"/><circle cx="9" cy="19.5" r="1.4"/><circle cx="17" cy="19.5" r="1.4"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.6 2.6 3.8 5.6 3.8 9s-1.2 6.4-3.8 9c-2.6-2.6-3.8-5.6-3.8-9S9.4 5.6 12 3z"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'phone' => '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2z"/>',
        'pin' => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'check' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'pause' => '<rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/>',
        'skip' => '<path d="m5 5 9 7-9 7z"/><path d="M18 5v14"/>',
        'box' => '<path d="m3 7.5 9-4.5 9 4.5v9L12 21l-9-4.5z"/><path d="m3 7.5 9 4.5 9-4.5M12 12v9"/>',
        'repeat' => '<path d="M17 2.5 20.5 6 17 9.5"/><path d="M3.5 11V9.5A3.5 3.5 0 0 1 7 6h13.5"/><path d="M7 21.5 3.5 18 7 14.5"/><path d="M20.5 13v1.5a3.5 3.5 0 0 1-3.5 3.5H3.5"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'chev' => '<path d="m6 9 6 6 6-6"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'minus' => '<path d="M5 12h14"/>',
        'home' => '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
        'list' => '<path d="M8 6h13M8 12h13M8 18h13"/><circle cx="3.5" cy="6" r="1"/><circle cx="3.5" cy="12" r="1"/><circle cx="3.5" cy="18" r="1"/>',
        'map' => '<path d="m9 4-6 2.5v13L9 17l6 2.5 6-2.5v-13L15 6.5z"/><path d="M9 4v13M15 6.5v13"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 6-7"/>',
        'news' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h10M7 12h10M7 16h6"/>',
        'tag' => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.5"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.9-3.4 3.4-5 6.5-5s5.6 1.6 6.5 5"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18.5 15.3c1.6.7 2.6 2.2 3 4.7"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'edit' => '<path d="M4 20h4L19 9l-4-4L4 16z"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'bell' => '<path d="M6 9a6 6 0 0 1 12 0c0 6 2.5 7.5 2.5 7.5h-17S6 15 6 9z"/><path d="M10 20a2 2 0 0 0 4 0"/>',
        'filter' => '<path d="M3 5h18l-7 8.5V20l-4-2v-4.5z"/>',
        'logout' => '<path d="M15 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4M10 16l4-4-4-4M14 12H3"/>',
        'star' => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
        'leaf' => '<path d="M5 19C5 10 11 5 20 4c0 9-5 15-14 15z"/><path d="M5 19 13 11"/>',
        'flask' => '<path d="M9 3h6M10 3v6L4.5 19a1.5 1.5 0 0 0 1.3 2h12.4a1.5 1.5 0 0 0 1.3-2L14 9V3"/><path d="M7 15h10"/>',
    ];
    return $p;
}

/** Іконка: vd_ic('cart', '#FFFFFF', 18) */
function vd_ic($name, $color = '#0A6CFF', $size = 22, $sw = 1.8) {
    $p = vd_icons();
    if (!isset($p[$name])) return '';
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="' . $color . '" stroke-width="' . $sw . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p[$name] . '</svg>';
}

/** Бутель з водою: vd_bottle(19, 200) — пропорції залежать від об'єму */
function vd_bottle($liters = 19, $h = 200, $label = null) {
    $w = [19 => 0.62, 11 => 0.55, 6 => 0.48][(int) $liters] ?? 0.55;
    $W = (int) ($h * $w); $H = (int) $h;
    $vb = (int) (100 / $w);
    static $n = 0; $n++;
    $gid = 'vdb' . $liters . '_' . $h . '_' . $n;
    $label = $label ?? ($liters . ' ' . t('л', 'L'));
    $a = (int) ($vb * 0.45); $b = (int) ($vb * 0.62); $c = (int) ($vb * 0.78); $d = (int) ($vb * 0.4); $e = (int) ($vb * 0.5);
    return '<svg width="' . $W . '" height="' . $H . '" viewBox="0 0 100 ' . $vb . '" fill="none" aria-hidden="true">'
        . '<defs><linearGradient id="' . $gid . '" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#7CC4FF"/><stop offset=".45" stop-color="#D6EEFF"/><stop offset="1" stop-color="#5AA8F5"/></linearGradient>'
        . '<linearGradient id="' . $gid . 'w" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#3D9BFF"/><stop offset="1" stop-color="#0A6CFF"/></linearGradient></defs>'
        . '<rect x="38" y="0" width="24" height="10" rx="3" fill="#0A6CFF"/><rect x="40" y="9" width="20" height="10" rx="2" fill="#8CCBFF"/>'
        . '<path d="M40 18 C40 26 10 28 8 40 L8 ' . ($vb - 10) . ' C8 ' . ($vb - 3) . ' 14 ' . $vb . ' 22 ' . $vb . ' L78 ' . $vb . ' C86 ' . $vb . ' 92 ' . ($vb - 3) . ' 92 ' . ($vb - 10) . ' L92 40 C90 28 60 26 60 18 Z" fill="url(#' . $gid . ')"/>'
        . '<path d="M8 ' . $a . ' L92 ' . $a . ' L92 ' . ($vb - 10) . ' C92 ' . ($vb - 3) . ' 86 ' . $vb . ' 78 ' . $vb . ' L22 ' . $vb . ' C14 ' . $vb . ' 8 ' . ($vb - 3) . ' 8 ' . ($vb - 10) . ' Z" fill="url(#' . $gid . 'w)" opacity=".55"/>'
        . '<rect x="8" y="' . $b . '" width="84" height="4" fill="#FFFFFF" opacity=".55"/><rect x="8" y="' . $c . '" width="84" height="4" fill="#FFFFFF" opacity=".55"/>'
        . '<rect x="20" y="44" width="8" height="' . $d . '" rx="4" fill="#FFFFFF" opacity=".7"/><rect x="34" y="' . $e . '" width="32" height="16" rx="4" fill="#FFFFFF" opacity=".9"/>'
        . '<text x="50" y="' . ($e + 12) . '" font-family="Inter" font-size="10" font-weight="800" fill="#0A6CFF" text-anchor="middle">' . esc_html($label) . '</text></svg>';
}

function vd_cooler($h = 200) {
    return '<svg width="' . (int) ($h * 0.5) . '" height="' . (int) $h . '" viewBox="0 0 100 200" fill="none" aria-hidden="true">'
        . '<rect x="18" y="70" width="64" height="126" rx="10" fill="#E9F1FB" stroke="#C9D8EA" stroke-width="2"/>'
        . '<rect x="28" y="95" width="44" height="34" rx="6" fill="#FFFFFF" stroke="#C9D8EA" stroke-width="2"/>'
        . '<rect x="36" y="104" width="8" height="12" rx="2" fill="#0A6CFF"/><rect x="56" y="104" width="8" height="12" rx="2" fill="#F04438"/>'
        . '<rect x="28" y="150" width="44" height="6" rx="3" fill="#C9D8EA"/>'
        . '<path d="M44 70 C44 62 22 60 22 46 L22 14 C22 6 28 2 36 2 L64 2 C72 2 78 6 78 14 L78 46 C78 60 56 62 56 70 Z" fill="#9FD1FF" opacity=".85"/>'
        . '<rect x="30" y="16" width="6" height="34" rx="3" fill="#FFFFFF" opacity=".7"/></svg>';
}

function vd_pump($h = 120) {
    return '<svg width="' . (int) ($h * 0.7) . '" height="' . (int) $h . '" viewBox="0 0 70 120" fill="none" aria-hidden="true">'
        . '<rect x="22" y="40" width="26" height="76" rx="8" fill="#E9F1FB" stroke="#C9D8EA" stroke-width="2"/>'
        . '<rect x="14" y="22" width="42" height="22" rx="8" fill="#0A6CFF"/>'
        . '<path d="M50 30 L66 30 L66 40" stroke="#0A6CFF" stroke-width="5" stroke-linecap="round"/>'
        . '<rect x="30" y="4" width="10" height="20" rx="3" fill="#3D9BFF"/></svg>';
}

/** Зображення товару: фото з медіатеки (якщо додано) або намальований бутель / помпа / кулер */
function vd_product_image($post, $h = 200) {
    $post = get_post($post);
    if (has_post_thumbnail($post)) return get_the_post_thumbnail($post, 'medium_large', ['style' => 'max-height:' . (int) $h . 'px;width:auto;height:auto', 'alt' => esc_attr(vd_tr($post, 'title'))]);
    $cat = vd_product_cat($post);
    $vol = (int) get_post_meta($post->ID, 'vd_volume', true);
    if ($cat === 'pump') return vd_pump((int) ($h * 0.75));
    if ($cat === 'cooler') return vd_cooler($h);
    $vol = in_array($vol, [6, 11, 19], true) ? $vol : 19;
    return vd_bottle($vol, $vol === 19 ? $h : ($vol === 11 ? (int) ($h * 0.88) : (int) ($h * 0.74)));
}

/** Полігони районів на схемі Львова (координати з макета ЛР3) */
function vd_map_shapes() {
    return [
        'shevchenkivskyi' => ['150,30 420,20 470,130 330,170 230,160 140,120', 300, 95],
        'zaliznychnyi'    => ['40,150 140,120 230,160 220,290 120,320 30,260', 128, 225],
        'halytskyi'       => ['230,160 330,170 350,260 270,300 220,290', 283, 230],
        'lychakivskyi'    => ['330,170 470,130 570,190 560,320 420,300 350,260', 465, 240],
        'frankivskyi'     => ['120,320 220,290 270,300 280,410 160,430 100,380', 190, 368],
        'sykhivskyi'      => ['270,300 350,260 420,300 560,320 500,430 280,410', 410, 365],
    ];
}

/** Карта зон доставки: колір району = колір його зони (задається в адмін-панелі) */
function vd_map($sel = null, $labels = true) {
    $d = vd_districts();
    $s = '<svg class="map-svg" width="652" height="500" viewBox="0 0 600 460" fill="none" role="img" aria-label="' . esc_attr(t('Карта зон доставки Львова', 'Lviv delivery zones map')) . '">'
       . '<rect width="600" height="460" rx="18" fill="#EEF4FA"/>'
       . '<path d="M0 205 C120 190 200 240 300 222 C420 200 480 250 600 236" stroke="#FFFFFF" stroke-width="10" opacity=".9"/>'
       . '<path d="M290 0 C300 120 270 300 300 460" stroke="#FFFFFF" stroke-width="7" opacity=".9"/>';
    $txt = '';
    foreach (vd_map_shapes() as $slug => [$pts, $x, $y]) {
        if (!isset($d[$slug])) continue;
        $r = $d[$slug];
        $on = ($r['ua'] === $sel || $slug === $sel);
        $color = $r['color'] ?: '#A8D2FF';
        $s .= '<polygon data-district="' . esc_attr($r['ua']) . '" points="' . $pts . '" fill="' . esc_attr($color) . '" fill-opacity="' . ($on ? '0.95' : '0.75') . '" stroke="' . ($on ? '#0B1F3A' : '#FFFFFF') . '" stroke-width="3" stroke-linejoin="round"><title>' . esc_html(vd_en() ? $r['en'] : $r['ua']) . '</title></polygon>';
        if ($labels) $txt .= '<text x="' . $x . '" y="' . $y . '" font-family="Inter" font-size="13" font-weight="700" fill="' . (vd_is_dark($color) ? '#FFFFFF' : '#0B1F3A') . '" text-anchor="middle" pointer-events="none">' . esc_html(vd_en() ? $r['en'] : $r['ua']) . '</text>';
    }
    return $s . $txt . '<circle cx="285" cy="200" r="16" fill="#FFFFFF" pointer-events="none"/><circle cx="285" cy="200" r="10" fill="#FF8A3D" pointer-events="none"/></svg>';
}

function vd_is_dark($hex) {
    $hex = ltrim((string) $hex, '#');
    if (strlen($hex) !== 6) return false;
    [$r, $g, $b] = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    return (0.299 * $r + 0.587 * $g + 0.114 * $b) < 170;
}
