<?php
/**
 * Дві мовні версії: українська (корінь сайту) та англійська (/en/...).
 * Тексти шаблонів — функцією t('укр', 'eng'); вміст записів — поля «… (EN)» у адмін-панелі.
 */
if (!defined('ABSPATH')) exit;

add_filter('query_vars', function ($v) { $v[] = 'vd_lang'; return $v; });

function vd_rewrite_rules() {
    $front = (int) get_option('page_on_front');
    add_rewrite_rule('^en/?$', $front ? 'index.php?page_id=' . $front . '&vd_lang=en' : 'index.php?vd_lang=en', 'top');
    add_rewrite_rule('^en/product/([^/]+)/?$', 'index.php?vd_product=$matches[1]&vd_lang=en', 'top');
    add_rewrite_rule('^en/news/page/([0-9]+)/?$', 'index.php?pagename=news&paged=$matches[1]&vd_lang=en', 'top');
    add_rewrite_rule('^en/([0-9]{4})/([0-9]{2})/([^/]+)/?$', 'index.php?year=$matches[1]&monthnum=$matches[2]&name=$matches[3]&vd_lang=en', 'top');
    add_rewrite_rule('^en/(.+?)/?$', 'index.php?pagename=$matches[1]&vd_lang=en', 'top');
}
add_action('init', 'vd_rewrite_rules');

// WordPress не повинен «виправляти» /en/... на українську адресу
add_filter('redirect_canonical', function ($to) { return get_query_var('vd_lang') ? false : $to; });

function vd_lang() {
    static $l = null;
    if ($l !== null) return $l;
    if (did_action('parse_query')) return $l = (get_query_var('vd_lang') === 'en' ? 'en' : 'ua');
    // до розбору запиту (наприклад, у обробниках форм) — за прихованим полем або адресою
    if (isset($_REQUEST['vd_lang'])) return ($_REQUEST['vd_lang'] === 'en') ? 'en' : 'ua';
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $base = parse_url(home_url('/'), PHP_URL_PATH);
    return (strpos((string) $path, rtrim($base, '/') . '/en/') === 0) ? 'en' : 'ua';
}
function vd_en() { return vd_lang() === 'en'; }

/** Текст інтерфейсу: t('Кошик', 'Cart') */
function t($ua, $en) { return vd_en() ? $en : $ua; }
/** Те саме з виведенням */
function te($ua, $en) { echo t($ua, $en); }

/** Адреса сторінки сайту з урахуванням мови: vd_url('catalog'), vd_url('') — головна, vd_url('#quality') */
function vd_url($slug = '', $lang = null) {
    $lang = $lang ?: vd_lang();
    $hash = '';
    if (strpos($slug, '#') !== false) { [$slug, $h] = explode('#', $slug, 2); $hash = '#' . $h; }
    $q = '';
    if (strpos($slug, '?') !== false) { [$slug, $qq] = explode('?', $slug, 2); $q = '?' . $qq; }
    $slug = trim($slug, '/');
    $path = ($lang === 'en' ? 'en/' : '') . ($slug !== '' ? $slug . '/' : '');
    return home_url('/' . $path) . $q . $hash;
}

/** Адреса товару: vd_product_url($post) або vd_product_url('19l') */
function vd_product_url($p, $lang = null) {
    $p = is_object($p) ? $p : vd_product_by_code($p);
    if (!$p) return vd_url('catalog', $lang);
    return vd_url('product/' . $p->post_name, $lang);
}

/** Поле запису з англійським варіантом: vd_tr($post, 'title') */
function vd_tr($post, $field) {
    $post = get_post($post);
    if (!$post) return '';
    if (vd_en()) {
        $en = get_post_meta($post->ID, 'vd_' . $field . '_en', true);
        if ($en !== '') return $en;
    }
    switch ($field) {
        case 'title': return get_the_title($post);
        case 'excerpt': return $post->post_excerpt;
        case 'content': return $post->post_content;
        default: return get_post_meta($post->ID, 'vd_' . $field, true);
    }
}

/** Адреса поточної сторінки іншою мовою (для перемикача UA / EN) */
function vd_other_lang_url() {
    $other = vd_en() ? 'ua' : 'en';
    if (is_singular('vd_product')) return vd_product_url(get_queried_object(), $other);
    if (is_front_page()) return vd_url('', $other);
    if (is_page()) return vd_url(get_page_uri(get_queried_object_id()), $other);
    if (is_home()) return vd_url('news', $other);
    if (is_singular('post')) {
        $p = get_queried_object();
        $base = trim(str_replace(home_url('/'), '', get_permalink($p)), '/');
        return vd_url($base, $other);
    }
    return vd_url('', $other);
}

/** Посилання на записи блогу (новини) з урахуванням мови */
add_filter('post_link', function ($url) {
    if (!is_admin() && vd_en()) return vd_url(trim(str_replace(home_url('/'), '', $url), '/'));
    return $url;
});

function vd_money($v) { return number_format((float) $v, 0, ',', ' ') . ' ₴'; }

function vd_meta_description() {
    if (is_front_page()) return t('Доставка питної води по Львову: бутлі 6, 11 і 19 л, підписки, зони доставки.', 'Drinking water delivery in Lviv: 6, 11 and 19 L bottles, subscriptions, delivery zones.');
    if (is_singular()) {
        $p = get_queried_object();
        $d = vd_tr($p, 'excerpt');
        if ($d) return wp_strip_all_tags($d);
    }
    return get_bloginfo('description');
}
