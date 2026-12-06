<?php
/**
 * ВодаДім — тема WordPress (ЛР5).
 * Підключає модулі теми: мови, іконки, типи записів, форми, адмін-панель, демо-дані.
 */
if (!defined('ABSPATH')) exit;

define('VD_VER', '1.0.0');
define('VD_DIR', get_template_directory());
define('VD_URI', get_template_directory_uri());

require VD_DIR . '/inc/i18n.php';      // UA / EN: мова, адреси сторінок, перемикач
require VD_DIR . '/inc/icons.php';     // SVG-іконки, бутлі, карта (з макета ЛР3)
require VD_DIR . '/inc/cpt.php';       // типи записів, таксономії, поля, ролі
require VD_DIR . '/inc/data.php';      // вибірки даних для шаблонів
require VD_DIR . '/inc/render.php';    // повторювані блоки (картки товарів, тарифи, зони)
require VD_DIR . '/inc/forms.php';     // обробка форм: замовлення, підписка, вхід, кабінет
require VD_DIR . '/inc/admin.php';     // адмін-панель: дашборд, колонки, налаштування
require VD_DIR . '/inc/seed.php';      // демонстраційний вміст при активації теми

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
});

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('vodadim', VD_URI . '/assets/style.css', [], VD_VER);
    wp_enqueue_script('vodadim', VD_URI . '/assets/main.js', [], VD_VER, true);
    wp_localize_script('vodadim', 'VD', vd_js_data());
});

// значок сайту, якщо в «Налаштування → Загальні» не задано свій
add_action('wp_head', function () {
    if (!has_site_icon()) echo '<link rel="icon" href="' . esc_url(VD_URI . '/assets/favicon.svg') . '" type="image/svg+xml">' . "\n";
    $d = vd_meta_description();
    if ($d) echo '<meta name="description" content="' . esc_attr($d) . '">' . "\n";
    echo '<link rel="alternate" hreflang="' . (vd_lang() === 'en' ? 'uk' : 'en') . '" href="' . esc_url(vd_other_lang_url()) . '">' . "\n";
}, 1);

// клієнти не бачать верхню панель WordPress
add_filter('show_admin_bar', function ($show) { return current_user_can('edit_posts') ? $show : false; });

// <html lang>
add_filter('language_attributes', function ($out) { return vd_lang() === 'en' ? 'lang="en"' : 'lang="uk"'; });

// заголовок вкладки браузера: англійська назва сторінки для /en/
add_filter('document_title_parts', function ($p) {
    if (vd_lang() === 'en') {
        $id = get_queried_object_id();
        if (is_front_page()) { $p['title'] = 'VodaDim'; $p['tagline'] = 'drinking water delivery in Lviv'; return $p; }
        elseif ($id && ($en = get_post_meta($id, 'vd_title_en', true))) $p['title'] = $en;
        $p['site'] = 'VodaDim';
        unset($p['tagline']);
    }
    return $p;
});
add_filter('document_title_separator', function () { return '—'; });
