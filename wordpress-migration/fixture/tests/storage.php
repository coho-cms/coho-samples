<?php

/**
 * What each pattern looks like in the database. An article quotes these rows, so each is
 * read straight from its table, and compared with what the pattern catalog says of it.
 *
 * One list per pattern: a sentence, and whether it holds.
 */

namespace Spall;

global $wpdb;

$body = fn (string $key): string => (string) $wpdb->get_var($wpdb->prepare("SELECT post_content FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id = p.ID AND m.meta_key = '_fixture_key' AND m.meta_value = %s", $key));
$post = fn (string $key): object => $wpdb->get_row($wpdb->prepare("SELECT p.* FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id = p.ID AND m.meta_key = '_fixture_key' AND m.meta_value = %s", $key));
// Not get_var or get_col, which give null for an empty value: here the two mean different things.
$meta = fn (string $key, string $name): ?string => $wpdb->get_results($wpdb->prepare("SELECT v.meta_value FROM $wpdb->postmeta v JOIN $wpdb->postmeta m ON m.post_id = v.post_id AND m.meta_key = '_fixture_key' AND m.meta_value = %s WHERE v.meta_key = %s", $key, $name), ARRAY_N)[0][0] ?? null;
$option = fn (string $name): ?string => $wpdb->get_var($wpdb->prepare("SELECT option_value FROM $wpdb->options WHERE option_name = %s", $name));
$count = fn (string $sql): int => (int) $wpdb->get_var($sql);
$term = fn (string $key): object => $wpdb->get_row($wpdb->prepare("SELECT t.*, x.taxonomy, x.parent FROM $wpdb->terms t JOIN $wpdb->term_taxonomy x USING (term_id) JOIN $wpdb->termmeta m ON m.term_id = t.term_id AND m.meta_key = '_fixture_key' AND m.meta_value = %s", $key));
$has = fn (string $text, string ...$parts): bool => array_filter($parts, fn (string $part): bool => !str_contains($text, $part)) === [];

