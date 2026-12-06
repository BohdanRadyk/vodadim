<?php
/**
 * Сутності системи з ТЗ (розділ 7): товари і категорії, тарифи підписки, зони доставки і райони,
 * замовлення, підписки клієнтів, звернення. Ролі: адміністратор, контент-менеджер, оператор, клієнт.
 */
if (!defined('ABSPATH')) exit;

function vd_order_statuses() {
    return [
        'new'    => [t('Нове', 'New'), 'pill-orange'],
        'conf'   => [t('Підтверджене', 'Confirmed'), 'pill-gray'],
        'way'    => [t('В дорозі', 'On the way'), 'pill-blue'],
        'done'   => [t('Доставлено', 'Delivered'), 'pill-green'],
        'cancel' => [t('Скасоване', 'Cancelled'), 'pill-red'],
    ];
}
function vd_sub_statuses() {
    return ['active' => t('Активна', 'Active'), 'paused' => t('Призупинена', 'Paused'), 'cancel' => t('Скасована', 'Cancelled')];
}

add_action('init', 'vd_register_types');
function vd_register_types() {
    $labels = function ($one, $many, $add, $gen) {
        return ['name' => $many, 'singular_name' => $one, 'menu_name' => $many, 'add_new' => 'Додати', 'add_new_item' => $add,
            'edit_item' => 'Редагувати ' . $gen, 'new_item' => $add, 'view_item' => 'Переглянути', 'search_items' => 'Пошук',
            'not_found' => 'Нічого не знайдено', 'not_found_in_trash' => 'У кошику порожньо', 'all_items' => 'Усі ' . mb_strtolower($many)];
    };
    $item_caps = ['capability_type' => ['vd_item', 'vd_items'], 'map_meta_cap' => true];
    $order_caps = ['capability_type' => ['vd_order', 'vd_orders'], 'map_meta_cap' => true];

    register_post_type('vd_product', $item_caps + [
        'labels' => $labels('Товар', 'Товари', 'Додати товар', 'товар'),
        'public' => true, 'show_in_rest' => true, 'menu_icon' => 'dashicons-filter', 'menu_position' => 26,
        'supports' => ['title', 'editor', 'excerpt', 'thumbnail', 'page-attributes'],
        'rewrite' => ['slug' => 'product', 'with_front' => false], 'has_archive' => false,
    ]);
    register_taxonomy('vd_cat', 'vd_product', [
        'labels' => ['name' => 'Категорії товарів', 'singular_name' => 'Категорія', 'menu_name' => 'Категорії', 'add_new_item' => 'Додати категорію', 'edit_item' => 'Редагувати категорію', 'search_items' => 'Пошук категорій', 'all_items' => 'Усі категорії', 'parent_item' => 'Батьківська категорія'],
        'hierarchical' => true, 'show_admin_column' => true, 'show_in_rest' => true, 'public' => false, 'show_ui' => true,
        'capabilities' => ['manage_terms' => 'edit_vd_items', 'edit_terms' => 'edit_vd_items', 'delete_terms' => 'edit_vd_items', 'assign_terms' => 'edit_vd_items'],
    ]);
    register_post_type('vd_plan', $item_caps + [
        'labels' => $labels('Тариф', 'Тарифи підписки', 'Додати тариф', 'тариф'),
        'public' => false, 'show_ui' => true, 'show_in_rest' => true, 'menu_icon' => 'dashicons-update', 'menu_position' => 27,
        'supports' => ['title', 'page-attributes'],
    ]);
    register_post_type('vd_zone', $item_caps + [
        'labels' => $labels('Зона доставки', 'Зони доставки', 'Додати зону доставки', 'зону'),
        'public' => false, 'show_ui' => true, 'show_in_rest' => true, 'menu_icon' => 'dashicons-location-alt', 'menu_position' => 28,
        'supports' => ['title', 'page-attributes'],
    ]);
    register_taxonomy('vd_district', 'vd_zone', [
        'labels' => ['name' => 'Райони міста', 'singular_name' => 'Район', 'menu_name' => 'Райони', 'add_new_item' => 'Додати район', 'edit_item' => 'Редагувати район', 'search_items' => 'Пошук районів', 'all_items' => 'Усі райони', 'choose_from_most_used' => 'Обрати з наявних'],
        'hierarchical' => true, 'show_admin_column' => true, 'show_in_rest' => true, 'public' => false, 'show_ui' => true,
        'capabilities' => ['manage_terms' => 'edit_vd_items', 'edit_terms' => 'edit_vd_items', 'delete_terms' => 'edit_vd_items', 'assign_terms' => 'edit_vd_items'],
    ]);
    register_post_type('vd_order', $order_caps + [
        'labels' => $labels('Замовлення', 'Замовлення', 'Нове замовлення', 'замовлення'),
        'public' => false, 'show_ui' => true, 'menu_icon' => 'dashicons-cart', 'menu_position' => 3,
        'supports' => ['title'],
    ]);
    register_post_type('vd_sub', $order_caps + [
        'labels' => $labels('Підписка клієнта', 'Підписки клієнтів', 'Додати підписку', 'підписку'),
        'public' => false, 'show_ui' => true, 'menu_icon' => 'dashicons-backup', 'menu_position' => 4,
        'supports' => ['title'],
    ]);
    register_post_type('vd_msg', $order_caps + [
        'labels' => $labels('Звернення', 'Звернення', 'Додати звернення', 'звернення'),
        'public' => false, 'show_ui' => true, 'menu_icon' => 'dashicons-email-alt', 'menu_position' => 5,
        'supports' => ['title', 'editor'],
    ]);
}

