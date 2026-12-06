<?php
/** Повторювані блоки сторінок (розмітка — з верстки ЛР4) */
if (!defined('ABSPATH')) exit;

function vd_logo() {
    return '<a class="logo" href="' . esc_url(vd_url('')) . '" aria-label="ВодаДім — ' . esc_attr(t('на головну', 'home')) . '"><span class="logo-mark">' . vd_ic('drop', '#FFFFFF', 22, 2) . '</span><span>' . t('Вода<b>Дім</b>', 'Voda<b>Dim</b>') . '</span></a>';
}

function vd_lang_switch() {
    $o = esc_url(vd_other_lang_url());
    if (!vd_en()) return '<div class="lang"><a class="on" aria-current="true">UA</a><a href="' . $o . '" hreflang="en">EN</a></div>';
    return '<div class="lang"><a href="' . $o . '" hreflang="uk">UA</a><a class="on" aria-current="true">EN</a></div>';
}

function vd_nav_items() {
    return [['catalog', t('Вода', 'Water')], ['subscriptions', t('Підписки', 'Subscriptions')], ['zones', t('Зони доставки', 'Delivery zones')], ['news', t('Новини', 'News')], ['contacts', t('Контакти', 'Contacts')]];
}
function vd_current_slug() {
    if (is_singular('vd_product')) return 'catalog';
    if (is_home() || is_singular('post')) return 'news';
    if (is_page()) return get_post_field('post_name', get_queried_object_id());
    return '';
}

/** Хлібні крихти з мікророзміткою schema.org */
function vd_crumbs($items) {
    $li = [];
    foreach (array_values($items) as $i => [$name, $href]) {
        $inner = $href ? '<a itemprop="item" href="' . esc_url($href) . '"><span itemprop="name">' . $name . '</span></a>' : '<b itemprop="name">' . $name . '</b>';
        $li[] = '<span itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">' . $inner . '<meta itemprop="position" content="' . ($i + 1) . '"></span>';
    }
    return '<nav class="crumbs" aria-label="breadcrumbs" itemscope itemtype="https://schema.org/BreadcrumbList">' . implode(' / ', $li) . '</nav>';
}

function vd_page_head($title, $lead, $crumb) {
    return '<div class="page-head"><div class="container">' . vd_crumbs([[t('Головна', 'Home'), vd_url('')], [$crumb, null]]) . '<h1 class="h2">' . $title . '</h1><p class="lead">' . $lead . '</p></div></div>';
}

/** Картка товару */
function vd_card_product($p, $small = false) {
    $badge = vd_tr($p, 'badge');
    $bc = ['orange' => 'pill-orange', 'green' => 'pill-green', 'blue' => 'pill-blue'][get_post_meta($p->ID, 'vd_badge_color', true)] ?? 'pill-orange';
    $tg = $badge ? '<span class="pill ' . $bc . ' tag">' . esc_html($badge) . '</span>' : '';
    $price = (int) get_post_meta($p->ID, 'vd_price', true);
    $old = (int) get_post_meta($p->ID, 'vd_old_price', true);
    $od = $old ? '<span class="old">' . vd_money($old) . '</span>' : '';
    $h = $small ? 170 : 200;
    $url = esc_url(vd_product_url($p));
    $title = esc_html(vd_tr($p, 'title'));
    $vol = (int) get_post_meta($p->ID, 'vd_volume', true);
    $stock = get_post_meta($p->ID, 'vd_stock', true) !== '0';
    $btn = $stock
        ? '<button class="btn btn-primary btn-sm" data-add="' . esc_attr(vd_product_code($p)) . '">' . vd_ic('cart', '#FFFFFF', 18) . t('У кошик', 'Add') . '</button>'
        : '<span class="pill pill-gray">' . t('Немає в наявності', 'Out of stock') . '</span>';
    return '<article class="card prod" data-cat="' . esc_attr(vd_product_cat($p)) . '" data-vol="' . $vol . '" data-price="' . $price . '">' . $tg
        . '<a class="prod-img" href="' . $url . '" aria-label="' . esc_attr(vd_tr($p, 'title')) . '">' . vd_product_image($p, $h) . '</a>'
        . '<h3 class="h3"' . ($small ? ' style="font-size:19px"' : '') . '><a href="' . $url . '">' . $title . '</a></h3><p class="desc">' . esc_html(vd_tr($p, 'excerpt')) . '</p>'
        . '<div class="prod-foot"><div class="price"' . ($small ? ' style="font-size:24px"' : '') . '>' . vd_money($price) . $od . '</div>' . $btn . '</div></article>';
}
function vd_product_cards($limit = -1, $small = false, $exclude = 0) {
    $o = ''; $n = 0;
    foreach (vd_products() as $p) {
        if ($p->ID === $exclude) continue;
        if ($limit > 0 && $n >= $limit) break;
        $o .= vd_card_product($p, $small); $n++;
    }
    return $o;
}

