<?php
/** Новини (записи блогу) — сторінка /news/ */
get_header();
echo vd_page_head(t('Новини та акції', 'News & promotions'), t('Нові райони доставки, акції та новини ВодаДім.', 'New delivery districts, promotions and VodaDim news.'), t('Новини', 'News'));
?>
<main id="main"><div class="container" style="padding-top:40px"><div class="news-grid">
<?php if (have_posts()): while (have_posts()): the_post(); $p = get_post(); $cats = get_the_category(); ?>
 <article class="card news-card">
  <a class="news-img" href="<?php the_permalink(); ?>"><?php if (has_post_thumbnail()) the_post_thumbnail('medium_large'); else echo '<span>' . vd_ic('news', '#0A6CFF', 40) . '</span>'; ?></a>
  <div class="news-body"><div class="muted" style="font-size:13px"><?php echo esc_html(get_the_date('d.m.Y') . ($cats ? ' · ' . $cats[0]->name : '')); ?></div>
  <h2 class="h3" style="margin:8px 0"><a href="<?php the_permalink(); ?>"><?php echo esc_html(vd_tr($p, 'title')); ?></a></h2>
  <p class="muted"><?php echo esc_html(wp_trim_words(vd_tr($p, 'excerpt') ?: wp_strip_all_tags(vd_tr($p, 'content')), 26)); ?></p>
  <a class="btn btn-ghost btn-sm" style="margin-top:16px" href="<?php the_permalink(); ?>"><?php te('Читати', 'Read more'); ?></a></div>
 </article>
<?php endwhile; else: ?><p class="muted"><?php te('Новин поки немає.', 'No news yet.'); ?></p><?php endif; ?>
</div><div style="margin-top:32px"><?php the_posts_pagination(['prev_text' => '←', 'next_text' => '→']); ?></div></div></main>
<?php get_footer();