/* ---------- ролі та права ---------- */
function vd_setup_roles() {
    $item = ['edit_vd_item', 'read_vd_item', 'delete_vd_item', 'edit_vd_items', 'edit_others_vd_items', 'publish_vd_items', 'read_private_vd_items', 'delete_vd_items', 'delete_published_vd_items', 'delete_others_vd_items', 'edit_published_vd_items', 'delete_private_vd_items', 'edit_private_vd_items'];
    $order = array_map(function ($c) { return str_replace('vd_item', 'vd_order', $c); }, $item);
    $admin = get_role('administrator');
    foreach (array_merge($item, $order, ['vd_settings']) as $c) $admin->add_cap($c);
    remove_role('vd_manager'); remove_role('vd_operator'); remove_role('vd_customer');
    $editor = get_role('editor');
    $mcaps = $editor ? $editor->capabilities : ['read' => true];
    foreach ($item as $c) $mcaps[$c] = true;
    add_role('vd_manager', 'Контент-менеджер', $mcaps);
    $ocaps = ['read' => true, 'list_users' => true];
    foreach ($order as $c) $ocaps[$c] = true;
    add_role('vd_operator', 'Оператор замовлень', $ocaps);
    add_role('vd_customer', 'Клієнт', ['read' => true]);
}

/* ---------- поля (метабокси) ---------- */
function vd_fields() {
    $colors = ['#0A6CFF' => 'Синій', '#4FA3FF' => 'Блакитний', '#A8D2FF' => 'Світло-блакитний', '#12B76A' => 'Зелений', '#FF8A3D' => 'Помаранчевий', '#9B8AFB' => 'Фіолетовий'];
    return [
        'vd_product' => [
            'Ціна і наявність' => [
                ['vd_code', 'Код товару (для кошика)', 'text', 'Латиницею, напр. 19, 11, 6, 19k, pump'],
                ['vd_volume', "Об'єм, л", 'select', [0 => '— (не вода)', 6 => '6 л', 11 => '11 л', 19 => '19 л']],
                ['vd_price', 'Ціна, ₴', 'number'],
                ['vd_old_price', 'Стара ціна (знижка), ₴', 'number', 'Залиште порожнім, якщо знижки немає'],
                ['vd_deposit', 'Застава за тару, ₴', 'number'],
                ['vd_stock', 'В наявності', 'checkbox'],
                ['vd_badge', 'Мітка на картці', 'text', 'Напр. «Хіт продажів», «−18%», «Нове»'],
                ['vd_badge_en', 'Мітка (EN)', 'text'],
                ['vd_badge_color', 'Колір мітки', 'select', ['orange' => 'Помаранчевий', 'green' => 'Зелений', 'blue' => 'Синій']],
            ],
            'Характеристики' => [
                ['vd_specs', 'Характеристики (UA)', 'textarea', 'Кожен рядок: Назва: значення'],
                ['vd_specs_en', 'Характеристики (EN)', 'textarea', 'Each line: Name: value'],
            ],
            'Англійська версія' => [
                ['vd_title_en', 'Назва (EN)', 'text'],
                ['vd_excerpt_en', 'Короткий опис (EN)', 'textarea'],
            ],
        ],
        'vd_plan' => [
            'Параметри тарифу' => [
                ['vd_freq', 'Частота доставки', 'select', ['month' => 'Раз на місяць', 'week' => 'Раз на тиждень', 'office' => 'Офіс (2 рази на тиждень)']],
                ['vd_product', 'Товар (код)', 'text', 'Напр. 19'],
                ['vd_bottles', 'Бутлів на місяць', 'number'],
                ['vd_price', 'Ціна за місяць, ₴', 'number'],
                ['vd_save', 'Економія, %', 'number'],
                ['vd_popular', 'Позначити «Популярний»', 'checkbox'],
                ['vd_sub', 'Підзаголовок (UA)', 'text', 'Напр. «1 бутель 19 л щотижня»'],
                ['vd_features', 'Переваги (UA)', 'textarea', 'Кожна перевага з нового рядка'],
            ],
            'Англійська версія' => [
                ['vd_title_en', 'Назва (EN)', 'text'],
                ['vd_sub_en', 'Підзаголовок (EN)', 'text'],
                ['vd_features_en', 'Переваги (EN)', 'textarea'],
            ],
        ],
        'vd_zone' => [
            'Параметри зони' => [
                ['vd_num', 'Номер зони', 'number'],
                ['vd_color', 'Колір зони на карті', 'select', $colors],
                ['vd_hours', 'Час доставки, год', 'number'],
                ['vd_min', 'Мінімальна сума замовлення, ₴', 'number'],
                ['vd_fee', 'Вартість доставки, якщо сума менша, ₴', 'number'],
                ['vd_slots_text', 'Години доставки (для сайту)', 'text', 'Напр. 8:00–21:00'],
                ['vd_slots', 'Інтервали доставки', 'textarea', 'Кожен рядок: інтервал | дні | ліміт замовлень. Напр.: 09:00–11:00 | Пн–Сб | 15'],
                ['vd_note', 'Примітка для клієнтів (UA)', 'textarea'],
            ],
            'Англійська версія' => [
                ['vd_title_en', 'Назва (EN)', 'text'],
                ['vd_note_en', 'Примітка (EN)', 'textarea'],
            ],
        ],
        'vd_order' => [
            'Клієнт і доставка' => [
                ['vd_status', 'Статус', 'select', array_map(function ($s) { return $s[0]; }, vd_order_statuses())],
                ['vd_name', "Ім'я клієнта", 'text'],
                ['vd_phone', 'Телефон', 'text'],
                ['vd_addr', 'Адреса доставки', 'text'],
                ['vd_zone_num', 'Зона доставки', 'select', [0 => '— не визначено', 1 => 'Зона 1', 2 => 'Зона 2', 3 => 'Зона 3']],
                ['vd_date', 'Дата доставки', 'date'],
                ['vd_slot', 'Інтервал', 'text', 'Напр. 14:00–16:00'],
                ['vd_pay', 'Спосіб оплати', 'text'],
                ['vd_comment', 'Коментар клієнта', 'textarea'],
            ],
            'Склад і сума' => [
                ['vd_items_text', 'Склад замовлення', 'textarea', 'Кожен рядок: код товару × кількість, напр. 19 × 2'],
                ['vd_total', 'Сума до оплати, ₴', 'number'],
                ['vd_user', 'Клієнт (ID облікового запису)', 'user'],
            ],
        ],
        'vd_sub' => [
            'Підписка' => [
                ['vd_status', 'Статус', 'select', vd_sub_statuses()],
                ['vd_plan', 'Тариф', 'plan'],
                ['vd_user', 'Клієнт', 'user'],
                ['vd_name', "Ім'я", 'text'],
                ['vd_phone', 'Телефон', 'text'],
                ['vd_addr', 'Адреса', 'text'],
                ['vd_day', 'День доставки', 'text'],
                ['vd_slot', 'Інтервал', 'text'],
                ['vd_next', 'Наступна доставка', 'date'],
                ['vd_skips', 'Пропущено доставок', 'number'],
            ],
        ],
        'vd_msg' => [
            'Контакти' => [
                ['vd_name', "Ім'я", 'text'],
                ['vd_contact', 'Телефон або e-mail', 'text'],
                ['vd_done', 'Опрацьовано', 'checkbox'],
            ],
        ],
        'page' => [
            'Англійська версія сторінки' => [
                ['vd_title_en', 'Заголовок (EN)', 'text'],
                ['vd_content_en', 'Текст сторінки (EN)', 'textarea', 'Для сторінок зі своїм шаблоном (каталог, зони тощо) тексти задані в темі'],
            ],
        ],
        'post' => [
            'Англійська версія новини' => [
                ['vd_title_en', 'Заголовок (EN)', 'text'],
                ['vd_excerpt_en', 'Короткий опис (EN)', 'textarea'],
                ['vd_content_en', 'Текст новини (EN)', 'textarea'],
            ],
        ],
    ];
}

