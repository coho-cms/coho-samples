<?php

/**
 * 2021. A marketing agency builds three campaign pages in Elementor, turns on Yoast, and
 * installs a redirect plugin. Site.php holds the redirects and Yoast's sitewide settings.
 */

namespace Spall;

$widget = fn (string $type, array $settings): array => ['elType' => 'widget', 'widgetType' => $type, 'settings' => $settings, 'elements' => []];
$column = fn (int $size, array ...$widgets): array => ['elType' => 'column', 'settings' => ['_column_size' => $size, '_inline_size' => null], 'elements' => $widgets];
$section = fn (array $settings, array ...$columns): array => ['elType' => 'section', 'settings' => $settings, 'elements' => $columns];
$picture = fn (string $key): array => ['id' => "@$key", 'url' => "https://spallravel.example{{path:$key}}"];

return [
    'media' => [
        ['key' => 'img-campaign-hero', 'id' => 3020, 'source' => '/sample-assets/ditch.png', 'date' => '2021-04-12 10:00:00', 'title' => 'hero-final-v3-USE-THIS-ONE', 'author' => 'user-dev', 'alt' => 'A drainage ditch beside a road'],
    ],

    'posts' => [
        [
            'key' => 'page-campaign-flooding', 'id' => 3001, 'type' => 'page', 'date' => '2021-04-12 11:00:00', 'author' => 'user-dev', 'order' => 80, 'template' => 'elementor_header_footer',
            'title' => 'Is your road flooding?', 'slug' => 'is-your-road-flooding',
            'elementor' => [
                $section(
                    ['background_background' => 'classic', 'background_image' => $picture('img-campaign-hero'), 'background_overlay_background' => 'classic', 'background_overlay_color' => '#22303C', 'background_overlay_opacity' => ['unit' => 'px', 'size' => 0.9, 'sizes' => []], 'padding' => ['unit' => 'px', 'top' => '120', 'right' => '0', 'bottom' => '120', 'left' => '0', 'isLinked' => false]],
                    $column(
                        100,
                        $widget('heading', ['title' => 'Is your road flooding?', 'header_size' => 'h1', 'align' => 'center', 'title_color' => '#FFFFFF']),
                        $widget('text-editor', ['editor' => '<p style="text-align: center;"><span style="color: #ffffff;">It is not the rain. It is where the rain goes next.</span></p>']),
                        $widget('button', ['text' => 'Book a survey', 'link' => ['url' => 'https://spallravel.example/contact/', 'is_external' => '', 'nofollow' => ''], 'align' => 'center'])
                    )
                ),
                $section(
                    ['structure' => '30'],
                    $column(33, $widget('icon-box', ['title_text' => 'We look', 'description_text' => 'A camera down every run, before anybody draws a line.'])),
                    $column(33, $widget('icon-box', ['title_text' => 'We measure', 'description_text' => 'What the pipe carries, and what the road sends it.'])),
                    $column(33, $widget('icon-box', ['title_text' => 'We fix', 'description_text' => 'The part that is wrong, and not the parts that are not.']))
                ),
                $section(
                    [],
                    $column(
                        100,
                        $widget('heading', ['title' => 'Questions we get', 'header_size' => 'h2']),
                        $widget('accordion', ['tabs' => [
                            ['_id' => 'a1b2c3d', 'tab_title' => 'How long does a survey take?', 'tab_content' => '<p>A day for most streets. Two if we find something.</p>'],
                            ['_id' => 'b2c3d4e', 'tab_title' => 'Will you close the road?', 'tab_content' => '<p>One lane, and not at half past eight.</p>'],
                        ]])
                    )
                ),
            ],
        ],
        [
            'key' => 'page-campaign-junctions', 'id' => 3002, 'type' => 'page', 'date' => '2021-06-07 11:00:00', 'author' => 'user-dev', 'order' => 81, 'template' => 'elementor_canvas',
            'title' => 'Fix the junction, not the drivers', 'slug' => 'fix-the-junction',
            'elementor' => [
                $section(
                    ['gap' => 'wide'],
                    $column(
                        50,
                        $widget('heading', ['title' => 'Fix the junction, not the drivers', 'header_size' => 'h1']),
                        $widget('text-editor', ['editor' => '<p>If everybody makes the same mistake in the same place, it is not a mistake. It is a design.</p><p>Read <a href="https://spallravel.example/2014/03/ten-years-of-bad-junctions/">ten years of bad junctions</a>.</p>'])
                    ),
                    $column(50, $widget('image', ['image' => $picture('img-junction-sketch'), 'image_size' => 'large', 'caption_source' => 'custom', 'caption' => 'One of the ten.']))
                ),
                $section([], $column(100, $widget('testimonial', ['testimonial_content' => 'They told us we did not need a roundabout. We had already bought the sign.', 'testimonial_name' => 'A county engineer', 'testimonial_job' => 'Who asked not to be named']))),
            ],
        ],
        [
            'key' => 'page-campaign-brochure', 'id' => 3003, 'type' => 'page', 'date' => '2021-09-13 11:00:00', 'author' => 'user-dev', 'order' => 82, 'template' => 'elementor_canvas',
            'title' => 'Get the brochure', 'slug' => 'get-the-brochure',
            'elementor' => [
                $section([], $column(
                    100,
                    $widget('heading', ['title' => 'Get the brochure', 'header_size' => 'h1', 'align' => 'center']),
                    // A shortcode inside a widget, inside a column, inside a section.
                    $widget('shortcode', ['shortcode' => '[contact-form-7 id="{{id:form-contact}}" title="Enquiry"]']),
                    $widget('html', ['html' => '<div class="promo" style="background:#b4532a;color:#fff;padding:12px">Offer ends when we run out of brochures.</div>']),
                    $widget('button', ['text' => 'Or just download it', 'link' => ['url' => 'https://spallravel.example{{path:pdf-capability}}', 'is_external' => 'on', 'nofollow' => '']])
                )),
            ],
        ],
        [
            'key' => 'post-seven-reasons', 'id' => 3010, 'type' => 'post', 'date' => '2021-05-03 10:00:00', 'author' => 'user-dev', 'image' => 'img-campaign-hero',
            'title' => '7 reasons your business needs a drainage partner', 'slug' => '7-reasons-drainage-partner',
            'terms' => ['category' => ['cat-uncategorized'], 'post_tag' => ['tag-drainage']],
            'body' => body(
                p('The agency wrote this one. We asked for fewer reasons.', 'There is one reason. Your road is under water. <a href="https://spallravel.example/is-your-road-flooding/">Start here</a>.')
            ),
        ],
    ],

    /**
     * Yoast's title and description for each item. An empty title means Yoast's own template
     * is used. A search result shows about 60 characters of a title and 160 of a description;
     * several of these run over, and that is what the agency typed.
     */
    'seo' => [
        'page-home' => ['Spall &amp; Ravel | Civil Engineers for Junctions, Drainage, Retaining Walls &amp; More', 'Civil engineering for people who own roads. Junctions, drains, and small structures, from a practice of twelve that goes and looks before it draws anything, and then goes and looks again.'],
        'page-about' => ['', 'A small civil engineering practice. Twelve people, and everybody goes to site.'],
        'page-history' => ['', 'From a room over a bakery in 2014 to most of a second floor.'],
        'page-services' => ['Civil Engineering Services %%sep%% %%sitename%%', 'Traffic, drainage, and structures. Three things, for people who own roads.'],
        'page-traffic' => ['', 'Most traffic problems are junction problems. We count, we model, and we go and stand there.'],
        'page-drainage' => ['Highway Drainage Design, Drainage Surveys and Drainage Consultants %%sep%% %%sitename%%', 'A road is a roof with cars on it. We survey what is there, work out what it can carry, design the least that will do, and come back in the rain to see whether we were right about any of it.'],
        'page-structures' => ['', 'Retaining walls, headwalls, and the odd footbridge.'],
        'page-junction-design' => ['', 'Every arm modelled at its peak, and walked at the hour it is worst.'],
        'page-signal-timing' => ['', 'Before you rebuild a junction, let us look at its timings.'],
        'page-culverts' => ['', 'We find culverts, survey them, and work out what they can carry.'],
        'page-sustainable-drainage' => ['', 'Swales, basins, and paving that lets the rain through.'],
        'page-retaining-walls' => ['', 'Gravity walls, cantilever walls, and an honest opinion of the one you have.'],
        'page-site-visits' => ['', 'How to visit one of our sites, and what to wear.'],
        'page-working-with-us' => ['', 'One name and one phone number, for the whole job.'],
        'page-contact' => ['Contact a Civil Engineer %%sep%% %%sitename%%', 'Ring us, or fill in the form. A person reads it.'],
        'page-careers' => ['', 'We hire about one person a year, and we take our time over it.'],
        'page-downloads' => ['', 'Our capability statement, and the forms the office uses.'],
        'page-notes' => ['', 'What we saw, and what we made of it.'],
        'page-campaign-flooding' => ['Road Flooding? Get a Drainage Survey Today', 'It is not the rain. It is where the rain goes next. Book a drainage survey.'],
        'page-campaign-junctions' => ['Fix the Junction, Not the Drivers', 'If everybody makes the same mistake in the same place, it is a design.'],
        'page-campaign-brochure' => ['Free Civil Engineering Brochure', 'Everything we do, on paper.'],
        'post-hello' => ['', 'We have started a company, and now a website.'],
        'post-ten-years' => ['', 'A list of ten junctions that did not work, and what drivers did instead.'],
        'post-counting-cars' => ['', 'Why we still count one peak by hand on every job.'],
        'post-lock-visit' => ['', 'A lock is two gates and some patience.'],
        'post-signal-video' => ['', 'Two films we watch at lunch. Neither is about traffic signals.'],
        'post-clay-pipe' => ['', 'Clay is old, heavy, and brittle, and it outlasts what replaced it. Look at the joints first.'],
        'post-frost-heave' => ['Frost Heave: Causes, Ice Lenses and How to Prevent It %%page%% %%sep%% %%sitename%%', 'Why a road lifts in winter. It is not the water swelling, whatever you were told at school; it is the ice lenses, how they grow, and the water in the ground that feeds them.'],
        'post-gully-pot' => ['', 'A gully pot catches the grit before the pipe does, if somebody empties it.'],
        'post-clocks' => ['', 'Signals keep a timetable, and an old controller has to be told about the clocks.'],
        'post-osaka' => ['', 'Climb once, and choose your street from above.'],
        'post-retaining-walls' => ['', 'A wall is blamed for a great many things that are the fault of water.'],
        'post-pipe-capacity' => ['Pipe Capacity Chart: 225 mm, 300 mm, 450 mm, 600 mm', 'Four pipe sizes at two slopes, running full, in litres a second.'],
        'post-mill-lane' => ['', 'The drawings for the Mill Lane car park.'],
        'post-new-editor' => ['', 'Everything is a block now, including this sentence.'],
        'post-from-above' => ['', 'An interchange, a river town, and a treatment plant, from above.'],
        'post-hiring' => ['', 'Somebody who will lift a cover and look, and then write down what was there.'],
        'post-cabinet' => ['', 'Every signal junction has a gray cabinet. This is what is inside.'],
        'post-van' => ['', 'A camera on a hundred meters of cable, two pumps, and a smell.'],
        'post-seven-reasons' => ['7 Reasons Your Business Needs a Drainage Partner in 2021 (Number 4 Will Surprise You)', 'Looking for a drainage partner? We have 7 reasons.'],
    ],

    /** The other Yoast settings the agency touched, on a few items. */
    'seo_more' => [
        'page-campaign-brochure' => ['_yoast_wpseo_meta-robots-noindex' => '1'],
        'page-client-area' => ['_yoast_wpseo_meta-robots-noindex' => '1'],
        'post-seven-reasons' => ['_yoast_wpseo_canonical' => 'https://spallravel.example/is-your-road-flooding/'],
        'page-campaign-flooding' => [
            '_yoast_wpseo_opengraph-title' => 'Your road is a river',
            '_yoast_wpseo_opengraph-image' => 'https://spallravel.example{{path:img-campaign-hero}}',
            '_yoast_wpseo_opengraph-image-id' => '@img-campaign-hero',
        ],
        'post-clay-pipe' => ['_yoast_wpseo_primary_category' => '@cat-drainage', '_yoast_wpseo_focuskw' => 'clay pipe'],
    ],
];
