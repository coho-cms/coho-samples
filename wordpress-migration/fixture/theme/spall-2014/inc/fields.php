<?php

/**
 * Custom fields, defined three ways, as they often are on one site:
 *
 *  - "Project details" was made in the admin screens, so it is in the database only;
 *  - "Office details" is a JSON file, in acf-json;
 *  - the rest are here, in PHP.
 */

add_action('acf/init', function (): void {
    acf_add_options_page(['page_title' => 'Site settings', 'menu_slug' => 'site-settings', 'post_id' => 'options']);

    acf_add_local_field_group([
        'key' => 'group_site_settings',
        'title' => 'Site settings',
        'location' => [[['param' => 'options_page', 'operator' => '==', 'value' => 'site-settings']]],
        'fields' => [
            ['key' => 'field_ss_phone', 'name' => 'phone', 'label' => 'Phone', 'type' => 'text'],
            ['key' => 'field_ss_email', 'name' => 'enquiries_email', 'label' => 'Enquiries email', 'type' => 'email'],
            ['key' => 'field_ss_notice_on', 'name' => 'notice_on', 'label' => 'Show the notice bar', 'type' => 'true_false'],
            ['key' => 'field_ss_notice', 'name' => 'notice_text', 'label' => 'Notice bar', 'type' => 'text'],
            [
                'key' => 'field_ss_social', 'name' => 'social_links', 'label' => 'Social links', 'type' => 'repeater',
                'sub_fields' => [
                    ['key' => 'field_ss_social_label', 'name' => 'label', 'label' => 'Label', 'type' => 'text'],
                    ['key' => 'field_ss_social_url', 'name' => 'url', 'label' => 'URL', 'type' => 'url'],
                ],
            ],
        ],
    ]);

    acf_add_local_field_group([
        'key' => 'group_team_member',
        'title' => 'Team member',
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'team_member']]],
        'fields' => [
            ['key' => 'field_tm_job_title', 'name' => 'job_title', 'label' => 'Job title', 'type' => 'text'],
            ['key' => 'field_tm_years', 'name' => 'years_experience', 'label' => 'Years of experience', 'type' => 'number'],
            [
                'key' => 'field_tm_disciplines', 'name' => 'disciplines', 'label' => 'Disciplines', 'type' => 'checkbox',
                'choices' => ['highways' => 'Highways', 'traffic' => 'Traffic', 'drainage' => 'Drainage', 'structures' => 'Structures'],
            ],
            ['key' => 'field_tm_login', 'name' => 'login', 'label' => 'Site login', 'type' => 'user', 'return_format' => 'id'],
        ],
    ]);

    acf_add_local_field_group([
        'key' => 'group_sector',
        'title' => 'Sector',
        'location' => [[['param' => 'taxonomy', 'operator' => '==', 'value' => 'sector']]],
        'fields' => [
            ['key' => 'field_se_color', 'name' => 'color', 'label' => 'Color', 'type' => 'color_picker'],
            ['key' => 'field_se_icon', 'name' => 'icon', 'label' => 'Icon', 'type' => 'image', 'return_format' => 'id'],
        ],
    ]);

    acf_add_local_field_group([
        'key' => 'group_call_to_action',
        'title' => 'Call to action',
        'location' => [[['param' => 'block', 'operator' => '==', 'value' => 'acf/call-to-action']]],
        'fields' => [
            ['key' => 'field_cta_heading', 'name' => 'heading', 'label' => 'Heading', 'type' => 'text'],
            ['key' => 'field_cta_text', 'name' => 'text', 'label' => 'Text', 'type' => 'textarea'],
            ['key' => 'field_cta_link', 'name' => 'link', 'label' => 'Link', 'type' => 'link'],
        ],
    ]);
});

add_action('init', function (): void {
    register_block_type(get_template_directory() . '/blocks/call-to-action');
});
