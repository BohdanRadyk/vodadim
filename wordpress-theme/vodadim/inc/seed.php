<?php
/**
 * Демонстраційний вміст, який створюється один раз при активації теми:
 * категорії і товари, тарифи, райони і зони доставки, сторінки, новини, приклади замовлень.
 * Далі все редагується в адмін-панелі.
 */
if (!defined('ABSPATH')) exit;

add_action('after_switch_theme', function () {
    vd_setup_roles();
    if (!get_option('vd_seeded')) vd_seed();
    vd_rewrite_rules();
    flush_rewrite_rules();
});

function vd_insert($type, $title, $meta = [], $args = []) {
    $id = wp_insert_post(array_merge(['post_type' => $type, 'post_status' => 'publish', 'post_title' => $title], $args));
    if (!is_wp_error($id)) foreach ($meta as $k => $v) update_post_meta($id, $k, $v);
    return $id;
}

function vd_seed() {
    /* налаштування сайту */
    update_option('blogname', 'ВодаДім');
    update_option('blogdescription', 'Доставка питної води по Львову');
    update_option('timezone_string', 'Europe/Kyiv');
    update_option('date_format', 'd.m.Y');
    update_option('time_format', 'H:i');
    update_option('start_of_week', 1);
    update_option('permalink_structure', '/%year%/%monthnum%/%postname%/');
    update_option('vd_settings', ['phone' => '+38 (032) 200-20-20', 'email' => 'hello@vodadim.lviv.ua', 'address' => 'Львів, вул. Городоцька, 120', 'address_en' => 'Lviv, 120 Horodotska St.', 'hours' => '8:00–21:00', 'free_from' => '300', 'promo' => 'ПЕРША', 'promo_en' => 'FIRST', 'promo_pct' => '15']);

    /* категорії товарів */
    $cats = [];
    foreach ([['water', 'Бутлі з водою', 'Water bottles'], ['pump', 'Помпи', 'Pumps'], ['cooler', 'Кулери', 'Coolers']] as [$slug, $ua, $en]) {
        $t = term_exists($slug, 'vd_cat') ?: wp_insert_term($ua, 'vd_cat', ['slug' => $slug]);
        $cats[$slug] = (int) (is_array($t) ? $t['term_id'] : $t);
        update_term_meta($cats[$slug], 'vd_name_en', $en);
    }

    /* товари */
    $specs_water = "Тип води: артезіанська, негазована\nМінералізація: 220–350 мг/л\nДжерело: свердловина 120 м, Львівська обл.\nТермін зберігання: 6 місяців\nТара: полікарбонат, обмінна";
    $specs_water_en = "Water type: artesian, still\nMineral content: 220–350 mg/L\nSource: 120 m well, Lviv region\nShelf life: 6 months\nContainer: polycarbonate, exchangeable";
    $products = [
        ['19', '19l', 'Бутель 19 л', '19 L bottle', "Артезіанська, негазована. Оптимально для сім'ї та офісу.", 'Artesian, still. Best for families and offices.', 19, 150, 0, 200, 'water', 'Хіт продажів', 'Bestseller', 'orange'],
        ['11', '11l', 'Бутель 11 л', '11 L bottle', 'Артезіанська, негазована. Зручно для квартири.', 'Artesian, still. Handy for apartments.', 11, 105, 0, 150, 'water', '', '', 'orange'],
        ['6', '6l', 'Бутель 6 л', '6 L bottle', 'Легкий бутель з ручкою.', 'Light bottle with a handle.', 6, 70, 85, 100, 'water', '−18%', '−18%', 'green'],
        ['19k', '19l-kids', 'Бутель 19 л «Дитяча»', '19 L "Kids" bottle', 'Для дитячого харчування, знижена мінералізація.', 'For baby food, low mineral content.', 19, 175, 0, 200, 'water', 'Нове', 'New', 'blue'],
        ['pump', 'pump', 'Помпа механічна', 'Manual pump', 'Для бутлів 11 і 19 л.', 'For 11 and 19 L bottles.', 0, 220, 0, 0, 'pump', '', '', 'orange'],
        ['cooler', 'cooler', 'Кулер підлоговий', 'Floor water cooler', 'Нагрів і охолодження води.', 'Hot and cold water.', 0, 4900, 5600, 0, 'cooler', '−12%', '−12%', 'green'],
    ];
    foreach ($products as $i => [$code, $slug, $ua, $en, $dua, $den, $vol, $price, $old, $dep, $cat, $b, $ben, $bc]) {
        $specs = $vol ? "Об'єм: $vol л\n" . $specs_water : ($cat === 'pump' ? "Сумісність: бутлі 11 і 19 л\nМатеріал: харчовий пластик\nГарантія: 6 місяців" : "Нагрів: до 95 °C\nОхолодження: до 8 °C\nПотужність: 500 Вт\nГарантія: 2 роки");
        $specs_en = $vol ? "Volume: $vol L\n" . $specs_water_en : ($cat === 'pump' ? "Fits: 11 and 19 L bottles\nMaterial: food-grade plastic\nWarranty: 6 months" : "Heating: up to 95 °C\nCooling: down to 8 °C\nPower: 500 W\nWarranty: 2 years");
        if ($code === '19k') { $specs = str_replace('220–350', '120–180', $specs); $specs_en = str_replace('220–350', '120–180', $specs_en); }
        $id = vd_insert('vd_product', $ua, ['vd_code' => $code, 'vd_volume' => $vol, 'vd_price' => $price, 'vd_old_price' => $old ?: '', 'vd_deposit' => $dep, 'vd_stock' => '1', 'vd_badge' => $b, 'vd_badge_en' => $ben, 'vd_badge_color' => $bc, 'vd_specs' => $specs, 'vd_specs_en' => $specs_en, 'vd_title_en' => $en, 'vd_excerpt_en' => $den],
            ['post_name' => $slug, 'post_excerpt' => $dua, 'menu_order' => $i, 'post_content' => $vol ? '<p>Вода видобувається з артезіанської свердловини глибиною 120 м у Львівській області, проходить механічне очищення та ультрафіолетову обробку. Кожна партія перевіряється в лабораторії.</p>' : '<p>Обладнання для зручного використання бутлів удома та в офісі. Доставляємо разом із водою.</p>']);
        update_post_meta($id, 'vd_content_en', $vol ? '<p>Water comes from a 120 m deep artesian well in the Lviv region and is mechanically filtered and UV-treated. Every batch is lab-tested.</p>' : '<p>Equipment for convenient use of bottles at home and in the office. Delivered together with water.</p>');
        wp_set_object_terms($id, [$cats[$cat]], 'vd_cat');
    }

    /* тарифи підписки */
    $plans = [
        ['Раз на місяць', 'Monthly', '2 бутлі по 19 л', '2 × 19 L bottles', 280, 7, 'month', 2, '', "Доставка раз на місяць\nФіксований день і інтервал\nПауза або пропуск у кабінеті", "Delivery once a month\nFixed day and time slot\nPause or skip in your account"],
        ['Раз на тиждень', 'Weekly', '1 бутель 19 л щотижня', '1 × 19 L bottle every week', 540, 10, 'week', 4, '1', "4 доставки на місяць\nБезкоштовна доставка\nНагадування за день до доставки\nПомпа в подарунок", "4 deliveries per month\nFree delivery\nReminder a day before\nFree pump"],
        ['Офіс', 'Office', '8 бутлів по 19 л на місяць', '8 × 19 L bottles per month', 1040, 13, 'office', 8, '', "Доставка 2 рази на тиждень\nКулер в оренду за 0 ₴\nОплата за рахунком", "Delivery twice a week\nCooler rental for ₴0\nInvoice payment"],
    ];
    foreach ($plans as $i => [$ua, $en, $sub, $suben, $price, $save, $freq, $bot, $pop, $f, $fen]) {
        vd_insert('vd_plan', $ua, ['vd_title_en' => $en, 'vd_sub' => $sub, 'vd_sub_en' => $suben, 'vd_price' => $price, 'vd_save' => $save, 'vd_freq' => $freq, 'vd_product' => '19', 'vd_bottles' => $bot, 'vd_popular' => $pop, 'vd_features' => $f, 'vd_features_en' => $fen], ['menu_order' => $i]);
    }

    /* райони міста (вулиці — для визначення зони за адресою) */
    $districts = [
        'halytskyi' => ['Галицький', 'Halytskyi', 'ринок, свободи, дорошенка, коперника, руська, rynok, svobody, doroshenka, kopernyka'],
        'shevchenkivskyi' => ['Шевченківський', 'Shevchenkivskyi', 'чорновола, липинського, хмельницького, замарстинівська, шевченка, chornovola, lypynskoho, khmelnytskoho, zamarstynivska, shevchenka'],
        'zaliznychnyi' => ['Залізничний', 'Zaliznychnyi', 'городоцька, любінська, широка, horodotska, liubinska, shyroka'],
        'frankivskyi' => ['Франківський', 'Frankivskyi', 'кульпарківська, наукова, героїв упа, виговського, стрийська, naukova, kulparkivska, vyhovskoho, stryiska'],
        'lychakivskyi' => ['Личаківський', 'Lychakivskyi', 'личаківська, пекарська, зелена, мечникова, lychakivska, zelena, pekarska, mechnykova'],
        'sykhivskyi' => ['Сихівський', 'Sykhivskyi', 'сихівська, червоної калини, хуторівка, зубрівська, sykhivska, chervonoi kalyny, khutorivka, zubrivska'],
    ];
    $dt = [];
    foreach ($districts as $slug => [$ua, $en, $streets]) {
        $t = term_exists($slug, 'vd_district') ?: wp_insert_term($ua, 'vd_district', ['slug' => $slug]);
        $dt[$slug] = (int) (is_array($t) ? $t['term_id'] : $t);
        update_term_meta($dt[$slug], 'vd_name_en', $en);
        update_term_meta($dt[$slug], 'vd_streets', $streets);
    }

    /* зони доставки */
    $zones = [
        [1, 'Зона 1', 'Zone 1', '#0A6CFF', 2, 150, 50, '8:00–21:00', "08:00–10:00 | Пн–Нд | 10\n10:00–12:00 | Пн–Нд | 10\n12:00–14:00 | Пн–Нд | 10\n14:00–16:00 | Пн–Нд | 10", ['halytskyi'], 'Центр міста: доставка до 2 годин.', 'City centre: delivery within 2 hours.'],
        [2, 'Зона 2', 'Zone 2', '#4FA3FF', 3, 200, 50, '8:00–20:00', "09:00–12:00 | Пн–Сб | 20\n12:00–15:00 | Пн–Сб | 20\n15:00–18:00 | Пн–Нд | 20", ['shevchenkivskyi', 'zaliznychnyi', 'frankivskyi'], '', ''],
        [3, 'Зона 3', 'Zone 3', '#A8D2FF', 4, 250, 50, '9:00–19:00', "09:00–11:00 | Пн–Сб | 15\n11:00–13:00 | Пн–Нд | 15\n15:00–17:00 | Пн–Нд | 20", ['lychakivskyi', 'sykhivskyi'], 'Віддалені райони: доставка до 4 годин.', 'Outer districts: delivery within 4 hours.'],
    ];
    foreach ($zones as [$num, $ua, $en, $color, $h, $min, $fee, $slots_text, $slots, $ds, $note, $noteen]) {
        $id = vd_insert('vd_zone', $ua, ['vd_num' => $num, 'vd_title_en' => $en, 'vd_color' => $color, 'vd_hours' => $h, 'vd_min' => $min, 'vd_fee' => $fee, 'vd_slots_text' => $slots_text, 'vd_slots' => $slots, 'vd_note' => $note, 'vd_note_en' => $noteen], ['menu_order' => $num]);
        wp_set_object_terms($id, array_map(function ($s) use ($dt) { return $dt[$s]; }, $ds), 'vd_district');
    }

    /* сторінки сайту (шаблон обирається за адресою сторінки: page-catalog.php тощо) */
    $pages = [
        ['home', 'Головна', 'Home', ''], ['catalog', 'Вода та обладнання', 'Water and equipment', ''], ['subscriptions', 'Підписки', 'Subscriptions', ''],
        ['zones', 'Зони доставки', 'Delivery zones', ''], ['checkout', 'Оформлення замовлення', 'Checkout', ''], ['login', 'Вхід', 'Sign in', ''],
        ['cabinet', 'Особистий кабінет', 'My account', ''], ['contacts', 'Контакти', 'Contacts', ''], ['news', 'Новини', 'News', ''],
        ['delivery-terms', 'Умови доставки та оплати', 'Delivery and payment terms', "<h2>Доставка</h2><p>Доставляємо воду щодня з 8:00 до 21:00 у всі райони Львова. Час доставки залежить від зони: до 2 годин у центрі (Зона 1), до 3 годин (Зона 2) і до 4 годин у віддалених районах (Зона 3).</p><p>Доставка безкоштовна для замовлень від 300 ₴ або від мінімальної суми вашої зони. Підйом на поверх з ліфтом — безкоштовно, без ліфта — 10 ₴ за поверх.</p><h2>Оплата</h2><p>Готівкою або карткою кур'єру при отриманні, карткою онлайн. Для офісів — оплата за рахунком.</p><h2>Тара</h2><p>При першому замовленні сплачується застава за бутель (200 ₴ за 19 л). Порожні бутлі кур'єр забирає під час наступної доставки.</p>"],
    ];
    $ids = [];
    foreach ($pages as $i => [$slug, $ua, $en, $content]) {
        $ids[$slug] = vd_insert('page', $ua, ['vd_title_en' => $en], ['post_name' => $slug, 'post_content' => $content, 'menu_order' => $i]);
    }
    update_post_meta($ids['delivery-terms'], 'vd_content_en', "<h2>Delivery</h2><p>We deliver water daily from 8:00 to 21:00 to all districts of Lviv. Delivery time depends on the zone: up to 2 hours in the centre (Zone 1), up to 3 hours (Zone 2) and up to 4 hours in outer districts (Zone 3).</p><p>Delivery is free for orders from ₴300 or from your zone's minimum. Lift to your floor is free, without a lift — ₴10 per floor.</p><h2>Payment</h2><p>Cash or card to the courier, or card online. Offices can pay by invoice.</p><h2>Bottles</h2><p>A bottle deposit is paid with the first order (₴200 for 19 L). The courier collects empty bottles on the next delivery.</p>");
    update_option('show_on_front', 'page');
    update_option('page_on_front', $ids['home']);
    update_option('page_for_posts', $ids['news']);

    /* приклад вмісту WordPress прибираємо */
    foreach (get_posts(['post_type' => ['post', 'page'], 'numberposts' => -1, 'post_status' => 'any']) as $p) {
        if (in_array($p->post_name, ['hello-world', 'sample-page', 'privacy-policy', 'pryvit-svit', 'pryklad-storinky', 'polityka-konfidentsiynosti'], true) || in_array($p->post_title, ['Привіт, світ!', 'Приклад сторінки', 'Hello world!', 'Sample Page'], true)) wp_delete_post($p->ID, true);
    }
    $uncat = get_term((int) get_option('default_category'), 'category');
    if ($uncat && !is_wp_error($uncat)) wp_update_term($uncat->term_id, 'category', ['name' => 'Новини', 'slug' => 'novyny']);
    $promo = wp_insert_term('Акції', 'category', ['slug' => 'promo']);

    /* новини */
    $news = [
        ['Доставляємо в Сихівський район за 4 години', 'We deliver to Sykhivskyi district within 4 hours', 'Сихів увійшов до Зони 3: доставка щодня з 9:00 до 19:00, мінімальна сума замовлення 250 ₴.', 'Sykhiv is now in Zone 3: daily delivery from 9:00 to 19:00, minimum order ₴250.', '-6 days', null],
        ['Новий бутель 6 л зі знижкою 18%', 'New 6 L bottle with an 18% discount', 'Легкий бутель з ручкою — зручно брати з собою. До кінця місяця ціна 70 ₴ замість 85 ₴.', 'A light bottle with a handle — easy to take with you. Until the end of the month it costs ₴70 instead of ₴85.', '-3 days', 'promo'],
        ['Перше замовлення — мінус 15%', 'First order — 15% off', 'Введіть промокод ПЕРША під час оформлення замовлення або підписки і отримайте знижку 15% на воду.', 'Use the code FIRST at checkout for an order or subscription to get 15% off water.', '-1 day', 'promo'],
    ];
    foreach ($news as [$ua, $en, $txt, $txten, $when, $cat]) {
        $id = vd_insert('post', $ua, ['vd_title_en' => $en, 'vd_excerpt_en' => $txten, 'vd_content_en' => $txten], ['post_content' => '<p>' . $txt . '</p>', 'post_excerpt' => $txt, 'post_date' => wp_date('Y-m-d H:i:s', strtotime($when))]);
        if ($cat && !is_wp_error($promo)) wp_set_post_categories($id, [(int) $promo['term_id']]);
    }

    /* приклади замовлень (для дашборду і таблиці замовлень) */
    $today = wp_date('Y-m-d');
    $orders = [
        [10476, 'Наталя В.', '+380633004050', 'вул. Зелена, 150', 3, '10:00–12:00', ['19' => 2], 'done', 300],
        [10477, 'Олег Т.', '+380977077070', 'вул. Шевченка, 210', 2, '10:00–12:00', ['6' => 1], 'cancel', 70],
        [10478, 'Марта Г.', '+380661012030', 'вул. Стрийська, 77', 2, '12:00–14:00', ['11' => 3], 'done', 315],
        [10479, 'Андрій С.', '+380935554433', 'вул. Сихівська, 4', 3, '11:00–13:00', ['19' => 1], 'done', 150],
        [10480, 'ТОВ «Альфа»', '+380322451010', 'пл. Ринок, 9', 1, '12:00–14:00', ['19' => 8], 'conf', 1040],
        [10481, 'Ірина М.', '+380502221100', 'вул. Личаківська, 12', 3, '15:00–17:00', ['19' => 2], 'new', 300],
        [10482, 'Роман П.', '+380671234500', 'вул. Городоцька, 50', 2, '14:00–16:00', ['19' => 2, 'pump' => 1], 'way', 642],
    ];
    foreach ($orders as $i => [$no, $name, $phone, $addr, $zone, $slot, $items, $st, $total]) {
        vd_insert('vd_order', 'Замовлення № ' . $no, ['vd_no' => $no, 'vd_user' => 0, 'vd_name' => $name, 'vd_phone' => $phone, 'vd_addr' => $addr, 'vd_zone_num' => $zone, 'vd_date' => $today, 'vd_slot' => $slot, 'vd_items' => wp_json_encode($items), 'vd_items_text' => vd_items_to_text($items), 'vd_total' => $total, 'vd_pay' => 'Карткою онлайн', 'vd_status' => $st],
            ['post_date' => wp_date('Y-m-d H:i:s', strtotime('today 09:58') + $i * 900)]);
    }
    update_option('vd_last_order_no', 10482);
    update_option('vd_seeded', 1);
}
