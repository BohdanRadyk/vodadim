<?php
/**
 * Адміністративна панель: дашборд з показниками, таблиці замовлень і довідників,
 * сторінка налаштувань сайту, оформлення сторінки входу.
 */
if (!defined('ABSPATH')) exit;

/* ---------- стилі адмінки ---------- */
add_action('admin_head', function () { ?>
<style>
.vd-pill{display:inline-block;padding:3px 10px;border-radius:999px;font-size:12px;font-weight:600;line-height:18px;white-space:nowrap}
.vd-new{background:#FFF1E6;color:#C4320A}.vd-conf{background:#EEF2F6;color:#33465F}.vd-way{background:#EAF4FF;color:#0652CC}.vd-done{background:#E7F8EF;color:#067647}.vd-cancel{background:#FEECEB;color:#B42318}
.vd-active{background:#E7F8EF;color:#067647}.vd-paused{background:#FFF1E6;color:#C4320A}
.vd-sw{display:inline-block;width:16px;height:16px;border-radius:5px;vertical-align:middle;margin-right:6px}
.vd-kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin:4px 0 16px}
.vd-kpi{background:#F5F8FC;border-radius:10px;padding:12px 14px}.vd-kpi span{color:#5B6B82;font-size:12px}.vd-kpi b{display:block;font-size:22px;margin-top:4px;color:#0B1F3A}
.vd-bar{height:8px;background:#EEF2F6;border-radius:4px;margin:6px 0 12px}.vd-bar i{display:block;height:8px;border-radius:4px}
.vd-table{width:100%;border-collapse:collapse}.vd-table td,.vd-table th{padding:7px 6px;border-bottom:1px solid #EEF2F6;text-align:left;font-size:13px}
.column-vd_img{width:56px}.column-vd_img svg{height:44px;width:auto}
.vd-fields th{width:230px}
.wp-core-ui select.vd-status-sel{border-radius:999px!important;font-weight:600;font-size:12px;min-height:28px;line-height:1;padding:0 24px 0 10px;border:none!important;box-shadow:none}
.wp-core-ui select.vd-status-sel.vd-new{background-color:#FFF1E6!important;color:#C4320A!important}.wp-core-ui select.vd-status-sel.vd-conf{background-color:#EEF2F6!important;color:#33465F!important}.wp-core-ui select.vd-status-sel.vd-way{background-color:#EAF4FF!important;color:#0652CC!important}.wp-core-ui select.vd-status-sel.vd-done{background-color:#E7F8EF!important;color:#067647!important}.wp-core-ui select.vd-status-sel.vd-cancel{background-color:#FEECEB!important;color:#B42318!important}
@media (min-width:1100px){#dashboard-widgets .postbox-container{width:50%!important}#dashboard-widgets #postbox-container-3,#dashboard-widgets #postbox-container-4{display:none}}
#adminmenu .vd-count{display:inline-block;vertical-align:top;margin-left:4px;padding:0 6px;min-width:18px;height:18px;border-radius:9px;background:#FF8A3D;color:#fff;font-size:11px;line-height:18px;text-align:center}
</style>
<?php });

/* ---------- кількість нових замовлень у меню ---------- */
add_action('admin_menu', function () {
    global $menu;
    $n = vd_count_orders('new');
    foreach ($menu as $i => $m) if (($m[2] ?? '') === 'edit.php?post_type=vd_order' && $n) $menu[$i][0] .= ' <span class="vd-count">' . $n . '</span>';
    add_menu_page('Налаштування ВодаДім', 'ВодаДім', 'vd_settings', 'vd-settings', 'vd_settings_page', 'dashicons-admin-generic', 59);
}, 99);

function vd_count_orders($status = null, $since = null) {
    $q = ['post_type' => 'vd_order', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids'];
    if ($status) $q['meta_query'] = [['key' => 'vd_status', 'value' => $status]];
    if ($since) $q['date_query'] = [['after' => $since, 'inclusive' => true]];
    return count(get_posts($q));
}

/* ---------- дашборд ---------- */
add_action('wp_dashboard_setup', function () {
    remove_meta_box('dashboard_primary', 'dashboard', 'side');
    remove_meta_box('dashboard_quick_press', 'dashboard', 'side');
    remove_meta_box('dashboard_site_health', 'dashboard', 'normal');
    remove_action('welcome_panel', 'wp_welcome_panel');
    if (current_user_can('edit_vd_orders')) wp_add_dashboard_widget('vd_dash', 'ВодаДім — показники за сьогодні', 'vd_dashboard_widget');
    if (current_user_can('edit_vd_orders')) wp_add_dashboard_widget('vd_dash_zones', 'Завантаження зон доставки', 'vd_dashboard_zones', null, null, 'side');
    // віджет показників — першим
    global $wp_meta_boxes;
    if (isset($wp_meta_boxes['dashboard']['normal']['core']['vd_dash'])) {
        $w = ['vd_dash' => $wp_meta_boxes['dashboard']['normal']['core']['vd_dash']];
        unset($wp_meta_boxes['dashboard']['normal']['core']['vd_dash']);
        $wp_meta_boxes['dashboard']['normal']['high'] = $w + ($wp_meta_boxes['dashboard']['normal']['high'] ?? []);
    }
});

// класичний редактор для товарів: усі поля (ціна, об'єм, характеристики) видно одразу
add_filter('use_block_editor_for_post_type', function ($use, $type) { return in_array($type, ['vd_product'], true) ? false : $use; }, 10, 2);

// «Записи» WordPress використовуються як новини сайту
add_action('init', function () {
    global $wp_post_types;
    if (!isset($wp_post_types['post'])) return;
    $l = $wp_post_types['post']->labels;
    $l->name = $l->menu_name = $l->name_admin_bar = 'Новини';
    $l->singular_name = 'Новина'; $l->add_new_item = 'Додати новину'; $l->edit_item = 'Редагувати новину'; $l->all_items = 'Усі новини'; $l->new_item = 'Нова новина';
    $wp_post_types['post']->menu_icon = 'dashicons-megaphone';
}, 20);
function vd_dashboard_widget() {
    $today = wp_date('Y-m-d');
    $month = wp_date('Y-m-01');
    $rev = 0;
    foreach (get_posts(['post_type' => 'vd_order', 'numberposts' => -1, 'date_query' => [['after' => $month, 'inclusive' => true]]]) as $o) if (get_post_meta($o->ID, 'vd_status', true) !== 'cancel') $rev += (int) get_post_meta($o->ID, 'vd_total', true);
    $subs = count(get_posts(['post_type' => 'vd_sub', 'numberposts' => -1, 'fields' => 'ids', 'meta_query' => [['key' => 'vd_status', 'value' => 'active']]]));
    $k = [['Замовлень сьогодні', vd_count_orders(null, $today)], ['Нових (не підтверджено)', vd_count_orders('new')], ['Активних підписок', $subs], ['Виручка за місяць', vd_money($rev)]];
    echo '<div class="vd-kpis">';
    foreach ($k as [$a, $b]) echo '<div class="vd-kpi"><span>' . esc_html($a) . '</span><b>' . $b . '</b></div>';
    echo '</div><h3 style="margin:8px 0">Останні замовлення</h3><table class="vd-table"><tr><th>№</th><th>Клієнт</th><th>Адреса</th><th>Зона</th><th>Інтервал</th><th>Статус</th><th>Сума</th></tr>';
    foreach (get_posts(['post_type' => 'vd_order', 'numberposts' => 6]) as $o) {
        $g = function ($k) use ($o) { return get_post_meta($o->ID, $k, true); };
        echo '<tr><td><a href="' . esc_url(get_edit_post_link($o->ID)) . '"><b>' . (int) $g('vd_no') . '</b></a></td><td>' . esc_html($g('vd_name')) . '</td><td>' . esc_html($g('vd_addr')) . '</td><td>' . ($g('vd_zone_num') ? 'Зона ' . (int) $g('vd_zone_num') : '—') . '</td><td>' . esc_html($g('vd_slot')) . '</td><td>' . vd_admin_pill($g('vd_status')) . '</td><td>' . vd_money($g('vd_total')) . '</td></tr>';
    }
    echo '</table><p style="margin-top:12px"><a class="button button-primary" href="' . esc_url(admin_url('edit.php?post_type=vd_order')) . '">Усі замовлення</a> <a class="button" href="' . esc_url(admin_url('post-new.php?post_type=vd_order')) . '">Нове замовлення</a> <a class="button" href="' . esc_url(home_url('/')) . '" target="_blank">Відкрити сайт</a></p>';
}
function vd_dashboard_zones() {
    $today = wp_date('Y-m-d');
    $load = [];
    foreach (get_posts(['post_type' => 'vd_order', 'numberposts' => -1, 'meta_query' => [['key' => 'vd_date', 'value' => $today]]]) as $o) {
        if (get_post_meta($o->ID, 'vd_status', true) === 'cancel') continue;
        $z = (int) get_post_meta($o->ID, 'vd_zone_num', true);
        $load[$z] = ($load[$z] ?? 0) + 1;
    }
    foreach (vd_zones() as $n => $z) {
        $limit = array_sum(array_column($z['slot_list'], 'limit')) ?: 40;
        $v = $load[$n] ?? 0;
        echo '<div style="display:flex;justify-content:space-between"><span><span class="vd-sw" style="background:' . esc_attr($z['color']) . '"></span>' . esc_html($z['title']) . ' · до ' . $z['t'] . ' год</span><b>' . $v . ' / ' . $limit . '</b></div><div class="vd-bar"><i style="width:' . min(100, (int) ($v / $limit * 100)) . '%;background:' . esc_attr($z['color']) . '"></i></div>';
    }
    echo '<p class="description">Кількість замовлень на сьогодні відносно сумарного ліміту інтервалів зони. <a href="' . esc_url(admin_url('edit.php?post_type=vd_zone')) . '">Налаштувати зони</a></p>';
}
function vd_admin_pill($st) {
    $s = vd_order_statuses()[$st] ?? vd_order_statuses()['new'];
    return '<span class="vd-pill vd-' . esc_attr($st ?: 'new') . '">' . esc_html($s[0]) . '</span>';
}

/* ---------- таблиці записів: колонки ---------- */
add_filter('manage_vd_order_posts_columns', function ($c) {
    return ['cb' => $c['cb'], 'title' => 'Замовлення', 'vd_client' => 'Клієнт', 'vd_addr' => 'Адреса', 'vd_zone' => 'Зона', 'vd_when' => 'Дата та інтервал', 'vd_items' => 'Склад', 'vd_total' => 'Сума', 'vd_status' => 'Статус', 'date' => 'Створено'];
});
add_action('manage_vd_order_posts_custom_column', function ($col, $id) {
    $g = function ($k) use ($id) { return get_post_meta($id, $k, true); };
    switch ($col) {
        case 'vd_client': echo esc_html($g('vd_name')) . '<br><span class="description">' . esc_html(vd_fmt_phone($g('vd_phone'))) . ((int) $g('vd_user') ? '' : ' · гість') . '</span>'; break;
        case 'vd_addr': echo esc_html($g('vd_addr')); break;
        case 'vd_zone': $z = (int) $g('vd_zone_num'); $zz = vd_zones()[$z] ?? null; echo $zz ? '<span class="vd-sw" style="background:' . esc_attr($zz['color']) . '"></span>' . esc_html($zz['title']) : '—'; break;
        case 'vd_when': echo esc_html(($g('vd_date') ? date_i18n('d.m.Y', strtotime($g('vd_date'))) : '') . ' ' . $g('vd_slot')); break;
        case 'vd_items': echo esc_html(vd_items_line(vd_order_items($id))); break;
        case 'vd_total': echo '<b>' . vd_money($g('vd_total')) . '</b>'; break;
        case 'vd_status':
            $st = $g('vd_status') ?: 'new';
            echo '<select class="vd-status-sel vd-pill vd-' . esc_attr($st) . '" data-id="' . (int) $id . '" aria-label="Статус">';
            foreach (vd_order_statuses() as $k => $v) echo '<option value="' . $k . '"' . selected($st, $k, false) . '>' . esc_html($v[0]) . '</option>';
            echo '</select>';
            break;
    }
}, 10, 2);
// вкладки «Нові · Підтверджені · ...» над таблицею замовлень
add_filter('views_edit-vd_order', function ($views) {
    $cur = $_GET['vd_status'] ?? '';
    $out = ['all' => '<a href="' . esc_url(admin_url('edit.php?post_type=vd_order')) . '"' . ($cur === '' ? ' class="current"' : '') . '>Усі <span class="count">(' . vd_count_orders() . ')</span></a>'];
    foreach (vd_order_statuses() as $k => $v) $out[$k] = '<a href="' . esc_url(admin_url('edit.php?post_type=vd_order&vd_status=' . $k)) . '"' . ($cur === $k ? ' class="current"' : '') . '>' . esc_html($v[0]) . ' <span class="count">(' . vd_count_orders($k) . ')</span></a>';
    if (isset($views['trash'])) $out['trash'] = $views['trash'];
    return $out;
});
add_action('pre_get_posts', function ($q) {
    if (!is_admin() || !$q->is_main_query()) return;
    $pt = $q->get('post_type');
    if ($pt === 'vd_order' && !empty($_GET['vd_status'])) $q->set('meta_query', [['key' => 'vd_status', 'value' => sanitize_key($_GET['vd_status'])]]);
    if (in_array($pt, ['vd_product', 'vd_plan', 'vd_zone'], true) && !$q->get('orderby')) { $q->set('orderby', 'menu_order'); $q->set('order', 'ASC'); }
    // пошук замовлень за телефоном, адресою, ім'ям
    if ($pt === 'vd_order' && $q->get('s')) {
        $s = $q->get('s');
        $ids = get_posts(['post_type' => 'vd_order', 'numberposts' => -1, 'fields' => 'ids', 'meta_query' => ['relation' => 'OR', ['key' => 'vd_phone', 'value' => preg_replace('/\D/', '', $s), 'compare' => 'LIKE'], ['key' => 'vd_addr', 'value' => $s, 'compare' => 'LIKE'], ['key' => 'vd_name', 'value' => $s, 'compare' => 'LIKE'], ['key' => 'vd_no', 'value' => $s]]]);
        if ($ids) { $q->set('s', ''); $q->set('post__in', $ids); }
    }
});
// зміна статусу прямо в таблиці замовлень
add_action('admin_footer-edit.php', function () {
    if (($_GET['post_type'] ?? '') !== 'vd_order') return; ?>
<script>
document.querySelectorAll('.vd-status-sel').forEach(function (s) {
  s.addEventListener('change', function () {
    var f = new FormData(); f.append('action', 'vd_set_status'); f.append('id', s.dataset.id); f.append('status', s.value); f.append('_ajax_nonce', '<?php echo wp_create_nonce('vd_set_status'); ?>');
    fetch(ajaxurl, { method: 'POST', body: f, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
      if (r.success) { s.className = 'vd-status-sel vd-pill vd-' + s.value; } else { alert('Помилка збереження'); }
    });
  });
});
</script>
<?php });
add_action('wp_ajax_vd_set_status', function () {
    check_ajax_referer('vd_set_status');
    $id = (int) ($_POST['id'] ?? 0);
    $st = sanitize_key($_POST['status'] ?? '');
    if (!current_user_can('edit_post', $id) || !isset(vd_order_statuses()[$st])) wp_send_json_error();
    update_post_meta($id, 'vd_status', $st);
    wp_send_json_success();
});

add_filter('manage_vd_product_posts_columns', function ($c) {
    return ['cb' => $c['cb'], 'vd_img' => '', 'title' => 'Назва', 'taxonomy-vd_cat' => 'Категорія', 'vd_code' => 'Код', 'vd_vol' => "Об'єм", 'vd_price' => 'Ціна', 'vd_stock' => 'Наявність', 'date' => 'Дата'];
});
add_action('manage_vd_product_posts_custom_column', function ($col, $id) {
    $g = function ($k) use ($id) { return get_post_meta($id, $k, true); };
    if ($col === 'vd_img') echo vd_product_image($id, 44);
    if ($col === 'vd_code') echo '<code>' . esc_html($g('vd_code')) . '</code>';
    if ($col === 'vd_vol') echo $g('vd_volume') ? (int) $g('vd_volume') . ' л' : '—';
    if ($col === 'vd_price') echo '<b>' . vd_money($g('vd_price')) . '</b>' . ($g('vd_old_price') ? ' <del class="description">' . vd_money($g('vd_old_price')) . '</del>' : '');
    if ($col === 'vd_stock') echo $g('vd_stock') === '0' ? '<span class="vd-pill vd-cancel">немає</span>' : '<span class="vd-pill vd-done">є</span>';
}, 10, 2);

add_filter('manage_vd_plan_posts_columns', function ($c) {
    return ['cb' => $c['cb'], 'title' => 'Тариф', 'vd_freq' => 'Частота', 'vd_bottles' => 'Бутлів / міс', 'vd_price' => 'Ціна / міс', 'vd_save' => 'Економія', 'vd_pop' => 'Популярний'];
});
add_action('manage_vd_plan_posts_custom_column', function ($col, $id) {
    $g = function ($k) use ($id) { return get_post_meta($id, $k, true); };
    $f = ['month' => 'Раз на місяць', 'week' => 'Раз на тиждень', 'office' => 'Офіс'];
    if ($col === 'vd_freq') echo esc_html($f[$g('vd_freq')] ?? '');
    if ($col === 'vd_bottles') echo (int) $g('vd_bottles');
    if ($col === 'vd_price') echo '<b>' . vd_money($g('vd_price')) . '</b>';
    if ($col === 'vd_save') echo (int) $g('vd_save') . '%';
    if ($col === 'vd_pop') echo $g('vd_popular') === '1' ? '★' : '';
}, 10, 2);

add_filter('manage_vd_zone_posts_columns', function ($c) {
    return ['cb' => $c['cb'], 'title' => 'Зона', 'vd_color' => 'Колір', 'taxonomy-vd_district' => 'Райони', 'vd_hours' => 'Час доставки', 'vd_min' => 'Мін. сума', 'vd_fee' => 'Доставка, якщо менше', 'vd_slots' => 'Інтервали'];
});
add_action('manage_vd_zone_posts_custom_column', function ($col, $id) {
    $g = function ($k) use ($id) { return get_post_meta($id, $k, true); };
    if ($col === 'vd_color') echo '<span class="vd-sw" style="background:' . esc_attr($g('vd_color')) . '"></span>';
    if ($col === 'vd_hours') echo 'до ' . (int) $g('vd_hours') . ' год';
    if ($col === 'vd_min') echo vd_money($g('vd_min'));
    if ($col === 'vd_fee') echo vd_money($g('vd_fee'));
    if ($col === 'vd_slots') echo count(vd_parse_slots($g('vd_slots'))) . ' · ' . esc_html($g('vd_slots_text'));
}, 10, 2);

add_filter('manage_vd_sub_posts_columns', function ($c) {
    return ['cb' => $c['cb'], 'title' => 'Підписка', 'vd_client' => 'Клієнт', 'vd_plan' => 'Тариф', 'vd_when' => 'День та інтервал', 'vd_next' => 'Наступна доставка', 'vd_status' => 'Статус'];
});
add_action('manage_vd_sub_posts_custom_column', function ($col, $id) {
    $g = function ($k) use ($id) { return get_post_meta($id, $k, true); };
    if ($col === 'vd_client') echo esc_html($g('vd_name')) . '<br><span class="description">' . esc_html(vd_fmt_phone($g('vd_phone'))) . '</span>';
    if ($col === 'vd_plan') echo esc_html(get_the_title((int) $g('vd_plan')));
    if ($col === 'vd_when') echo esc_html($g('vd_day') . ', ' . $g('vd_slot'));
    if ($col === 'vd_next') echo $g('vd_next') ? esc_html(date_i18n('d.m.Y', strtotime($g('vd_next')))) : '—';
    if ($col === 'vd_status') { $s = $g('vd_status') ?: 'active'; echo '<span class="vd-pill vd-' . esc_attr($s === 'cancel' ? 'cancel' : $s) . '">' . esc_html(vd_sub_statuses()[$s] ?? $s) . '</span>'; }
}, 10, 2);

add_filter('manage_vd_msg_posts_columns', function ($c) {
    return ['cb' => $c['cb'], 'title' => 'Тема і відправник', 'vd_contact' => 'Контакт', 'vd_text' => 'Повідомлення', 'vd_done' => 'Статус', 'date' => 'Дата'];
});
add_action('manage_vd_msg_posts_custom_column', function ($col, $id) {
    if ($col === 'vd_contact') echo esc_html(get_post_meta($id, 'vd_contact', true));
    if ($col === 'vd_text') echo esc_html(wp_trim_words(get_post_field('post_content', $id), 16));
    if ($col === 'vd_done') echo get_post_meta($id, 'vd_done', true) === '1' ? '<span class="vd-pill vd-done">опрацьовано</span>' : '<span class="vd-pill vd-new">нове</span>';
}, 10, 2);

/* Користувачі: телефон клієнта */
add_filter('manage_users_columns', function ($c) { $c['vd_phone'] = 'Телефон'; return $c; });
add_filter('manage_users_custom_column', function ($v, $col, $uid) { return $col === 'vd_phone' ? esc_html(vd_fmt_phone(get_user_meta($uid, 'vd_phone', true))) : $v; }, 10, 3);
$vd_profile_fields = function ($u) {
    echo '<h2>ВодаДім</h2><table class="form-table"><tr><th><label for="vd_phone">Телефон</label></th><td><input id="vd_phone" name="vd_phone" class="regular-text" value="' . esc_attr(get_user_meta($u->ID, 'vd_phone', true)) . '"></td></tr>';
    $a = vd_user_addresses($u->ID);
    echo '<tr><th>Збережені адреси</th><td>' . ($a ? esc_html(implode('; ', array_column($a, 'text'))) : '—') . '</td></tr></table>';
};
add_action('show_user_profile', $vd_profile_fields);
add_action('edit_user_profile', $vd_profile_fields);
$vd_profile_save = function ($uid) { if (current_user_can('edit_user', $uid) && isset($_POST['vd_phone'])) update_user_meta($uid, 'vd_phone', vd_norm_phone(sanitize_text_field(wp_unslash($_POST['vd_phone'])))); };
add_action('personal_options_update', $vd_profile_save);
add_action('edit_user_profile_update', $vd_profile_save);

/* ---------- сторінка налаштувань ---------- */
function vd_settings_fields() {
    return [
        'phone' => ['Телефон гарячої лінії', '+38 (032) 200-20-20'], 'email' => ['E-mail', 'hello@vodadim.lviv.ua'],
        'address' => ['Адреса офісу (UA)', 'Львів, вул. Городоцька, 120'], 'address_en' => ['Адреса офісу (EN)', 'Lviv, 120 Horodotska St.'],
        'hours' => ['Години роботи', '8:00–21:00'], 'free_from' => ['Безкоштовна доставка від, ₴', '300'],
        'promo' => ['Промокод (UA)', 'ПЕРША'], 'promo_en' => ['Промокод (EN)', 'FIRST'], 'promo_pct' => ['Знижка за промокодом, %', '15'],
    ];
}
add_action('admin_init', function () {
    register_setting('vd_settings', 'vd_settings', ['sanitize_callback' => function ($v) {
        $o = [];
        foreach (vd_settings_fields() as $k => $f) $o[$k] = sanitize_text_field($v[$k] ?? '');
        return $o;
    }]);
});
function vd_settings_page() {
    $o = get_option('vd_settings', []);
    echo '<div class="wrap"><h1>Налаштування сайту ВодаДім</h1><p>Контакти, умови доставки і промокод, які показуються на всіх сторінках сайту (українською та англійською).</p><form method="post" action="options.php">';
    settings_fields('vd_settings');
    echo '<table class="form-table">';
    foreach (vd_settings_fields() as $k => [$label, $def]) echo '<tr><th><label for="vd_' . $k . '">' . esc_html($label) . '</label></th><td><input class="regular-text" id="vd_' . $k . '" name="vd_settings[' . $k . ']" value="' . esc_attr($o[$k] ?? $def) . '"></td></tr>';
    echo '</table>';
    submit_button('Зберегти зміни');
    echo '</form></div>';
}

/* ---------- сторінка входу в адмінку ---------- */
add_action('login_enqueue_scripts', function () { ?>
<style>
body.login{background:linear-gradient(135deg,#EAF4FF 0%,#F7FBFF 55%,#E4F8FD 100%)}
#login h1 a{background:url('<?php echo esc_url(VD_URI . '/assets/favicon.svg'); ?>') center/64px no-repeat;width:72px;height:72px}
#login h1:after{content:"ВодаДім — адмін-панель";display:block;font:700 18px/1.3 sans-serif;color:#0B1F3A;margin-top:8px}
.login form{border-radius:16px;border:1px solid #E3EAF3;box-shadow:0 20px 40px rgba(11,31,58,.08)}
.wp-core-ui .button-primary{background:#0A6CFF;border-color:#0A6CFF;border-radius:10px}
</style>
<?php });
add_filter('login_headerurl', function () { return home_url('/'); });
add_filter('login_headertext', function () { return 'ВодаДім'; });
add_filter('admin_footer_text', function () { return 'ВодаДім — адміністративна панель сайту доставки питної води (тема VodaDim, ЛР5).'; });
