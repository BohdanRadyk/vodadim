<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<?php
$vd_user = wp_get_current_user();
$vd_staff = is_user_logged_in() && current_user_can('edit_posts') || current_user_can('edit_vd_orders');
$vd_acc_url = !is_user_logged_in() ? vd_url('login') : ($vd_staff ? admin_url() : vd_url('cabinet'));
$vd_acc_label = !is_user_logged_in() ? t('Кабінет', 'Account') : ($vd_staff ? t('Адмін-панель', 'Admin panel') : strtok($vd_user->display_name, ' '));
$vd_page = is_front_page() ? 'index' : (is_singular('vd_product') ? 'product' : (is_page() ? get_post_field('post_name', get_queried_object_id()) : 'news'));
$vd_cur = vd_current_slug();
?>
<body <?php body_class(); ?> data-lang="<?php echo vd_lang(); ?>" data-page="<?php echo esc_attr($vd_page); ?>"<?php if (is_singular('vd_product')) echo ' data-pid="' . esc_attr(vd_product_code(get_queried_object())) . '"'; ?>>
<?php wp_body_open(); ?>
<a class="sr-only" href="#main"><?php te('Перейти до змісту', 'Skip to content'); ?></a>
<div class="topbar"><div class="container">
 <div class="tb-left"><div class="tb-item"><?php echo vd_ic('clock', '#7FA6D9', 16); ?><span><?php echo esc_html(t('Доставка щодня ', 'Delivery daily ') . vd_opt('hours', '8:00–21:00')); ?></span></div><div class="tb-item"><?php echo vd_ic('pin', '#7FA6D9', 16); ?><span><?php echo esc_html(vd_en() ? vd_opt('address_en', 'Lviv, 120 Horodotska St.') : vd_opt('address', 'Львів, вул. Городоцька, 120')); ?></span></div></div>
 <div class="tb-right"><div class="tb-item"><?php echo vd_ic('truck', '#7FA6D9', 16); ?><span><?php echo esc_html(t('Безкоштовна доставка від ', 'Free delivery from ') . vd_money(vd_opt('free_from', 300))); ?></span></div><a class="tb-item" href="tel:<?php echo esc_attr(preg_replace('/[^\d+]/', '', vd_opt('phone', '+38 (032) 200-20-20'))); ?>"><?php echo vd_ic('phone', '#7FA6D9', 16); ?><span><?php echo esc_html(vd_opt('phone', '+38 (032) 200-20-20')); ?></span></a></div>
</div></div>
<header class="header"><div class="container">
 <?php echo vd_logo(); ?>
 <nav class="nav" aria-label="<?php te('Головне меню', 'Main menu'); ?>"><?php foreach (vd_nav_items() as [$slug, $name]) echo '<a href="' . esc_url(vd_url($slug)) . '" class="' . ($slug === $vd_cur ? 'active' : '') . '">' . esc_html($name) . '</a>'; ?></nav>
 <div class="h-right">
  <?php echo vd_lang_switch(); ?>
  <button class="icon-btn font-btn" data-font title="<?php te('Збільшити шрифт', 'Larger text'); ?>" aria-label="<?php te('Збільшити шрифт', 'Larger text'); ?>">A+</button>
  <a class="icon-btn" href="<?php echo esc_url(vd_url('checkout')); ?>" aria-label="<?php te('Кошик', 'Cart'); ?>"><?php echo vd_ic('cart', '#33465F', 20); ?><span class="badge" data-cart-count>0</span></a>
  <a class="btn btn-ghost btn-sm<?php echo is_user_logged_in() ? ' acc-on' : ''; ?>" href="<?php echo esc_url($vd_acc_url); ?>"><?php echo vd_ic('user', '#0B1F3A', 18); ?><span><?php echo esc_html($vd_acc_label); ?></span></a>
  <a class="btn btn-primary btn-sm" href="<?php echo esc_url(vd_url('catalog')); ?>"><?php te('Замовити воду', 'Order water'); ?></a>
  <button class="icon-btn burger" data-burger aria-label="<?php te('Меню', 'Menu'); ?>"><?php echo vd_ic('menu', '#0B1F3A', 22); ?></button>
 </div>
</div></header>
<div class="drawer" data-drawer><div class="drawer-in">
 <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px"><?php echo vd_logo(); ?><button class="icon-btn" data-close aria-label="<?php te('Закрити', 'Close'); ?>">✕</button></div>
 <?php foreach (vd_nav_items() as [$slug, $name]) echo '<a class="dl" href="' . esc_url(vd_url($slug)) . '">' . esc_html($name) . '</a>'; ?>
 <a class="dl" href="<?php echo esc_url($vd_acc_url); ?>"><?php echo esc_html(is_user_logged_in() ? $vd_acc_label : t('Особистий кабінет', 'My account')); ?></a>
 <div style="display:flex;gap:12px;align-items:center;margin-top:16px"><?php echo vd_lang_switch(); ?><button class="icon-btn font-btn" data-font>A+</button></div>
 <a class="btn btn-primary btn-lg" href="<?php echo esc_url(vd_url('catalog')); ?>" style="margin-top:16px"><?php te('Замовити воду', 'Order water'); ?></a>
 <a class="dl" href="tel:<?php echo esc_attr(preg_replace('/[^\d+]/', '', vd_opt('phone', '+380322002020'))); ?>" style="margin-top:12px"><?php echo vd_ic('phone', '#0A6CFF', 18) . ' ' . esc_html(vd_opt('phone', '+38 (032) 200-20-20')); ?></a>
</div></div>
