<?php
/** Вибірки даних з бази WordPress для шаблонів і скрипту сайту */
if (!defined('ABSPATH')) exit;

function vd_opt($key, $default = '') {
    $o = get_option('vd_settings', []);
    return (isset($o[$key]) && $o[$key] !== '') ? $o[$key] : $default;
}

function vd_products() {
    static $c = null;
    if ($c === null) $c = get_posts(['post_type' => 'vd_product', 'numberposts' => -1, 'post_status' => 'publish', 'orderby' => ['menu_order' => 'ASC', 'ID' => 'ASC']]);
    return $c;
}
function vd_product_code($p) {
    $c = get_post_meta($p->ID, 'vd_code', true);
    return $c !== '' ? $c : (string) $p->ID;
}
function vd_product_by_code($code) {
    foreach (vd_products() as $p) if (vd_product_code($p) === (string) $code || $p->post_name === (string) $code) return $p;
    return null;
}
function vd_product_cat($p) {
    $t = get_the_terms($p, 'vd_cat');
    return ($t && !is_wp_error($t)) ? $t[0]->slug : 'water';
}
function vd_cat_name($term) {
    if (vd_en()) { $en = get_term_meta($term->term_id, 'vd_name_en', true); if ($en) return $en; }
    return $term->name;
}

function vd_plans() {
    return get_posts(['post_type' => 'vd_plan', 'numberposts' => -1, 'post_status' => 'publish', 'orderby' => ['menu_order' => 'ASC', 'ID' => 'ASC']]);
}

/** Зони доставки: [номер => [...]] */
function vd_zones() {
    static $c = null;
    if ($c !== null) return $c;
    $c = [];
    foreach (get_posts(['post_type' => 'vd_zone', 'numberposts' => -1, 'post_status' => 'publish', 'orderby' => ['menu_order' => 'ASC', 'ID' => 'ASC']]) as $z) {
        $n = (int) get_post_meta($z->ID, 'vd_num', true) ?: count($c) + 1;
        $terms = get_the_terms($z, 'vd_district');
        $c[$n] = [
            'id' => $z->ID, 'num' => $n, 'title' => vd_tr($z, 'title'),
            'color' => get_post_meta($z->ID, 'vd_color', true) ?: '#A8D2FF',
            't' => (int) get_post_meta($z->ID, 'vd_hours', true),
            'min' => (int) get_post_meta($z->ID, 'vd_min', true),
            'fee' => (int) get_post_meta($z->ID, 'vd_fee', true),
            'slots' => get_post_meta($z->ID, 'vd_slots_text', true),
            'slot_list' => vd_parse_slots(get_post_meta($z->ID, 'vd_slots', true)),
            'note' => vd_tr($z, 'note'),
            'districts' => ($terms && !is_wp_error($terms)) ? $terms : [],
        ];
    }
    ksort($c);
    return $c;
}
function vd_parse_slots($text) {
    $o = [];
    foreach (preg_split('/\r?\n/', (string) $text) as $l) {
        $p = array_map('trim', explode('|', $l));
        if ($p[0] !== '') $o[] = ['time' => $p[0], 'days' => $p[1] ?? '', 'limit' => (int) ($p[2] ?? 0)];
    }
    return $o;
}

/** Райони: [slug => [ua, en, zone, color, streets[]]] (лише райони, прив'язані до опублікованих зон) */
function vd_districts() {
    static $c = null;
    if ($c !== null) return $c;
    $c = [];
    foreach (vd_zones() as $n => $z) foreach ($z['districts'] as $t) {
        $c[$t->slug] = [
            'ua' => $t->name, 'en' => get_term_meta($t->term_id, 'vd_name_en', true) ?: $t->name,
            'zone' => $n, 'color' => $z['color'],
            'streets' => array_filter(array_map('trim', explode(',', (string) get_term_meta($t->term_id, 'vd_streets', true)))),
        ];
    }
    return $c;
}

/** Визначення району за адресою (те саме робить скрипт у браузері) */
function vd_find_district($addr) {
    $s = ' ' . mb_strtolower((string) $addr) . ' ';
    $s = preg_replace('/\b(вул|вулиця|просп|проспект|пл|площа|st|street|ave)\.?/u', ' ', $s);
    $best = null; $bestLen = 0;
    foreach (vd_districts() as $slug => $d) foreach ($d['streets'] as $st) {
        if ($st !== '' && mb_strpos($s, $st) !== false && mb_strlen($st) > $bestLen) { $best = $slug; $bestLen = mb_strlen($st); }
    }
    return $best;
}

