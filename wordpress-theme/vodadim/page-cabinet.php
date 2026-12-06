<?php
/** Шаблон «Особистий кабінет»: дані клієнта з бази WordPress (замовлення, підписки, адреси) */
if (!is_user_logged_in()) { wp_safe_redirect(add_query_arg('next', 'overview', vd_url('login'))); exit; }
if (current_user_can('edit_posts')) { wp_safe_redirect(admin_url()); exit; }
$u = wp_get_current_user();
$uid = $u->ID;
$orders = get_posts(['post_type' => 'vd_order', 'numberposts' => -1, 'meta_key' => 'vd_user', 'meta_value' => $uid, 'orderby' => 'date', 'order' => 'DESC']);
$subs = array_values(array_filter(get_posts(['post_type' => 'vd_sub', 'numberposts' => -1, 'meta_key' => 'vd_user', 'meta_value' => $uid]), function ($s) { return get_post_meta($s->ID, 'vd_status', true) !== 'cancel'; }));
$addrs = vd_user_addresses($uid);
$m = function ($p, $k) { return get_post_meta($p->ID, $k, true); };
$active = null; $bottles = 0; $litres = 0; $dep = 0; $spent = 0;
foreach ($orders as $o) {
    $st = $m($o, 'vd_status');
    if (!$active && in_array($st, ['new', 'conf', 'way'], true)) $active = $o;
    if ($st !== 'cancel') $spent += (int) $m($o, 'vd_total');
    if ($st === 'done') foreach (vd_order_items($o->ID) as $code => $q) {
        $p = vd_product_by_code($code);
        $vol = $p ? (int) get_post_meta($p->ID, 'vd_volume', true) : 0;
        if ($vol) { $bottles += $q; $litres += $q * $vol; $dep += (int) get_post_meta($p->ID, 'vd_deposit', true) * $q; }
    }
}
$fmt = function ($d) { return $d ? date_i18n('d.m.Y', strtotime($d)) : ''; };
$nonce = function ($a) { return wp_nonce_field($a, 'vd_nonce', true, false) . '<input type="hidden" name="action" value="' . $a . '"><input type="hidden" name="vd_lang" value="' . vd_lang() . '">'; };
$post_url = esc_url(admin_url('admin-post.php'));
$row = function ($o) use ($m, $fmt) {
    return '<tr><td><b style="font-weight:600">№ ' . (int) $m($o, 'vd_no') . '</b></td><td>' . $fmt($m($o, 'vd_date')) . '<div class="muted" style="font-size:12px">' . esc_html($m($o, 'vd_slot')) . '</div></td><td>' . esc_html(vd_items_line(vd_order_items($o->ID))) . '</td><td>' . vd_status_pill($m($o, 'vd_status')) . '</td><td style="font-weight:600">' . vd_money($m($o, 'vd_total')) . '</td><td><button class="btn btn-ghost btn-sm" data-repeat=\'' . esc_attr(wp_json_encode(vd_order_items($o->ID))) . '\'>' . t('Повторити', 'Repeat') . '</button></td></tr>';
};
$thead = '<thead><tr><th>' . t('Номер', 'No.') . '</th><th>' . t('Дата', 'Date') . '</th><th>' . t('Склад', 'Items') . '</th><th>' . t('Статус', 'Status') . '</th><th>' . t('Сума', 'Total') . '</th><th></th></tr></thead>';
$empty = '<div class="empty" style="padding:32px;text-align:center">' . vd_ic('list', '#98A2B3', 32) . '<p style="margin:10px 0 16px">' . t('У вас ще немає замовлень.', 'You have no orders yet.') . '</p><a class="btn btn-primary btn-sm" href="' . esc_url(vd_url('catalog')) . '">' . t('Замовити воду', 'Order water') . '</a></div>';
$table = function ($list) use ($thead, $row, $empty) { return $list ? '<div class="table-wrap"><table class="table">' . $thead . '<tbody>' . implode('', array_map($row, $list)) . '</tbody></table></div>' : $empty; };
$H = function ($x) { return '<h1 class="h2" style="font-size:34px;margin-bottom:24px">' . $x . '</h1>'; };
$kpi = function ($a, $b, $d) { return '<div class="card kpi"><div class="kt">' . $a . '</div><b>' . $b . '</b><div class="kd muted">' . $d . '</div></div>'; };
$okmsg = ['saved' => t('Налаштування збережено', 'Settings saved'), 'addr' => t('Адресу збережено', 'Address saved'), 'addrdel' => t('Адресу видалено', 'Address deleted'), 'sub' => t('Підписку оформлено', 'Subscription created'), 'skip' => t('Найближчу доставку пропущено', 'Next delivery skipped'), 'pause' => t('Статус підписки змінено', 'Subscription status changed'), 'cancel' => t('Підписку скасовано', 'Subscription cancelled'), 'welcome' => t('Акаунт створено. Ласкаво просимо!', 'Account created. Welcome!')];
$errmsg = ['phone' => t('Цей телефон уже використовується або має невірний формат', 'This phone is already in use or invalid'), 'email' => t('Цей e-mail уже використовується', 'This e-mail is already in use')];
$sb = $subs ? $subs[0] : null;
$nav = [['home', t('Огляд', 'Overview'), 'overview'], ['list', t('Мої замовлення', 'My orders'), 'orders'], ['repeat', t('Підписки', 'Subscriptions'), 'subs'], ['pin', t('Адреси', 'Addresses'), 'addr'], ['box', t('Тара', 'Bottles'), 'box'], ['settings', t('Налаштування', 'Settings'), 'settings']];
get_header();
?>
<main id="main"><div class="container cab" data-cab<?php if (isset($_GET['ok']) && isset($okmsg[$_GET['ok']])) echo ' data-toast-msg="' . esc_attr($okmsg[$_GET['ok']]) . '"'; elseif (isset($_GET['err']) && isset($errmsg[$_GET['err']])) echo ' data-toast-msg="' . esc_attr($errmsg[$_GET['err']]) . '"'; ?>>
<nav class="card cab-nav" aria-label="<?php te('Розділи кабінету', 'Account sections'); ?>"><div class="user"><div class="ava"><?php echo esc_html(mb_strtoupper(implode('', array_map(function ($w) { return mb_substr($w, 0, 1); }, array_slice(preg_split('/\s+/', trim($u->display_name)), 0, 2))))); ?></div><div><b><?php echo esc_html($u->display_name); ?></b><div class="muted" style="font-size:13px"><?php echo esc_html(vd_fmt_phone(get_user_meta($uid, 'vd_phone', true))); ?></div></div></div>
<?php foreach ($nav as $i => [$n, $tx, $k]) echo '<a class="cn ' . ($i === 0 ? 'on' : '') . '" data-cab-tab="' . $k . '" href="#' . $k . '">' . vd_ic($n, '#5B6B82', 20) . esc_html($tx) . '</a>'; ?>
<a class="cn" href="<?php echo esc_url(wp_logout_url(vd_url(''))); ?>"><?php echo vd_ic('logout', '#5B6B82', 20); te('Вийти', 'Sign out'); ?></a></nav>
<div class="cab-main">
 <section data-cab-panel="overview" style="display:flex;flex-direction:column;gap:24px">
 <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap"><div><h1 class="h2" style="font-size:34px"><?php te('Вітаємо', 'Welcome'); ?>, <?php echo esc_html(strtok($u->display_name, ' ')); ?>!</h1><p class="muted"><?php te('Ось що відбувається з вашою водою', 'Here is what is happening with your water'); ?></p></div><a class="btn btn-primary" href="<?php echo esc_url(vd_url('catalog')); ?>"><?php echo vd_ic('plus', '#FFFFFF', 18, 2.4); te('Нове замовлення', 'New order'); ?></a></div>
 <?php if ($active): $st = vd_order_statuses()[$m($active, 'vd_status')]; ?>
 <div class="card resp" style="padding:28px;display:flex;gap:28px;align-items:center;background:linear-gradient(120deg,#0A6CFF 0%,#2EC5E6 100%);border:none;color:#fff">
  <div class="fc-ico" style="width:64px;height:64px;background:rgba(255,255,255,.18);border-radius:18px"><?php echo vd_ic('truck', '#FFFFFF', 32); ?></div>
  <div style="flex:1"><div style="font-size:14px;color:#E2F1FF"><?php echo t('Замовлення', 'Order') . ' № ' . (int) $m($active, 'vd_no') . ' · ' . mb_strtolower($st[0]); ?></div><div style="font-size:24px;font-weight:800;margin-top:4px"><?php echo esc_html(t('Доставка ', 'Delivery ') . $fmt($m($active, 'vd_date')) . ', ' . $m($active, 'vd_slot')); ?></div><div style="font-size:14px;color:#E2F1FF;margin-top:4px"><?php echo esc_html($m($active, 'vd_addr') . ' · ' . vd_items_line(vd_order_items($active->ID))); ?></div></div>
  <a class="btn btn-white" href="#orders"><?php te('Деталі', 'Details'); ?></a></div>
 <?php else: ?>
 <div class="card hero-empty"><div class="strip-ico" style="background:#fff"><?php echo vd_ic('drop', '#0A6CFF', 24); ?></div><div style="flex:1"><b><?php echo $orders ? t('Активних доставок немає', 'No active deliveries') : t('Тут з’явиться ваша перша доставка', 'Your first delivery will appear here'); ?></b><div class="muted" style="font-size:14px;margin-top:2px"><?php te('Оберіть воду в каталозі — оформлення займе хвилину.', 'Choose water in the catalog — checkout takes a minute.'); ?></div></div><a class="btn btn-primary btn-sm" href="<?php echo esc_url(vd_url('catalog')); ?>"><?php te('До каталогу', 'Go to catalog'); ?></a></div>
 <?php endif; ?>
 <div class="kpis"><?php
  echo $kpi(t('Підписка', 'Subscription'), $sb ? '<span style="font-size:22px;line-height:36px">' . esc_html(vd_tr((int) $m($sb, 'vd_plan'), 'title')) . '</span>' : '—', $sb ? ($m($sb, 'vd_status') === 'paused' ? t('призупинена', 'paused') : esc_html($m($sb, 'vd_day') . ', ' . $m($sb, 'vd_slot'))) : '<a href="' . esc_url(vd_url('subscriptions#setup')) . '" style="color:#0A6CFF;font-weight:600">' . t('оформити', 'subscribe') . '</a>');
  echo $kpi(t('Замовлень', 'Orders'), count($orders), t('активних: ', 'active: ') . count(array_filter($orders, function ($o) use ($m) { return in_array($m($o, 'vd_status'), ['new', 'conf', 'way'], true); })));
  echo $kpi(t('Тара вдома', 'Bottles at home'), $bottles, t('застава ', 'deposit ') . vd_money($dep));
  echo $kpi(t('Витрачено', 'Spent'), vd_money($spent), t('отримано ', 'received ') . $litres . t(' л води', ' L of water'));
 ?></div>
 <div class="card tcard"><div class="tcard-h"><h2 class="h3"><?php te('Останні замовлення', 'Recent orders'); ?></h2><a style="color:#0A6CFF;font-weight:600;font-size:14px" href="#orders"><?php te('Усі замовлення', 'All orders'); ?></a></div><?php echo $table(array_slice($orders, 0, 3)); ?></div>
 </section>

 <section data-cab-panel="orders" class="hidden"><?php echo $H(t('Мої замовлення', 'My orders')); ?><div class="card tcard"><?php echo $table($orders); ?></div></section>

 <section data-cab-panel="subs" class="hidden"><?php echo $H(t('Підписки', 'Subscriptions')); ?><div style="display:flex;flex-direction:column;gap:12px">
 <?php if (!$subs) echo '<div class="card hero-empty"><div style="flex:1"><b>' . t('Підписок поки немає', 'No subscriptions yet') . '</b><div class="muted" style="font-size:14px;margin-top:2px">' . t('З підпискою вода приходить за розкладом і дешевше на 7–13%.', 'With a subscription water arrives on schedule and costs 7–13% less.') . '</div></div></div>';
 foreach ($subs as $s): $paused = $m($s, 'vd_status') === 'paused'; $plan = (int) $m($s, 'vd_plan'); ?>
  <div class="card resp" style="padding:24px;display:flex;gap:16px;align-items:center;flex-wrap:wrap"><div class="fc-ico" style="background:#EAF4FF;width:56px;height:56px"><?php echo vd_ic('repeat', '#0A6CFF', 26); ?></div>
  <div style="flex:1;min-width:220px"><b style="font-size:17px"><?php echo t('Підписка', 'Subscription') . ' «' . esc_html(vd_tr($plan, 'title')) . '»'; ?></b> <span class="pill <?php echo $paused ? 'pill-orange' : 'pill-green'; ?>" style="margin-left:8px"><?php echo $paused ? t('Призупинена', 'Paused') : t('Активна', 'Active'); ?></span>
  <div class="muted" style="font-size:14px;margin-top:4px"><?php echo esc_html($m($s, 'vd_day') . ', ' . $m($s, 'vd_slot') . ' · ' . vd_money(get_post_meta($plan, 'vd_price', true)) . '/' . t('міс', 'mo') . ' · ' . $m($s, 'vd_addr')); ?><?php if (!$paused && $m($s, 'vd_next')) echo ' · ' . t('наступна: ', 'next: ') . $fmt($m($s, 'vd_next')); ?><?php if ((int) $m($s, 'vd_skips')) echo ' · ' . t('пропущено: ', 'skipped: ') . (int) $m($s, 'vd_skips'); ?></div></div>
  <form class="sub-actions" method="post" action="<?php echo $post_url; ?>"><?php echo $nonce('vd_sub_act'); ?><input type="hidden" name="vd_id" value="<?php echo $s->ID; ?>">
   <button class="btn btn-ghost btn-sm" name="vd_act" value="skip"><?php echo vd_ic('skip', '#0B1F3A', 16); te('Пропустити', 'Skip'); ?></button><button class="btn btn-ghost btn-sm" name="vd_act" value="pause"><?php echo vd_ic('pause', '#0B1F3A', 16); echo $paused ? t('Відновити', 'Resume') : t('Призупинити', 'Pause'); ?></button><button class="btn btn-ghost btn-sm" name="vd_act" value="cancel"><?php te('Скасувати', 'Cancel'); ?></button></form></div>
 <?php endforeach; ?></div>
 <a class="btn btn-ghost" style="margin-top:16px" href="<?php echo esc_url(vd_url('subscriptions#setup')); ?>"><?php echo vd_ic('plus', '#0B1F3A', 18, 2.4); te('Оформити підписку', 'New subscription'); ?></a></section>

 <section data-cab-panel="addr" class="hidden"><?php echo $H(t('Адреси', 'Addresses')); ?>
 <?php if (!$addrs) echo '<p class="muted" style="margin-bottom:12px">' . t('Збережених адрес немає. Адреса з першого замовлення додасться автоматично.', 'No saved addresses. The address from your first order will be added automatically.') . '</p>';
 foreach ($addrs as $i => $a): ?>
  <div class="card addr-card"><div class="strip-ico"><?php echo vd_ic('pin', '#0A6CFF', 22); ?></div><div style="flex:1"><b><?php echo esc_html($a['label']); ?></b><div class="muted" style="font-size:14px"><?php echo esc_html($a['text']); ?></div></div><?php if (!empty($a['zone'])) echo '<span class="pill pill-blue">' . t('Зона', 'Zone') . ' ' . (int) $a['zone'] . '</span>'; ?>
  <form method="post" action="<?php echo $post_url; ?>"><?php echo $nonce('vd_addr_del'); ?><input type="hidden" name="vd_i" value="<?php echo (int) $i; ?>"><button class="del"><?php te('Видалити', 'Delete'); ?></button></form></div>
 <?php endforeach; ?>
  <form class="card" style="padding:22px;margin-top:8px" method="post" action="<?php echo $post_url; ?>" data-addr-form novalidate><?php echo $nonce('vd_addr_add'); ?><h2 class="h3" style="font-size:18px;margin-bottom:14px"><?php te('Додати адресу', 'Add address'); ?></h2><div class="row"><div class="field" style="max-width:200px"><label for="a-label"><?php te('Назва', 'Label'); ?></label><div class="input"><input id="a-label" name="vd_label" required placeholder="<?php te('Дім', 'Home'); ?>"></div><span class="err-msg"><?php te('Вкажіть назву', 'Enter a label'); ?></span></div>
  <div class="field"><label for="a-text"><?php te('Адреса', 'Address'); ?></label><div class="input"><?php echo vd_ic('pin', '#5B6B82', 20); ?><input id="a-text" name="vd_addr" list="streets" required data-addr placeholder="<?php te('вул. Городоцька, 50, кв. 7', '50 Horodotska St., apt 7'); ?>"></div><span class="err-msg"><?php te('Вкажіть адресу', 'Enter an address'); ?></span></div></div>
  <div class="notice hidden" style="margin-top:12px" data-addr-zone></div><button class="btn btn-primary btn-sm" style="margin-top:14px" type="submit"><?php echo vd_ic('plus', '#FFFFFF', 16, 2.4); te('Зберегти адресу', 'Save address'); ?></button></form><?php echo vd_streets_datalist(); ?></section>

 <section data-cab-panel="box" class="hidden"><?php echo $H(t('Тара', 'Bottles')); ?><div class="kpis"><?php echo $kpi(t('Бутлів у вас', 'Bottles you have'), $bottles, t('за доставленими замовленнями', 'from delivered orders')) . $kpi(t('Застава', 'Deposit'), vd_money($dep), t('повертається при відмові', 'refundable')) . $kpi(t('Отримано води', 'Water received'), $litres . t(' л', ' L'), t('усього', 'in total')); ?></div><p class="muted" style="margin-top:16px"><?php te("Тара рахується за доставленими замовленнями. Порожні бутлі кур'єр забирає під час наступної доставки. Застава повертається при відмові від послуг.", 'Bottles are counted from delivered orders. The courier collects empty bottles on the next delivery. The deposit is refunded if you cancel the service.'); ?></p></section>

 <section data-cab-panel="settings" class="hidden"><?php echo $H(t('Налаштування', 'Settings')); ?><form class="card" style="padding:28px;max-width:560px" method="post" action="<?php echo $post_url; ?>" data-settings novalidate><?php echo $nonce('vd_profile'); ?>
  <div class="field"><label for="s-name"><?php te("Ім'я та прізвище", 'Full name'); ?></label><div class="input"><input id="s-name" name="vd_name" required autocomplete="name" value="<?php echo esc_attr($u->display_name); ?>"></div><span class="err-msg"><?php te("Вкажіть ім'я", 'Please enter your name'); ?></span></div>
  <div class="field" style="margin-top:16px"><label for="s-phone"><?php te('Телефон', 'Phone'); ?></label><div class="input"><input id="s-phone" name="vd_phone" type="tel" required data-phone value="<?php echo esc_attr(vd_fmt_phone(get_user_meta($uid, 'vd_phone', true))); ?>"></div><span class="err-msg"><?php te('Формат: +380XXXXXXXXX', 'Format: +380XXXXXXXXX'); ?></span></div>
  <div class="field" style="margin-top:16px"><label for="s-email">E-mail</label><div class="input"><input id="s-email" name="vd_email" type="email" data-email placeholder="you@example.com" value="<?php echo esc_attr($u->user_email); ?>"></div><span class="err-msg"><?php te('Невірний формат e-mail', 'Invalid e-mail'); ?></span></div>
  <label class="opt" style="margin-top:16px"><input type="checkbox" name="vd_remind" value="1" class="sr-only" data-remember <?php checked(get_user_meta($uid, 'vd_remind', true) !== '0'); ?>><span class="cb <?php echo get_user_meta($uid, 'vd_remind', true) !== '0' ? 'on' : ''; ?>"><?php echo vd_ic('check', '#FFFFFF', 14, 3); ?></span><?php te('Нагадування за день до доставки', 'Reminder a day before delivery'); ?></label>
  <button class="btn btn-primary" style="margin-top:20px" type="submit"><?php te('Зберегти', 'Save'); ?></button></form></section>
</div></div></main>
<?php get_footer();
