<?php get_header(); ?>
<?php while (have_posts()) : the_post(); ?>
  <article <?php post_class(); ?>>
    <h1><?php the_title(); ?></h1>
    <p class="meta">
      Started <?= esc_html((string) get_field('started_on')) ?><?php if (get_field('finished_on')) : ?>, finished <?= esc_html((string) get_field('finished_on')) ?><?php endif; ?>
    </p>
    <?php the_post_thumbnail('large'); ?>
    <?php the_content(); ?>

    <?php while (have_rows('sections')) : the_row(); ?>
      <?php if (get_row_layout() === 'text') : ?>
        <?= get_sub_field('body') ?>
      <?php elseif (get_row_layout() === 'quote') : ?>
        <blockquote><?= esc_html((string) get_sub_field('words')) ?> <cite><?= esc_html((string) get_sub_field('who')) ?></cite></blockquote>
      <?php elseif (get_row_layout() === 'photo_strip') : ?>
        <div class="gallery"><?php foreach ((array) get_sub_field('photos') as $photo) : ?><?= wp_get_attachment_image((int) $photo, 'medium') ?><?php endforeach; ?></div>
      <?php elseif (get_row_layout() === 'call_to_action') : ?>
        <aside class="cta"><h2><?= esc_html((string) get_sub_field('heading')) ?></h2><p><?= esc_html((string) get_sub_field('text')) ?></p></aside>
      <?php endif; ?>
    <?php endwhile; ?>

    <?php if (have_rows('milestones')) : ?>
      <h2>Milestones</h2>
      <table>
        <?php while (have_rows('milestones')) : the_row(); ?>
          <tr><td><?= esc_html((string) get_sub_field('date')) ?></td><td><?= esc_html((string) get_sub_field('title')) ?></td><td><?= get_sub_field('done') ? 'Done' : '' ?></td></tr>
        <?php endwhile; ?>
      </table>
    <?php endif; ?>
  </article>
<?php endwhile; ?>
<?php get_footer(); ?>