/** Дані для assets/main.js (wp_localize_script) */
function vd_js_data() {
    $products = [];
    foreach (vd_products() as $p) {
        $products[vd_product_code($p)] = [
            'ua' => get_the_title($p), 'en' => get_post_meta($p->ID, 'vd_title_en', true) ?: get_the_title($p),
            'price' => (int) get_post_meta($p->ID, 'vd_price', true), 'old' => (int) get_post_meta($p->ID, 'vd_old_price', true) ?: null,
            'deposit' => (int) get_post_meta($p->ID, 'vd_deposit', true), 'img' => vd_product_image($p, 64),
        ];
    }
    $districts = []; $streets = [];
    foreach (vd_districts() as $d) {
        $districts[$d['ua']] = ['en' => $d['en'], 'zone' => $d['zone']];
        foreach ($d['streets'] as $s) $streets[$s] = $d['ua'];
    }
    $zones = [];
    foreach (vd_zones() as $n => $z) $zones[$n] = ['t' => $z['t'], 'min' => $z['min'], 'fee' => $z['fee'], 'slots' => $z['slots'], 'color' => $z['color']];
    return [
        'products' => $products, 'districts' => $districts, 'zones' => $zones, 'streets' => $streets,
        'free' => (int) vd_opt('free_from', 300), 'promo' => mb_strtoupper(vd_opt('promo', 'ПЕРША')), 'promoEn' => mb_strtoupper(vd_opt('promo_en', 'FIRST')), 'promoPct' => (int) vd_opt('promo_pct', 15),
        'wp' => 1, 'home' => home_url('/'),
    ];
}

function vd_cat_count($slug) {
    $n = 0;
    foreach (vd_products() as $p) if (vd_product_cat($p) === $slug) $n++;
    return $n;
}
function vd_first_zone() {
    $z = vd_zones();
    return $z ? reset($z) : null;
}
function vd_zones_updated() {
    $p = get_posts(['post_type' => 'vd_zone', 'numberposts' => 1, 'orderby' => 'modified', 'order' => 'DESC']);
    return $p ? get_the_modified_date('d.m.Y', $p[0]) : date('d.m.Y');
}
function vd_selected_plan() {
    $plans = vd_plans();
    if (!$plans) return null;
    $id = isset($_GET['plan']) ? (int) $_GET['plan'] : 0;
    foreach ($plans as $p) if ($p->ID === $id) return $p;
    foreach ($plans as $p) if (get_post_meta($p->ID, 'vd_popular', true) === '1') return $p;
    return $plans[0];
}

/** Дані користувача для автозаповнення форм */
function vd_user_field($f) {
    if (!is_user_logged_in()) return '';
    $u = wp_get_current_user();
    if ($f === 'name') return $u->display_name;
    if ($f === 'email') return $u->user_email;
    return get_user_meta($u->ID, 'vd_' . $f, true);
}
function vd_user_addresses($uid = 0) {
    $uid = $uid ?: get_current_user_id();
    $a = get_user_meta($uid, 'vd_addresses', true);
    return is_array($a) ? $a : [];
}
function vd_user_addr() {
    $a = vd_user_addresses();
    return $a ? $a[0]['text'] : '';
}

/** Повідомлення форм входу/реєстрації (?err=код&form=login|register) */
function vd_auth_error($form) {
    $msgs = [
        'nouser' => t('Акаунт не знайдено. Перевірте телефон / e-mail або зареєструйтесь.', 'Account not found. Check your phone / e-mail or register.'),
        'pass' => t('Невірний пароль.', 'Wrong password.'),
        'phone' => t('Цей телефон уже зареєстровано — увійдіть.', 'This phone is already registered — please sign in.'),
        'email' => t('Цей e-mail уже зареєстровано.', 'This e-mail is already registered.'),
        'data' => t('Перевірте правильність заповнення полів.', 'Please check the form fields.'),
        'staff' => t('Для працівників вхід через адмін-панель /wp-admin.', 'Staff should sign in via /wp-admin.'),
    ];
    $err = $_GET['err'] ?? '';
    $on = isset($msgs[$err]) && ($_GET['form'] ?? 'login') === $form;
    echo '<div class="notice red' . ($on ? '' : ' hidden') . '" style="margin-bottom:16px" data-auth-err>' . ($on ? esc_html($msgs[$err]) : '') . '</div>';
}