return [
    /* BODIES */
    /* BODIES */
    /* BODIES */

    'BODY-01' => [
        'a classic body has blank lines and no <p>' => $has($body('post-hello'), "\n\n") && !$has($body('post-hello'), '<p>'),
    ],
    'BODY-02' => [
        'a block body is HTML between comments' => str_starts_with($body('post-elm-street'), "<!-- wp:paragraph -->\n<p>"),
    ],
    'BODY-03' => [
        'a mixed body starts classic, with no <p>, and ends in blocks' => str_starts_with($body('post-ten-years'), 'Before we had') && $has($body('post-ten-years'), '<!-- wp:list -->'),
        'WordPress parses the old part as a block with no name' => parse_blocks($body('post-ten-years'))[0]['blockName'] === null,
    ],
    'BODY-04' => [
        'a gallery is a shortcode with file numbers in it' => (bool) preg_match('/\[gallery [^]]*ids="\d+,\d+,\d+"\]/', $body('post-lock-visit')),
        'a caption is a shortcode around an image' => $has($body('post-counting-cars'), '[caption id="attachment_', '[/caption]'),
        'a film is a shortcode, or an address alone on a line' => $has($body('post-signal-video'), '[embed', "\n\nhttps://www.youtube.com/watch"),
    ],
    'BODY-05' => [
        'the theme registers the shortcode, not a plugin' => str_contains((new \ReflectionFunction($GLOBALS['shortcode_tags']['spall_quote']))->getFileName(), '/themes/spall-2014/'),
        'four posts use it, and one closes it wrongly' => $count("SELECT COUNT(*) FROM $wpdb->posts WHERE post_type = 'post' AND post_content LIKE '%[spall\\_quote %'") === 4 && $has($body('post-gully-pot'), '[/spall_qoute]'),
    ],
    'BODY-06' => [
        'a reused block is a post of its own' => $post('block-safety-notice')->post_type === 'wp_block',
        'twelve pages hold only its number' => $count("SELECT COUNT(*) FROM $wpdb->posts WHERE post_type = 'page' AND post_content LIKE '%<!-- wp:block {\"ref\":{$post('block-safety-notice')->ID}} /-->%'") === 12,
    ],
    'BODY-07' => [
        'latest posts are saved as settings, with no HTML' => $has($body('page-home'), '<!-- wp:latest-posts {"postsToShow":3', '} /-->'),
        'a query names its category by number' => (bool) preg_match('/"taxQuery":\{"category":\[\d+\]\}/', $body('page-home')),
    ],
    'BODY-08' => [
        'the table has merged cells and Word\'s own styles' => $has($body('post-pipe-capacity'), 'rowspan="2"', 'colspan="2"', 'mso-', 'MsoNormal'),
    ],
    'BODY-09' => [
        'more and page breaks are comments' => $has($body('post-counting-cars'), '<!--more-->') && $has($body('post-frost-heave'), '<!--nextpage-->'),
        'the post with a more tag has no excerpt' => $post('post-counting-cars')->post_excerpt === '',
    ],
    'BODY-10' => [
        'the layout is JSON in one meta row' => is_array(json_decode((string) $meta('page-campaign-flooding', '_elementor_data'), true)),
        'the body is a flattened copy, with the layout gone' => $has($body('page-campaign-flooding'), 'Is your road flooding?') && !$has($body('page-campaign-flooding'), '<section'),
    ],

    /* TYPES AND FIELDS */
    /* TYPES AND FIELDS */
    /* TYPES AND FIELDS */

    'TYPE-01' => [
        'the rows are ordinary posts with another post_type' => $post('project-elm-street-culvert')->post_type === 'project',
        'projects are not in the REST API' => get_post_type_object('project')->show_in_rest === false,
    ],
    'TYPE-02' => [
        'a page holds its parent\'s number and its own order' => (int) $post('page-culverts')->post_parent === (int) $post('page-drainage')->ID && (int) $post('page-sustainable-drainage')->menu_order === 2,
        'the tree is three levels deep' => (int) $post('page-drainage')->post_parent === (int) $post('page-services')->ID,
    ],
    'TYPE-03' => [
        'a post format is a term' => $count("SELECT COUNT(*) FROM $wpdb->term_taxonomy WHERE taxonomy = 'post_format'") === 3,
        'sticky posts are one option' => unserialize((string) $option('sticky_posts')) === [(int) $post('post-hiring')->ID],
        'a page template is a file name in meta' => $meta('page-downloads', '_wp_page_template') === 'page-wide.php',
    ],
    'ACF-01' => [
        'true is "1", and false is "0"' => $meta('project-elm-street-culvert', 'featured') === '1' && $meta('project-harrow-road-signals', 'featured') === '0',
        'a date is eight digits' => $meta('project-elm-street-culvert', 'started_on') === '20230306',
        'zero and empty are different values' => $meta('project-mill-lane-car-park', 'contract_value') === '0' && $meta('project-canal-footbridge', 'contract_value') === '',
        'a partner row holds the field\'s key' => $meta('project-elm-street-culvert', '_started_on') === 'field_pr_started',
    ],
    'ACF-02' => [
        'a repeater is a count, then a row per value' => $meta('project-elm-street-culvert', 'milestones') === '4' && $meta('project-elm-street-culvert', 'milestones_3_title') === 'Street resurfaced',
    ],
    'ACF-03' => [
        'a relationship is a serialized list of numbers, as strings' => $meta('project-river-road-outfall', 'related_projects') === serialize([(string) $post('project-elm-street-culvert')->ID]),
        'one of them points at a project in the trash' => in_array((string) $post('project-station-square')->ID, unserialize((string) $meta('project-elm-street-culvert', 'related_projects')), true),
        'one project has four, over the samples\' limit of three' => count(unserialize((string) $meta('project-weir-street-roundabout', 'related_projects'))) === 4,
    ],
    'ACF-04' => [
        'an image and a file are one number' => $meta('project-elm-street-culvert', 'hero_image') === $post('img-culvert')->ID && $meta('project-elm-street-culvert', 'drawing') === $post('pdf-site-plan-march')->ID,
        'a gallery is a serialized list of them' => count(unserialize((string) $meta('project-elm-street-culvert', 'photos'))) === 3,
    ],
    'ACF-05' => [
        'flexible content is a serialized list of layout names' => unserialize((string) $meta('project-elm-street-culvert', 'sections')) === ['text', 'photo_strip', 'quote', 'call_to_action'],
        'each layout\'s values are rows under its position' => $meta('project-elm-street-culvert', 'sections_2_who') === 'A resident of number 12',
        'one row starts with an underscore and is not a field key' => is_array(unserialize((string) $meta('project-elm-street-culvert', '_sections_layout_meta'))),
    ],
    'ACF-06' => [
        'a group is an empty row, then a row per value under its name' => $meta('office-head', 'address') === '' && $meta('office-head', 'address_city') === 'Harrow Falls',
        'a clone is the same fields under another prefix, with the first field\'s key' => $meta('office-yard', 'postal_address_city') === 'Harrow Falls' && $meta('office-yard', '_postal_address_city') === 'field_of_city',
    ],
    'ACF-07' => [
        'an options page is rows in the options table' => $option('options_phone') === '555-0142' && $option('_options_phone') === 'field_ss_phone',
        'its repeaters work the same way' => $option('options_social_links') === '2' && $option('options_social_links_1_label') !== null,
    ],
    'ACF-08' => [
        'a block\'s fields are JSON in its comment' => $has($body('page-home'), '<!-- wp:acf/call-to-action {', '"_heading":"field_cta_heading"'),
        'and not in post meta' => $meta('page-home', 'heading') === null,
    ],
    'ACF-09' => [
        'nine projects hold a value no field describes' => $count("SELECT COUNT(*) FROM $wpdb->postmeta WHERE meta_key = 'old_budget'") === 9 && !acf_get_field('field_pr_old_budget'),
    ],
    'ACF-10' => [
        'three levels of repeater are one long name' => $meta('project-elm-street-culvert', 'phases_0_tasks_0_deliverables_1_name') === 'Site plan',
    ],

    /* TERMS, PEOPLE, AND FILES */
    /* TERMS, PEOPLE, AND FILES */
    /* TERMS, PEOPLE, AND FILES */

    'TAX-01' => [
        'two tags differ by a capital and a space' => $term('tag-drainage')->name === 'Drainage' && $term('tag-drainage-again')->name === 'drainage ',
        'one post has six tags, over the samples\' limit of five' => count(wp_get_post_tags((int) $post('post-retaining-walls')->ID)) === 6,
    ],
    'TAX-02' => [
        'a category holds its parent\'s number' => $term('cat-junctions')->parent === $term('cat-traffic')->term_id,
        'sectors go three levels deep' => $term('sector-roundabouts')->parent === $term('sector-junctions')->term_id && $term('sector-junctions')->parent === $term('sector-transport')->term_id,
    ],
    'TAX-03' => [
        'each project has exactly one stage' => $count("SELECT MAX(n) FROM (SELECT COUNT(*) AS n FROM $wpdb->term_relationships r JOIN $wpdb->term_taxonomy x USING (term_taxonomy_id) WHERE x.taxonomy = 'project_stage' GROUP BY r.object_id) c") === 1,
    ],
    'TAX-04' => [
        'a sector\'s color is term meta, with a partner row' => get_term_meta((int) $term('sector-water')->term_id, 'color', true) === '#53707f' && get_term_meta((int) $term('sector-water')->term_id, '_color', true) === 'field_se_color',
    ],
    'USER-01' => [
        'the office manager\'s login wrote more pages than everybody else' => 2 * $count("SELECT COUNT(*) FROM $wpdb->posts WHERE post_type = 'page' AND post_author = 1") > $count("SELECT COUNT(*) FROM $wpdb->posts WHERE post_type = 'page'"),
        'Marguerite wrote posts and is not on the team' => $count("SELECT COUNT(*) FROM $wpdb->posts WHERE post_type = 'team_member' AND post_title LIKE 'Marguerite%'") === 0,
        'Tom is "Tom O." as a login and "Tom Okafor" on the team' => get_user_by('login', 'tokafor')->display_name === 'Tom O.' && $post('team-tom-okafor')->post_title === 'Tom Okafor',
    ],
    'MEDIA-01' => [
        'a body names a size WordPress made, not the file' => $has($body('post-ten-years'), 'junction-sketch-300x200.jpg'),
    ],
    'MEDIA-02' => [
        'two files are called site-plan.pdf' => $meta('pdf-site-plan-march', '_wp_attached_file') === '2017/03/site-plan.pdf' && $meta('pdf-site-plan-september', '_wp_attached_file') === '2017/09/site-plan.pdf',
    ],
    'MEDIA-03' => [
        'the text on the file and the text in the post differ' => $meta('img-junction-sketch', '_wp_attachment_image_alt') === 'DSC_0031' && $has($body('post-ten-years'), 'alt="A plan of a crossroads'),
    ],
    'MEDIA-04' => [
        'there are two Word files and two zips' => $count("SELECT COUNT(*) FROM $wpdb->posts WHERE post_type = 'attachment' AND post_mime_type LIKE '%wordprocessingml%'") === 2 && $count("SELECT COUNT(*) FROM $wpdb->posts WHERE post_type = 'attachment' AND post_mime_type = 'application/zip'") === 2,
    ],
    'MEDIA-05' => [
        'one file belongs to a private page, and anybody can fetch it' => (int) $post('pdf-tender-notes')->post_parent === (int) $post('page-tender-notes')->ID && is_file(get_attached_file((int) $post('pdf-tender-notes')->ID)),
        'one is in the library and not on the disk' => !is_file(get_attached_file((int) $post('img-lost')->ID)),
        'one is on somebody else\'s site' => $has($body('post-photo-elsewhere'), 'https://photos.example.net/'),
    ],

    /* STRUCTURE */
    /* STRUCTURE */
    /* STRUCTURE */

    'NAV-01' => [
        'a menu item is a post, with its target in meta' => $post('nav-main-drainage')->post_type === 'nav_menu_item' && $meta('nav-main-drainage', '_menu_item_object_id') === $post('page-drainage')->ID,
        'its parent is another menu item' => $meta('nav-main-drainage', '_menu_item_menu_item_parent') === $post('nav-main-services')->ID,
        'one points at a project in the trash' => $meta('nav-footer-station-square', '_menu_item_object_id') === $post('project-station-square')->ID,
    ],
    'NAV-02' => [
        'a widget is an entry in a serialized option' => unserialize((string) $option('widget_text'))[2]['title'] === 'Find us' && unserialize((string) $option('sidebars_widgets'))['footer'][0] === 'text-2',
    ],
    'SEO-01' => [
        'a title and a description are two meta rows' => $meta('page-campaign-flooding', '_yoast_wpseo_title') !== null && $meta('page-campaign-flooding', '_yoast_wpseo_metadesc') !== null,
        'some run over 60 and 160 characters' => mb_strlen((string) $meta('post-seven-reasons', '_yoast_wpseo_title')) > 60 && mb_strlen((string) $meta('page-drainage', '_yoast_wpseo_metadesc')) > 160,
    ],
    'SEO-02' => [
        'the sitewide title is a template in an option' => str_starts_with(unserialize((string) $option('wpseo_titles'))['title-post'], '%%title%%'),
        'most items have no title of their own' => $meta('post-clay-pipe', '_yoast_wpseo_title') === null,
    ],
    'SEO-03' => [
        'noindex, canonical, and the social image are meta rows' => $meta('page-campaign-brochure', '_yoast_wpseo_meta-robots-noindex') === '1' && $meta('post-seven-reasons', '_yoast_wpseo_canonical') !== null && $meta('page-campaign-flooding', '_yoast_wpseo_opengraph-image-id') === $post('img-campaign-hero')->ID,
    ],
    'URL-01' => [
        'an address is worked out from a setting, the date, and the name' => $option('permalink_structure') === '/%year%/%monthnum%/%postname%/' && get_permalink((int) $post('post-clay-pipe')->ID) === 'https://spallravel.example/2014/06/a-word-for-clay-pipe/',
        'a page\'s holds its parents\' names' => get_permalink((int) $post('page-culverts')->ID) === 'https://spallravel.example/services/drainage/culverts/',
    ],
    'URL-02' => [
        'one post links by number, and to the staging site' => $has($body('post-retaining-walls'), 'http://spallravel.example/?p=106', 'http://staging.spallravel.example/'),
        'another links with www and no https' => $has($body('post-clay-pipe'), 'http://www.spallravel.example/'),
    ],
    'URL-03' => [
        'the plugin\'s rules are in a table of its own' => $count("SELECT COUNT(*) FROM {$wpdb->prefix}redirection_items") === 25,
        'WordPress keeps an old address in meta' => $meta('post-ten-years', '_wp_old_slug') === 'ten-years-bad-junctions',
    ],

    /* STATES, APPLICATIONS, AND DAMAGE */
    /* STATES, APPLICATIONS, AND DAMAGE */
    /* STATES, APPLICATIONS, AND DAMAGE */

    'STATE-01' => [
        'draft, pending, and future are statuses' => $post('draft-gullies')->post_status === 'draft' && $post('pending-wall')->post_status === 'pending' && $post('future-winter')->post_status === 'future',
        'a draft has no slug yet' => $post('draft-gullies')->post_name === '',
    ],
    'STATE-02' => [
        'private is a status, and a password is a column' => $post('page-tender-notes')->post_status === 'private' && $post('page-client-area')->post_status === 'publish' && $post('page-client-area')->post_password !== '',
    ],
    'STATE-03' => [
        'a revision and an autosave are posts, told apart by name' => $count("SELECT COUNT(*) FROM $wpdb->posts WHERE post_name = '{$post('post-elm-street')->ID}-revision-v1'") === 1 && $count("SELECT COUNT(*) FROM $wpdb->posts WHERE post_name = '{$post('post-elm-street')->ID}-autosave-v1'") === 1,
        'the trash renames what is in it' => $post('project-station-square')->post_name === 'station-square__trashed',
    ],
    'I18N-01' => [
        'a translation is a post of its own, with an address of its own' => $post('page-drainage-de')->ID !== $post('page-drainage')->ID && get_permalink($post('page-drainage-de')) === 'https://spallravel.example/de/leistungen/entwaesserung/',
        'a term with a serialized list in it says which posts are one' => $count("SELECT COUNT(*) FROM $wpdb->term_taxonomy WHERE taxonomy = 'post_translations' AND description = 'a:2:{s:2:\"en\";i:2022;s:2:\"de\";i:5106;}'") === 1,
        'a form and a project have no language' => pll_get_post_language($post('form-contact-de')->ID) === false && pll_get_post_language($post('project-elm-street-culvert')->ID) === false,
        'the tagline is translated in the meta of a term' => pll_translate_string($option('blogdescription'), 'de') === 'Knotenpunkte, Kanäle und kleine Bauwerke',
        'a translation can be a draft while its page is out' => $post('page-structures')->post_status === 'publish' && $post('page-structures-de')->post_status === 'draft',
    ],
    'I18N-02' => [
        'one was out four days before the post it translates' => $post('post-leipzig-opens-de')->post_date < $post('post-leipzig-opens')->post_date,
        'it has another picture too' => $meta('post-leipzig-opens-de', '_thumbnail_id') !== $meta('post-leipzig-opens', '_thumbnail_id'),
        'two people of one name cannot have one slug' => $post('team-anja-vogt-de')->post_name === 'anja-vogt-2',
    ],
    'I18N-03' => [
        'a post in German that translates nothing' => pll_get_post_language($post('post-linde')->ID) === 'de' && pll_get_post($post('post-linde')->ID, 'en') === 0,
    ],
    'STATE-04' => [
        'a draft\'s GMT date is zero' => $post('draft-gullies')->post_date_gmt === '0000-00-00 00:00:00',
        'half past one happened twice, and only the GMT date says which' => $post('post-clocks')->post_date === '2014-11-02 01:30:00' && $post('post-clocks')->post_date_gmt === '2014-11-02 07:30:00',
    ],
    'APP-01' => [
        'there are 60 comments, with replies and spam' => $count("SELECT COUNT(*) FROM $wpdb->comments") === 60 && $count("SELECT COUNT(*) FROM $wpdb->comments WHERE comment_parent > 0") === 4 && $count("SELECT COUNT(*) FROM $wpdb->comments WHERE comment_approved = 'spam'") > 0,
    ],
    'APP-02' => [
        'a form is a post, and a page holds its number in a shortcode' => $post('form-contact')->post_type === 'wpcf7_contact_form' && $has($body('page-contact'), "[contact-form-7 id=\"{$post('form-contact')->ID}\""),
    ],
    'DATA-01' => [
        'the option and the meta value will not open' => @unserialize((string) $option('spall_theme_options')) === false && @unserialize((string) $meta('page-about', 'spall_sidebar_link')) === false,
    ],
    'DATA-02' => [
        'the firm\'s name is stored with an entity' => $option('blogname') === 'Spall &amp; Ravel Associates' && $post('post-hello')->post_title === 'Hello from Spall &amp; Ravel',
        'a slug that is not Latin is percent-encoded' => str_starts_with($post('post-osaka')->post_name, '%e5%a4%a7'),
        'one post was decoded with the wrong alphabet' => $has($body('post-council-said'), 'donâ€™t'),
    ],
];