/** Тарифи підписки */
function vd_plans_section($head = true) {
    $cards = '';
    foreach (vd_plans() as $pl) {
        $hot = get_post_meta($pl->ID, 'vd_popular', true) === '1';
        $col = $hot ? '#5EE9A6' : '#12B76A';
        $feats = array_filter(array_map('trim', preg_split('/\r?\n/', (string) vd_tr($pl, 'features'))));
        $lis = '';
        foreach ($feats as $f) $lis .= '<li>' . vd_ic('check', $col, 18, 2.4) . esc_html($f) . '</li>';
        $badge = $hot ? '<span class="pill" style="background:#FF8A3D;color:#fff">' . t('Популярний', 'Popular') . '</span>' : '';
        $save = (int) get_post_meta($pl->ID, 'vd_save', true);
        $cards .= '<div class="card plan ' . ($hot ? 'hot' : '') . '"><div class="plan-top"><h3 class="h3">' . esc_html(vd_tr($pl, 'title')) . '</h3>' . $badge . '</div><p class="muted" style="margin-top:6px">' . esc_html(vd_tr($pl, 'sub')) . '</p>'
            . '<div class="plan-price">' . number_format((int) get_post_meta($pl->ID, 'vd_price', true), 0, ',', ' ') . ' ₴<small> / ' . t('міс', 'mo') . '</small></div>'
            . ($save ? '<span class="save">' . t('економія ', 'save ') . $save . '%</span>' : '') . '<ul>' . $lis . '</ul>'
            . '<a class="btn ' . ($hot ? 'btn-primary' : 'btn-ghost') . '" href="' . esc_url(vd_url('subscriptions?plan=' . $pl->ID . '#setup')) . '">' . t('Оформити підписку', 'Subscribe') . '</a></div>';
    }
    $h = $head ? '<div class="sec-head"><div><span class="eyebrow">' . t('Підписки', 'Subscriptions') . '</span><h2 class="h2" style="margin-top:16px">' . t('Вода за розкладом — дешевше', 'Scheduled water costs less') . '</h2><p class="lead">' . t('Оберіть частоту доставки. Змінити, призупинити чи скасувати можна будь-коли в особистому кабінеті.', 'Choose how often we deliver. Change, pause or cancel any time in your account.') . '</p></div></div>' : '';
    return '<section class="section" style="padding-top:' . ($head ? 96 : 56) . 'px"><div class="container">' . $h . '<div class="plans">' . $cards . '</div></div></section>';
}

/** Картки зон (справа від карти) */
function vd_zone_cards($sel = 1) {
    $o = '';
    foreach (vd_zones() as $n => $z) {
        $names = implode(', ', array_map(function ($t) { return vd_en() ? (get_term_meta($t->term_id, 'vd_name_en', true) ?: $t->name) : $t->name; }, $z['districts']));
        $o .= '<div class="card zone ' . ($n == $sel ? 'sel' : '') . '" data-zone="' . $n . '" tabindex="0"><span class="zdot" style="background:' . esc_attr($z['color']) . '"></span><div class="zt"><b>' . esc_html($z['title']) . '</b><span>' . esc_html($names) . '</span></div>'
            . '<div class="zr"><b>' . t('до', 'up to') . ' ' . $z['t'] . ' ' . t('год', 'h') . '</b><span>' . t('від', 'from') . ' ' . vd_money($z['min']) . '</span></div></div>';
    }
    return $o;
}

/** Таблиця «Райони та час доставки» */
function vd_district_rows() {
    $o = '';
    foreach (vd_zones() as $n => $z) foreach ($z['districts'] as $t) {
        $name = vd_en() ? (get_term_meta($t->term_id, 'vd_name_en', true) ?: $t->name) : $t->name;
        $o .= '<tr><td><b style="font-weight:600">' . esc_html($name) . '</b></td><td><span class="pill" style="background:' . esc_attr($z['color']) . '22;color:' . ($n < 3 ? '#0652CC' : '#0B1F3A') . '">' . esc_html($z['title']) . '</span></td><td>' . t('до', 'up to') . ' ' . $z['t'] . ' ' . t('год', 'h') . '</td><td>' . esc_html($z['slots']) . '</td><td>' . vd_money($z['min']) . '</td></tr>';
    }
    return $o;
}

/** Підказки вулиць для полів адреси */
function vd_streets_datalist() {
    $o = '<datalist id="streets">';
    $seen = [];
    foreach (vd_districts() as $d) foreach ($d['streets'] as $s) {
        $cyr = (bool) preg_match('/[\x{0400}-\x{04FF}]/u', $s);
        if (vd_en() === $cyr || isset($seen[$s])) continue;
        $seen[$s] = 1;
        $o .= '<option value="' . esc_attr(vd_en() ? ucwords($s) . ' St.' : 'вул. ' . mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1)) . '">';
    }
    return $o . '</datalist>';
}

function vd_items_line($items) {
    $o = [];
    foreach ($items as $code => $q) {
        $p = vd_product_by_code($code);
        $o[] = (int) $q . ' × ' . ($p ? vd_tr($p, 'title') : $code);
    }
    return implode(', ', $o);
}

function vd_status_pill($st) {
    $s = vd_order_statuses()[$st] ?? vd_order_statuses()['new'];
    return '<span class="pill ' . $s[1] . '">' . $s[0] . '</span>';
}

function vd_plan_chips($sel) {
    $o = '';
    foreach (vd_plans() as $p) {
        $label = esc_attr(vd_tr($p, 'title'));
        $o .= '<button type="button" class="chip ' . ($sel && $p->ID === $sel->ID ? 'on' : '') . '" data-plan="' . $p->ID . '" data-price="' . (int) get_post_meta($p->ID, 'vd_price', true) . '" data-label="' . $label . '">' . $label . '</button>';
    }
    return $o;
}
