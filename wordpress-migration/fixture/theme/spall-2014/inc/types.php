<?php

// Added by the developer in 2023, for the portfolio.

add_action('init', function (): void {
    register_post_type('project', [
        'labels' => ['name' => 'Projects', 'singular_name' => 'Project'],
        'public' => true,
        'has_archive' => 'projects',
        'rewrite' => ['slug' => 'projects', 'with_front' => false],
        'supports' => ['title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes'],
        'menu_icon' => 'dashicons-hammer',
        // The REST API, and so an export through it, never sees this type.
        'show_in_rest' => false,
    ]);

    register_post_type('office', [
        'labels' => ['name' => 'Offices', 'singular_name' => 'Office'],
        'public' => true,
        'rewrite' => ['slug' => 'offices', 'with_front' => false],
        'supports' => ['title', 'editor', 'thumbnail'],
        'show_in_rest' => true,
    ]);

    register_post_type('team_member', [
        'labels' => ['name' => 'Team', 'singular_name' => 'Team member'],
        'public' => true,
        'rewrite' => ['slug' => 'people', 'with_front' => false],
        'supports' => ['title', 'editor', 'thumbnail'],
        'show_in_rest' => true,
    ]);

    register_taxonomy('sector', ['project', 'page'], [
        'labels' => ['name' => 'Sectors', 'singular_name' => 'Sector'],
        'hierarchical' => true,
        'show_in_rest' => true,
        'rewrite' => ['slug' => 'sector', 'with_front' => false],
    ]);

    // Three fixed values, which somebody made a taxonomy.
    register_taxonomy('project_stage', ['project'], [
        'labels' => ['name' => 'Stages', 'singular_name' => 'Stage'],
        'hierarchical' => false,
        'public' => false,
        'show_ui' => true,
    ]);
});
