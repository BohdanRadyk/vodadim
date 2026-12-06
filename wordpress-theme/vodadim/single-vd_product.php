<?php
/** Сторінка товару (вміст редагується в «Товари» адмін-панелі) */
get_header();
the_post();
$p = get_post();
$code = vd_product_code($p);
$price = (int) get_post_meta($p->ID, 'vd_price', true);
$old = (int) get_post_meta($p->ID, 'vd_old_price', true);
$dep = (int) get_post_meta($p->ID, 'vd_deposit', true);
$stock = get_post_meta($p->ID, 'vd_stock', true) !== '0';
$title = vd_tr($p, 'title');
$specs = [];
foreach (preg_split('/\r?\n/', (string) vd_tr($p, 'specs')) as $l) if (strpos($l, ':') !== false) $specs[] = array_map('trim', explode(':', $l, 2));
$body = vd_en() ? get_post_meta($p->ID, 'vd_content_en', true) : $p->post_content;
$cat = vd_product_cat($p);
?>
<main id="main"><div class="container" style="padding-top:28px"><?php echo vd_crumbs([[t('Головна', 'Home'), vd_url('')], [t('Вода та обладнання', 'Water and equipment'), vd_url('catalog')], ['<span data-p-name>' . esc_html($title) . '</span>', null]]); ?></div>
<div class="container resp" style="display:flex;gap:56px;padding-top:28px" itemscope itemtype="https://schema.org/Product">
 <div style="width:580px"><div style="height:540px;border-radius:28px;background:linear-gradient(180deg,#F1F7FF 0%,#DCEBFF 100%);display:flex;align-items:center;justify-content:center;position:relative" data-p-img><?php echo vd_product_image($p, 420); ?></div></div>
 <div style="flex:1">
  <?php if ($stock): ?><span class="pill pill-green"><?php echo vd_ic('check', '#067647', 14, 2.6); te('В наявності', 'In stock'); ?></span>
  <?php else: ?><span class="pill pill-gray"><?php te('Немає в наявності', 'Out of stock'); ?></span><?php endif; ?>
  <h1 class="h2" style="margin:16px 0 10px" itemprop="name" data-p-title><?php echo esc_html($title); ?></h1>
  <p class="muted" data-p-desc itemprop="description"><?php echo esc_html(vd_tr($p, 'excerpt')); ?></p>
  <div style="display:flex;align-items:baseline;gap:12px;margin:28px 0;flex-wrap:wrap" itemprop="offers" itemscope itemtype="https://schema.org/Offer"><span class="price" style="font-size:44px" data-p-price><?php echo vd_money($price); ?></span><?php if ($old) echo '<span class="old" style="font-size:20px">' . vd_money($old) . '</span>'; ?><meta itemprop="price" content="<?php echo $price; ?>"><meta itemprop="priceCurrency" content="UAH"><?php if ($dep) echo '<span class="muted">' . esc_html(t('+ застава за тару ', '+ bottle deposit ') . vd_money($dep) . t(' (перше замовлення)', ' (first order)')) . '</span>'; ?></div>
  <?php if ($cat === 'water'): ?>
  <div style="display:flex;gap:12px" class="resp" data-mode>
   <div class="radio-card on" data-mode-opt="once"><span class="rd on"></span><div><b><?php te('Разово', 'One-time'); ?></b><div class="muted" style="font-size:13px" data-once-price><?php echo vd_money($price); ?></div></div></div>
   <div class="radio-card" data-mode-opt="sub"><span class="rd"></span><div><b><?php te('Підписка', 'Subscription'); ?></b><div style="font-size:13px;color:#12B76A;font-weight:600"><span data-sub-price><?php echo vd_money(round($price * 0.9)); ?></span> · −10%</div></div></div></div>
  <?php endif; ?>
  <?php if ($stock): ?>
  <div style="display:flex;gap:12px;margin-top:20px;flex-wrap:wrap"><div class="qty" style="height:56px"><button data-qty="-1" aria-label="−"><?php echo vd_ic('minus', '#0B1F3A', 18); ?></button><span data-qty-val>1</span><button data-qty="1" aria-label="+"><?php echo vd_ic('plus', '#0B1F3A', 18); ?></button></div><button class="btn btn-primary btn-lg" style="flex:1" data-add-product><?php echo vd_ic('cart', '#FFFFFF', 20); ?><span><?php te('Додати в кошик', 'Add to cart'); ?></span> — <span data-total><?php echo vd_money($price); ?></span></button></div>
  <?php endif; ?>
  <div class="notice blue" style="margin-top:20px"><?php echo vd_ic('truck', '#0652CC', 20); ?><a href="<?php echo esc_url(vd_url('zones')); ?>" style="text-decoration:underline"><?php te('Перевірте час доставки за вашою адресою', 'Check the delivery time for your address'); ?></a></div>
  <?php if ($specs): ?><h2 class="h3" style="margin:36px 0 6px"><?php te('Характеристики', 'Specifications'); ?></h2>
  <?php foreach ($specs as [$a, $b]) echo '<div style="display:flex;justify-content:space-between;gap:16px;padding:14px 0;border-bottom:1px solid #E3EAF3;font-size:15px"><span class="muted">' . esc_html($a) . '</span><b style="font-weight:600;text-align:right">' . esc_html($b) . '</b></div>'; endif; ?>
  <?php if (trim(wp_strip_all_tags((string) $body)) !== ''): ?><div class="entry" style="margin-top:28px"><?php echo wp_kses_post(wpautop($body)); ?></div><?php endif; ?>
 </div></div>
<div class="container" style="padding-top:72px"><h2 class="h2" style="font-size:32px;margin-bottom:28px"><?php te('Разом з цим купують', 'Frequently bought together'); ?></h2><div class="prod-grid"><?php echo vd_product_cards(4, true, $p->ID); ?></div></div>
</main>
<?php get_footer();
