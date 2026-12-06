<?php
/**
 * Обробка форм сайту через admin-post.php: замовлення, підписка, реєстрація і вхід,
 * дії в особистому кабінеті, зворотний зв'язок. Кожна форма захищена nonce-полем.
 */
if (!defined('ABSPATH')) exit;

function vd_norm_phone($v) {
    $d = preg_replace('/\D/', '', (string) $v);
    if (strlen($d) === 12) return '+' . $d;
    if (strlen($d) === 10) return '+38' . $d;
    return $d ? '+' . $d : '';
}
function vd_fmt_phone($p) {
    return preg_match('/^\+380(\d{2})(\d{3})(\d{2})(\d{2})$/', (string) $p, $m) ? "+380 $m[1] $m[2] $m[3] $m[4]" : (string) $p;
}
function vd_check($action) {
    if (!isset($_POST['vd_nonce']) || !wp_verify_nonce($_POST['vd_nonce'], $action)) wp_die(t('Сторінка застаріла. Поверніться назад і оновіть її.', 'The page has expired. Go back and reload it.'), '', ['response' => 403, 'back_link' => true]);
}
function vd_post($k) { return isset($_POST[$k]) ? sanitize_text_field(wp_unslash($_POST[$k])) : ''; }
function vd_go($url) { wp_safe_redirect($url); exit; }
function vd_user_by_phone($phone) {
    $u = get_users(['meta_key' => 'vd_phone', 'meta_value' => $phone, 'number' => 1]);
    return $u ? $u[0] : null;
}
function vd_next_number() {
    $n = (int) get_option('vd_last_order_no', 10482) + 1;
    update_option('vd_last_order_no', $n);
    return $n;
}
/** Наступна дата для дня тижня (Пн..Нд / Mon..Sun) */
function vd_next_date($day) {
    $map = ['пн' => 1, 'вт' => 2, 'ср' => 3, 'чт' => 4, 'пт' => 5, 'сб' => 6, 'нд' => 7, 'mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5, 'sat' => 6, 'sun' => 7];
    $n = $map[mb_strtolower(trim($day))] ?? 3;
    $d = new DateTime('tomorrow', wp_timezone());
    while ((int) $d->format('N') !== $n) $d->modify('+1 day');
    return $d->format('Y-m-d');
}

$vd_both = function ($action, $cb) {
    add_action('admin_post_' . $action, $cb);
    add_action('admin_post_nopriv_' . $action, $cb);
};

/* ---------- оформлення замовлення ---------- */
$vd_both('vd_order', function () {
    vd_check('vd_order');
    $items = json_decode(wp_unslash($_POST['vd_items'] ?? ''), true);
    $clean = [];
    $sum = 0; $dep = 0;
    if (is_array($items)) foreach ($items as $code => $q) {
        $p = vd_product_by_code(sanitize_key($code));
        $q = max(0, min(50, (int) $q));
        if (!$p || !$q) continue;
        $clean[vd_product_code($p)] = $q;
        $sum += (int) get_post_meta($p->ID, 'vd_price', true) * $q;
        $dep += (int) get_post_meta($p->ID, 'vd_deposit', true) * $q;
    }
    $name = vd_post('vd_name'); $phone = vd_norm_phone(vd_post('vd_phone')); $addr = vd_post('vd_addr');
    if (!$clean || !$name || !preg_match('/^\+380\d{9}$/', $phone) || !$addr) vd_go(add_query_arg('err', 'data', vd_url('checkout')));
    $dist = vd_find_district($addr);
    $zone = $dist ? vd_districts()[$dist]['zone'] : 0;
    $z = $zone ? vd_zones()[$zone] : null;
    $free = (int) vd_opt('free_from', 300);
    $delivery = ($sum >= $free || ($z && $sum >= $z['min'])) ? 0 : ($z ? $z['fee'] : 50);
    $promo = mb_strtoupper(vd_post('vd_promo'));
    $disc = ($promo !== '' && in_array($promo, [mb_strtoupper(vd_opt('promo', 'ПЕРША')), mb_strtoupper(vd_opt('promo_en', 'FIRST'))], true)) ? (int) round($sum * (int) vd_opt('promo_pct', 15) / 100) : 0;
    $total = $sum + $dep + $delivery - $disc;
    $no = vd_next_number();
    $uid = get_current_user_id();
    $floor = (int) vd_post('vd_floor');
    $id = wp_insert_post(['post_type' => 'vd_order', 'post_status' => 'publish', 'post_title' => 'Замовлення № ' . $no], true);
    if (is_wp_error($id)) wp_die($id);
    $meta = [
        'vd_no' => $no, 'vd_user' => $uid, 'vd_name' => $name, 'vd_phone' => $phone, 'vd_addr' => $addr . ($floor > 1 ? ', ' . $floor . ' ' . t('поверх', 'floor') . (vd_post('vd_lift') ? ', ' . t('ліфт: ', 'lift: ') . mb_strtolower(vd_post('vd_lift')) : '') : ''),
        'vd_zone_num' => $zone, 'vd_district' => $dist ? vd_districts()[$dist]['ua'] : '', 'vd_date' => vd_post('vd_date'), 'vd_slot' => vd_post('vd_slot'),
        'vd_items' => wp_json_encode($clean), 'vd_items_text' => vd_items_to_text($clean), 'vd_sum_items' => $sum, 'vd_deposit' => $dep, 'vd_delivery' => $delivery, 'vd_discount' => $disc, 'vd_total' => $total,
        'vd_pay' => vd_post('vd_pay'), 'vd_comment' => sanitize_textarea_field(wp_unslash($_POST['vd_comment'] ?? '')), 'vd_status' => 'new', 'vd_lang' => vd_lang(),
    ];
    foreach ($meta as $k => $v) update_post_meta($id, $k, $v);
    if ($uid && !current_user_can('edit_posts')) {   // нова адреса — у кабінет клієнта
        $list = vd_user_addresses($uid);
        $known = array_map(function ($a) { return mb_strtolower($a['text']); }, $list);
        if (!in_array(mb_strtolower($addr), $known, true)) { $list[] = ['label' => t('Адреса ', 'Address ') . (count($list) + 1), 'text' => $addr, 'zone' => $zone]; update_user_meta($uid, 'vd_addresses', $list); }
        if (!get_user_meta($uid, 'vd_phone', true)) update_user_meta($uid, 'vd_phone', $phone);
    }
    vd_go(add_query_arg('done', $no, vd_url('checkout')));
});

/* ---------- підписка ---------- */
$vd_both('vd_sub', function () {
    vd_check('vd_sub');
    $plan = get_post((int) vd_post('vd_plan'));
    $name = vd_post('vd_name'); $phone = vd_norm_phone(vd_post('vd_phone')); $addr = vd_post('vd_addr');
    if (!$plan || $plan->post_type !== 'vd_plan' || !$name || !preg_match('/^\+380\d{9}$/', $phone) || !$addr) vd_go(add_query_arg('err', 'data', vd_url('subscriptions')));
    $uid = get_current_user_id();
    $dist = vd_find_district($addr);
    $day = vd_post('vd_day') ?: t('Ср', 'Wed');
    $id = wp_insert_post(['post_type' => 'vd_sub', 'post_status' => 'publish', 'post_title' => $plan->post_title . ' — ' . $name]);
    foreach (['vd_user' => $uid, 'vd_plan' => $plan->ID, 'vd_name' => $name, 'vd_phone' => $phone, 'vd_addr' => $addr, 'vd_zone_num' => $dist ? vd_districts()[$dist]['zone'] : 0,
              'vd_day' => $day, 'vd_slot' => vd_post('vd_slot'), 'vd_next' => vd_next_date($day), 'vd_status' => 'active', 'vd_skips' => 0] as $k => $v) update_post_meta($id, $k, $v);
    if ($uid) vd_go(vd_url('cabinet?ok=sub#subs'));
    vd_go(add_query_arg(['msg' => 'sub', 'id' => $phone], vd_url('login')));
});

/* ---------- вхід ---------- */
$vd_both('vd_login', function () {
    vd_check('vd_login');
    $id = vd_post('log');
    $back = function ($err) use ($id) { vd_go(add_query_arg(['err' => $err, 'form' => 'login', 'id' => rawurlencode($id)], vd_url('login'))); };
    $u = is_email($id) ? get_user_by('email', $id) : vd_user_by_phone(vd_norm_phone($id));
    if (!$u) $back('nouser');
    $res = wp_signon(['user_login' => $u->user_login, 'user_password' => (string) wp_unslash($_POST['pwd'] ?? ''), 'remember' => !empty($_POST['remember'])], is_ssl());
    if (is_wp_error($res)) $back('pass');
    if (user_can($res, 'edit_posts') || user_can($res, 'edit_vd_orders')) vd_go(admin_url());
    $next = sanitize_key($_POST['next'] ?? '');
    vd_go(vd_url('cabinet' . ($next ? '#' . $next : '')));
});

/* ---------- реєстрація ---------- */
$vd_both('vd_register', function () {
    vd_check('vd_register');
    $name = vd_post('vd_name'); $phone = vd_norm_phone(vd_post('vd_phone')); $email = sanitize_email(vd_post('vd_email')); $pass = (string) wp_unslash($_POST['vd_pass'] ?? '');
    $back = function ($err) { vd_go(add_query_arg(['err' => $err, 'form' => 'register'], vd_url('login#register'))); };
    if (!$name || !preg_match('/^\+380\d{9}$/', $phone) || strlen($pass) < 8 || !preg_match('/\d/', $pass) || !preg_match('/\pL/u', $pass)) $back('data');
    if (vd_user_by_phone($phone)) $back('phone');
    if ($email && email_exists($email)) $back('email');
    $parts = preg_split('/\s+/', $name, 2);
    $uid = wp_insert_user(['user_login' => 'c' . substr($phone, 1), 'user_pass' => $pass, 'user_email' => $email, 'display_name' => $name, 'first_name' => $parts[0], 'last_name' => $parts[1] ?? '', 'role' => 'vd_customer', 'locale' => vd_en() ? 'en_US' : 'uk']);
    if (is_wp_error($uid)) $back('data');
    update_user_meta($uid, 'vd_phone', $phone);
    update_user_meta($uid, 'vd_addresses', []);
    update_user_meta($uid, 'vd_remind', '1');
    // замовлення і підписки, оформлені раніше без входу з цим телефоном
    foreach (['vd_order', 'vd_sub'] as $type) foreach (get_posts(['post_type' => $type, 'numberposts' => -1, 'meta_query' => [['key' => 'vd_phone', 'value' => $phone], ['key' => 'vd_user', 'value' => '0']]]) as $p) update_post_meta($p->ID, 'vd_user', $uid);
    wp_set_current_user($uid);
    wp_set_auth_cookie($uid, true, is_ssl());
    vd_go(vd_url('cabinet?ok=welcome'));
});

/* ---------- кабінет ---------- */
function vd_require_customer() {
    if (!is_user_logged_in()) vd_go(vd_url('login'));
    return get_current_user_id();
}
add_action('admin_post_vd_profile', function () {
    vd_check('vd_profile');
    $uid = vd_require_customer();
    $name = vd_post('vd_name'); $phone = vd_norm_phone(vd_post('vd_phone')); $email = sanitize_email(vd_post('vd_email'));
    $u = vd_user_by_phone($phone);
    if (!$name || !preg_match('/^\+380\d{9}$/', $phone) || ($u && $u->ID !== $uid)) vd_go(vd_url('cabinet?err=phone#settings'));
    if ($email && ($e = email_exists($email)) && $e !== $uid) vd_go(vd_url('cabinet?err=email#settings'));
    wp_update_user(['ID' => $uid, 'display_name' => $name, 'user_email' => $email]);
    update_user_meta($uid, 'vd_phone', $phone);
    update_user_meta($uid, 'vd_remind', empty($_POST['vd_remind']) ? '0' : '1');
    vd_go(vd_url('cabinet?ok=saved#settings'));
});
add_action('admin_post_vd_addr_add', function () {
    vd_check('vd_addr_add');
    $uid = vd_require_customer();
    $text = vd_post('vd_addr');
    if ($text) {
        $list = vd_user_addresses($uid);
        $d = vd_find_district($text);
        $list[] = ['label' => vd_post('vd_label') ?: t('Адреса', 'Address'), 'text' => $text, 'zone' => $d ? vd_districts()[$d]['zone'] : 0];
        update_user_meta($uid, 'vd_addresses', $list);
    }
    vd_go(vd_url('cabinet?ok=addr#addr'));
});
add_action('admin_post_vd_addr_del', function () {
    vd_check('vd_addr_del');
    $uid = vd_require_customer();
    $list = vd_user_addresses($uid);
    array_splice($list, (int) vd_post('vd_i'), 1);
    update_user_meta($uid, 'vd_addresses', $list);
    vd_go(vd_url('cabinet?ok=addrdel#addr'));
});
add_action('admin_post_vd_sub_act', function () {
    vd_check('vd_sub_act');
    $uid = vd_require_customer();
    $s = get_post((int) vd_post('vd_id'));
    if (!$s || $s->post_type !== 'vd_sub' || (int) get_post_meta($s->ID, 'vd_user', true) !== $uid) vd_go(vd_url('cabinet#subs'));
    $act = vd_post('vd_act');
    if ($act === 'skip') {
        update_post_meta($s->ID, 'vd_skips', (int) get_post_meta($s->ID, 'vd_skips', true) + 1);
        $next = get_post_meta($s->ID, 'vd_next', true) ?: date('Y-m-d');
        update_post_meta($s->ID, 'vd_next', date('Y-m-d', strtotime($next . ' +7 days')));
    }
    if ($act === 'pause') update_post_meta($s->ID, 'vd_status', get_post_meta($s->ID, 'vd_status', true) === 'paused' ? 'active' : 'paused');
    if ($act === 'cancel') update_post_meta($s->ID, 'vd_status', 'cancel');
    vd_go(vd_url('cabinet?ok=' . $act . '#subs'));
});

/* ---------- зворотний зв'язок ---------- */
$vd_both('vd_contact', function () {
    vd_check('vd_contact');
    $name = vd_post('vd_name'); $contact = vd_post('vd_contact'); $msg = sanitize_textarea_field(wp_unslash($_POST['vd_msg'] ?? ''));
    if ($name && $contact && mb_strlen($msg) >= 10) {
        $id = wp_insert_post(['post_type' => 'vd_msg', 'post_status' => 'publish', 'post_title' => vd_post('vd_topic') . ' — ' . $name, 'post_content' => $msg]);
        update_post_meta($id, 'vd_name', $name);
        update_post_meta($id, 'vd_contact', $contact);
        update_post_meta($id, 'vd_done', '0');
    }
    vd_go(vd_url('contacts?sent=1'));
});

/* Клієнти не потрапляють у консоль WordPress — їхній кабінет на сайті */
add_action('admin_init', function () {
    global $pagenow;
    if ($pagenow === 'admin-post.php' || wp_doing_ajax()) return;
    if (is_user_logged_in() && !current_user_can('edit_posts') && !current_user_can('edit_vd_orders')) vd_go(vd_url('cabinet'));
});
add_filter('login_redirect', function ($to, $req, $user) {
    if ($user instanceof WP_User && !user_can($user, 'edit_posts') && !user_can($user, 'edit_vd_orders')) return vd_url('cabinet');
    return $to;
}, 10, 3);
