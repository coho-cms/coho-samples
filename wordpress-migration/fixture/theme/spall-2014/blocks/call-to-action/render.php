<?php $link = get_field('link'); ?>
<aside class="cta">
  <h2><?= esc_html((string) get_field('heading')) ?></h2>
  <p><?= esc_html((string) get_field('text')) ?></p>
  <?php if ($link) : ?>
    <p><a href="<?= esc_url($link['url']) ?>"><?= esc_html($link['title']) ?></a></p>
  <?php endif; ?>
</aside>
