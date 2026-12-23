<?php get_header(); ?>
<?php while (have_posts()) : the_post(); ?>
  <article <?php post_class(); ?>>
    <h1><?php the_title(); ?></h1>
    <?php if (is_singular('post')) : ?>
      <p class="meta"><?= esc_html(get_the_date()) ?>, by <?php the_author(); ?><?php the_tags(' · '); ?></p>
    <?php endif; ?>
    <?php the_post_thumbnail('large'); ?>
    <?php the_content(); ?>
    <?php wp_link_pages(); ?>
    <?php comments_template(); ?>
  </article>
<?php endwhile; ?>
<?php get_footer(); ?>
