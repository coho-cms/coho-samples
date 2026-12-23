<?php get_header(); ?>
<?php if (is_archive() || is_search()) : ?><h1><?php the_archive_title(); ?></h1><?php endif; ?>
<?php while (have_posts()) : the_post(); ?>
  <article <?php post_class(); ?>>
    <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
    <p class="meta"><?= esc_html(get_the_date()) ?></p>
    <?php the_excerpt(); ?>
  </article>
<?php endwhile; ?>
<?php the_posts_pagination(); ?>
<?php get_footer(); ?>
