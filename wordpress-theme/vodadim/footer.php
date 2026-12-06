<?php
$vd_cols = [
    [t('Компанія', 'Company'), [[t('Про нас', 'About us'), vd_url('#quality')], [t('Новини', 'News'), vd_url('news')], [t('Підписки', 'Subscriptions'), vd_url('subscriptions')], [t('Контакти', 'Contacts'), vd_url('contacts')]]],
    [t('Клієнтам', 'Customers'), [[t('Каталог', 'Catalog'), vd_url('catalog')], [t('Зони доставки', 'Delivery zones'), vd_url('zones')], [t('Оформлення замовлення', 'Checkout'), vd_url('checkout')], [t('Особистий кабінет', 'My account'), is_user_logged_in() ? vd_url('cabinet') : vd_url('login')]]],
    [t('Контакти', 'Contacts'), [[vd_opt('phone', '+38 (032) 200-20-20'), 'tel:' . preg_replace('/[^\d+]/', '', vd_opt('phone', '+380322002020'))], [vd_opt('email', 'hello@vodadim.lviv.ua'), 'mailto:' . vd_opt('email', 'hello@vodadim.lviv.ua')], [vd_en() ? vd_opt('address_en', 'Lviv, 120 Horodotska St.') : vd_opt('address', 'Львів, вул. Городоцька, 120'), vd_url('contacts')], [t('Щодня ', 'Daily ') . vd_opt('hours', '8:00–21:00'), vd_url('contacts')]]],
];
?>
<footer class="footer"><div class="container">
 <div class="cols"><div class="about"><?php echo vd_logo(); ?><p style="margin-top:18px"><?php te('Доставка чистої питної води по Львову. Бутлі 6, 11 і 19 л, підписки з доставкою раз на тиждень або раз на місяць.', 'Clean drinking water delivered across Lviv. 6, 11 and 19 L bottles, weekly or monthly subscriptions.'); ?></p>
  <div class="socials"><?php foreach ([['globe', 'Facebook'], ['mail', 'Instagram'], ['phone', 'Telegram']] as [$i, $n]) echo '<a class="soc" href="#" aria-label="' . $n . '">' . vd_ic($i, '#FFFFFF', 18) . '</a>'; ?></div></div>
 <?php foreach ($vd_cols as [$h, $items]) { echo '<div class="col"><h4>' . esc_html($h) . '</h4>'; foreach ($items as [$x, $u]) echo '<a href="' . esc_url($u) . '">' . esc_html($x) . '</a>'; echo '</div>'; } ?></div>
 <div class="f-bottom"><span><?php te('© 2026 ВодаДім. Навчальний проєкт на WordPress.', '© 2026 VodaDim. Student project on WordPress.'); ?></span><span><?php te('Політика конфіденційності · Умови використання', 'Privacy policy · Terms of use'); ?> · <a href="<?php echo esc_url(admin_url()); ?>" style="color:inherit;text-decoration:underline"><?php te('Адмін-панель', 'Admin panel'); ?></a></span></div>
</div></footer>
<div class="m-tabbar"><?php foreach ([['', 'home', t('Головна', 'Home')], ['catalog', 'drop', t('Вода', 'Water')], ['zones', 'map', t('Зони', 'Zones')], ['checkout', 'cart', t('Кошик', 'Cart')], [is_user_logged_in() ? 'cabinet' : 'login', 'user', t('Кабінет', 'Account')]] as [$s, $i, $n]) echo '<a class="m-tab" data-slug="' . ($s ?: 'index') . '" href="' . esc_url(vd_url($s)) . '">' . vd_ic($i, '#98A2B3', 22) . esc_html($n) . '</a>'; ?></div>
<button class="to-top" data-top aria-label="<?php te('Вгору', 'Back to top'); ?>"><?php echo str_replace('<svg', '<svg style="transform:rotate(-90deg)"', vd_ic('arrow', '#FFFFFF', 22, 2.2)); ?></button>
<div class="toast" data-toast role="status"></div>
<?php wp_footer(); ?>
</body>
</html>
