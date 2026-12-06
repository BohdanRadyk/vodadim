<?php
/** Окрема новина */
get_header();
the_post();
$p = get_post();
$en = vd_en() ? get_post_meta($p->ID, 'vd_content_en', true) : '';
?>
<main id="main"><div class="page-head"><div class="container"><?php echo vd_crumbs([[t('Головна', 'Home'), vd_url('')], [t('Новини', 'News'), vd_url('news')], [esc_html(vd_tr($p, 'title')), null]]); ?><h1 class="h2"><?php echo esc_html(vd_tr($p, 'title')); ?></h1><p class="lead"><?php echo esc_html(get_the_date('d.m.Y')); ?></p></div></div>
<div class="container entry" style="padding-top:40px;max-width:860px"><?php if (has_post_thumbnail()) the_post_thumbnail('large', ['style' => 'border-radius:20px;margin-bottom:24px;height:auto']); ?><?php if ($en) echo wp_kses_post(wpautop($en)); else the_content(); ?>
<p style="margin-top:32px"><a class="btn btn-ghost" href="<?php echo esc_url(vd_url('news')); ?>">← <?php te('Усі новини', 'All news'); ?></a></p></div></main>
<?php get_footer();
