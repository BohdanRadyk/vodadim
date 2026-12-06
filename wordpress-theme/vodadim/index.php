<?php
/** Резервний шаблон WordPress */
get_header(); ?>
<main id="main"><div class="container entry" style="padding:48px 16px">
<?php if (have_posts()): while (have_posts()): the_post(); ?><h2 class="h3"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><?php the_excerpt(); endwhile; else: ?><p><?php te('Нічого не знайдено.', 'Nothing found.'); ?></p><?php endif; ?>
</div></main>
<?php get_footer();
