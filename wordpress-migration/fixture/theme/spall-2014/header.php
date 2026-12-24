<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php if (get_option('options_notice_on') === '1') : ?>
  <div class="notice"><div class="wrap"><?= esc_html((string) get_option('options_notice_text')) ?></div></div>
<?php endif; ?>
<header class="masthead"><div class="wrap">
  <a class="name" href="<?= esc_url(home_url('/')) ?>"><?php bloginfo('name'); ?></a>
  <?php if (function_exists('pll_the_languages')) : ?>
    <ul class="languages"><?php pll_the_languages(['hide_if_no_translation' => 1, 'hide_current' => 1]); ?></ul>
  <?php endif; ?>
  <?php wp_nav_menu(['theme_location' => 'main', 'container' => 'nav', 'fallback_cb' => false]); ?>
</div></header>
<main><div class="wrap">
