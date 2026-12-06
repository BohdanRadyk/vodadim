<?php
/** Звичайна сторінка (створюється в «Сторінки» адмін-панелі) */
get_header();
the_post();
$vd_body = vd_en() ? get_post_meta(get_the_ID(), 'vd_content_en', true) : '';
echo vd_page_head(esc_html(vd_tr(get_post(), 'title')), esc_html(vd_tr(get_post(), 'excerpt')), esc_html(vd_tr(get_post(), 'title')));
?>
<main id="main"><div class="container entry" style="padding-top:40px;max-width:860px"><?php if ($vd_body) echo wp_kses_post(wpautop($vd_body)); else the_content(); ?></div></main>
<?php get_footer();
