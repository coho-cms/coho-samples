<?php

/**
 * The firm's theme. Post types, taxonomies, and shortcodes are registered here, so a site
 * that changes theme loses all three. That is on purpose: see TYPE-01 and BODY-05.
 */

require __DIR__ . '/inc/types.php';
require __DIR__ . '/inc/shortcodes.php';
require __DIR__ . '/inc/fields.php';

add_action('after_setup_theme', function (): void {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('post-formats', ['aside', 'gallery', 'link', 'quote', 'video']);
    add_theme_support('html5', ['caption', 'gallery', 'comment-list', 'comment-form']);
    register_nav_menus(['main' => 'Main menu', 'footer' => 'Footer menu']);
});

add_action('widgets_init', function (): void {
    // The classic widgets screen, as the site has always had.
    remove_theme_support('widgets-block-editor');
    register_sidebar(['id' => 'footer', 'name' => 'Footer', 'before_widget' => '<section>', 'after_widget' => '</section>']);
});

add_action('wp_enqueue_scripts', function (): void {
    wp_enqueue_style('spall-2014', get_stylesheet_uri(), [], '4.2');
});