add_action('add_meta_boxes', function ($type) {
    $f = vd_fields();
    if (empty($f[$type])) return;
    $i = 0;
    foreach ($f[$type] as $title => $fields) {
        add_meta_box('vd_box_' . $i++, $title, 'vd_render_box', $type, ($type === 'page' || $type === 'post') ? 'normal' : 'normal', 'high', ['fields' => $fields]);
    }
});

function vd_render_box($post, $box) {
    static $nonce = false;
    if (!$nonce) { wp_nonce_field('vd_save_meta', 'vd_meta_nonce'); $nonce = true; }
    echo '<table class="form-table vd-fields"><tbody>';
    foreach ($box['args']['fields'] as $f) {
        [$key, $label, $type] = $f;
        $opt = $f[3] ?? null;
        $val = get_post_meta($post->ID, $key, true);
        if ($key === 'vd_items_text' && $val === '') $val = vd_items_to_text(vd_order_items($post->ID));
        echo '<tr><th scope="row"><label for="' . esc_attr($key) . '">' . esc_html($label) . '</label></th><td>';
        $name = 'vd_meta[' . esc_attr($key) . ']';
        switch ($type) {
            case 'textarea':
                echo '<textarea class="large-text" rows="4" id="' . esc_attr($key) . '" name="' . $name . '">' . esc_textarea($val) . '</textarea>';
                break;
            case 'select':
                echo '<select id="' . esc_attr($key) . '" name="' . $name . '">';
                foreach ($opt as $k => $v) echo '<option value="' . esc_attr($k) . '"' . selected((string) $val, (string) $k, false) . '>' . esc_html($v) . '</option>';
                echo '</select>';
                if ($key === 'vd_color' && $val) echo ' <span style="display:inline-block;width:18px;height:18px;border-radius:5px;vertical-align:middle;background:' . esc_attr($val) . '"></span>';
                $opt = null;
                break;
            case 'checkbox':
                echo '<input type="hidden" name="' . $name . '" value="0"><label><input type="checkbox" id="' . esc_attr($key) . '" name="' . $name . '" value="1"' . checked($val, '1', false) . '> так</label>';
                $opt = null;
                break;
            case 'user':
                wp_dropdown_users(['name' => 'vd_meta[' . $key . ']', 'id' => $key, 'selected' => (int) $val, 'show_option_none' => '— гість (без облікового запису)', 'option_none_value' => 0, 'role__in' => ['vd_customer', 'administrator']]);
                break;
            case 'plan':
                echo '<select id="' . esc_attr($key) . '" name="' . $name . '">';
                foreach (get_posts(['post_type' => 'vd_plan', 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC']) as $p) echo '<option value="' . $p->ID . '"' . selected((int) $val, $p->ID, false) . '>' . esc_html($p->post_title) . '</option>';
                echo '</select>';
                break;
            default:
                echo '<input type="' . ($type === 'number' ? 'number' : ($type === 'date' ? 'date' : 'text')) . '" class="' . ($type === 'number' ? 'small-text' : 'regular-text') . '" id="' . esc_attr($key) . '" name="' . $name . '" value="' . esc_attr($val) . '">';
        }
        if (is_string($opt) && $opt !== '') echo '<p class="description">' . esc_html($opt) . '</p>';
        echo '</td></tr>';
    }
    echo '</tbody></table>';
}

add_action('save_post', function ($id, $post) {
    if (!isset($_POST['vd_meta_nonce']) || !wp_verify_nonce($_POST['vd_meta_nonce'], 'vd_save_meta')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $id)) return;
    $f = vd_fields();
    if (empty($f[$post->post_type]) || empty($_POST['vd_meta']) || !is_array($_POST['vd_meta'])) return;
    foreach ($f[$post->post_type] as $fields) foreach ($fields as $fd) {
        $k = $fd[0];
        if (!array_key_exists($k, $_POST['vd_meta'])) continue;
        $v = wp_unslash($_POST['vd_meta'][$k]);
        $v = $fd[2] === 'textarea' ? sanitize_textarea_field($v) : sanitize_text_field($v);
        if ($k === 'vd_items_text') { update_post_meta($id, 'vd_items', wp_json_encode(vd_text_to_items($v))); }
        update_post_meta($id, $k, $v);
    }
}, 10, 2);

/* Райони: англійська назва, вулиці для визначення зони за адресою */
add_action('vd_district_edit_form_fields', function ($term) {
    $en = get_term_meta($term->term_id, 'vd_name_en', true);
    $st = get_term_meta($term->term_id, 'vd_streets', true);
    wp_nonce_field('vd_term', 'vd_term_nonce');
    echo '<tr class="form-field"><th><label for="vd_name_en">Назва (EN)</label></th><td><input id="vd_name_en" name="vd_name_en" value="' . esc_attr($en) . '"></td></tr>';
    echo '<tr class="form-field"><th><label for="vd_streets">Вулиці району</label></th><td><textarea id="vd_streets" name="vd_streets" rows="4">' . esc_textarea($st) . '</textarea><p class="description">Через кому, малими літерами (укр. та англ.) — за ними сайт визначає район і зону доставки за адресою клієнта.</p></td></tr>';
});
add_action('vd_district_add_form_fields', function () {
    wp_nonce_field('vd_term', 'vd_term_nonce');
    echo '<div class="form-field"><label for="vd_name_en">Назва (EN)</label><input id="vd_name_en" name="vd_name_en"></div>';
    echo '<div class="form-field"><label for="vd_streets">Вулиці району</label><textarea id="vd_streets" name="vd_streets" rows="4"></textarea><p>Через кому, малими літерами.</p></div>';
});
$vd_save_term = function ($term_id) {
    if (!isset($_POST['vd_term_nonce']) || !wp_verify_nonce($_POST['vd_term_nonce'], 'vd_term')) return;
    if (!current_user_can('edit_vd_items')) return;
    if (isset($_POST['vd_name_en'])) update_term_meta($term_id, 'vd_name_en', sanitize_text_field(wp_unslash($_POST['vd_name_en'])));
    if (isset($_POST['vd_streets'])) update_term_meta($term_id, 'vd_streets', sanitize_textarea_field(wp_unslash($_POST['vd_streets'])));
};
add_action('created_vd_district', $vd_save_term);
add_action('edited_vd_district', $vd_save_term);
add_action('vd_cat_edit_form_fields', function ($term) {
    wp_nonce_field('vd_term', 'vd_term_nonce');
    echo '<tr class="form-field"><th><label for="vd_name_en">Назва (EN)</label></th><td><input id="vd_name_en" name="vd_name_en" value="' . esc_attr(get_term_meta($term->term_id, 'vd_name_en', true)) . '"></td></tr>';
});
add_action('edited_vd_cat', $vd_save_term);

/* Склад замовлення: {"19":2,"pump":1} <-> "19 × 2" */
function vd_order_items($id) {
    $j = json_decode((string) get_post_meta($id, 'vd_items', true), true);
    return is_array($j) ? $j : [];
}
function vd_items_to_text($items) {
    $o = [];
    foreach ($items as $code => $q) $o[] = $code . ' × ' . (int) $q;
    return implode("\n", $o);
}
function vd_text_to_items($text) {
    $o = [];
    foreach (preg_split('/\r?\n/', (string) $text) as $line) {
        if (preg_match('/^\s*([\w-]+)\s*[×x*]\s*(\d+)/u', $line, $m)) $o[$m[1]] = (int) $m[2];
    }
    return $o;
}
