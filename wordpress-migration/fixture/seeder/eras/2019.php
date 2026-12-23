<?php

/**
 * 2019. WordPress moves to the block editor. The services pages are rewritten in blocks, a
 * safety notice is made once and reused, and the home page starts building itself.
 */

namespace Spall;

$notice = reusable('block-safety-notice');

/** One of the services pages, which all end with the safety notice. */
$service = fn (int $id, string $key, string $title, string $slug, ?string $parent, int $order, string $date, string ...$blocks): array => [
    'key' => $key, 'id' => $id, 'type' => 'page', 'date' => $date, 'author' => 'user-dev', 'order' => $order,
    'title' => $title, 'slug' => $slug, 'body' => body(...[...$blocks, $notice]),
] + ($parent === null ? [] : ['parent' => $parent]);

return [
    'terms' => [
        ['key' => 'tag-hiring', 'taxonomy' => 'post_tag', 'slug' => 'hiring', 'name' => 'Hiring'],
        ['key' => 'tag-safety', 'taxonomy' => 'post_tag', 'slug' => 'safety', 'name' => 'Safety'],
    ],

    'media' => [
        ['key' => 'img-interchange', 'id' => 2201, 'source' => '/sample-assets/gallery/03_interchange.png', 'date' => '2019-05-13 10:00:00', 'title' => 'Interchange', 'author' => 'user-priya', 'alt' => 'A motorway interchange from above'],
        ['key' => 'img-river-town', 'id' => 2202, 'source' => '/sample-assets/gallery/04_river_town.png', 'date' => '2019-05-13 10:01:00', 'title' => 'River town', 'author' => 'user-priya', 'alt' => 'A town on a river, with its walls and bridges'],
        ['key' => 'img-treatment-plant', 'id' => 2203, 'source' => '/sample-assets/gallery/05_treatment_plant.png', 'date' => '2019-05-13 10:02:00', 'title' => 'Treatment plant', 'author' => 'user-priya', 'alt' => 'A wastewater treatment plant, cut open'],
        ['key' => 'img-signal-cabinet', 'id' => 2204, 'source' => '/fixture/media/signal-cabinet.jpg', 'date' => '2019-09-02 09:00:00', 'title' => 'Signal cabinet', 'author' => 'user-priya', 'alt' => 'A signal controller in its cabinet'],
        ['key' => 'img-survey-van', 'id' => 2205, 'source' => '/fixture/media/survey-van.jpg', 'date' => '2019-10-14 09:00:00', 'title' => 'Survey van', 'author' => 'user-tom', 'alt' => 'The survey van'],
        ['key' => 'img-outfall', 'id' => 2206, 'source' => '/fixture/media/outfall.jpg', 'date' => '2019-03-04 09:00:00', 'title' => 'Outfall', 'author' => 'user-tom', 'alt' => 'A pipe discharging into a stream'],
    ],

    'posts' => [
        [
            'key' => 'block-safety-notice', 'id' => 2001, 'type' => 'wp_block', 'date' => '2019-02-11 10:00:00', 'modified' => '2022-04-04 10:00:00', 'author' => 'user-dev',
            'title' => 'Safety notice', 'slug' => 'safety-notice',
            'body' => body(
                "<!-- wp:group {\"className\":\"cta\",\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group cta\">" .
                p('<strong>Coming to one of our sites?</strong> Sign in first. Boots, hat, and vest go on before the gate, not after it. If you cannot find anybody, ring [spall_phone] and wait where you are.') .
                "</div>\n<!-- /wp:group -->"
            ),
        ],

        [
            // Contact Form 7 keeps a form as a post. Site::form() gives it its fields.
            'key' => 'form-contact', 'id' => 2002, 'type' => 'wpcf7_contact_form', 'date' => '2019-03-04 09:50:00', 'author' => 'user-dev',
            'title' => 'Enquiry', 'slug' => 'enquiry',
        ],

        /* PAGES */
        /* PAGES */
        /* PAGES */

        [
            'key' => 'page-home', 'id' => 2010, 'type' => 'page', 'date' => '2019-02-11 11:00:00', 'modified' => '2023-06-12 10:00:00', 'author' => 'user-dev', 'order' => 0,
            'title' => 'Home', 'slug' => 'home',
            'body' => body(
                "<!-- wp:cover {\"url\":\"https://spallravel.example{{path:img-interchange}}\",\"id\":{{id:img-interchange}},\"dimRatio\":50} -->\n" .
                "<div class=\"wp-block-cover\"><img class=\"wp-block-cover__image-background wp-image-{{id:img-interchange}}\" alt=\"\" src=\"https://spallravel.example{{path:img-interchange}}\" data-object-fit=\"cover\"/><span aria-hidden=\"true\" class=\"wp-block-cover__background has-background-dim\"></span><div class=\"wp-block-cover__inner-container\">" .
                "<!-- wp:heading {\"level\":1} -->\n<h1 class=\"wp-block-heading\">Junctions, drains, and small structures</h1>\n<!-- /wp:heading -->" .
                "</div></div>\n<!-- /wp:cover -->",
                p('We are a civil engineering practice of twelve people. We look before we draw.'),
                h2('Lately'),
                '<!-- wp:latest-posts {"postsToShow":3,"displayPostDate":true,"displayFeaturedImage":true} /-->',
                h2('From the drainage desk'),
                // Asks for one category by its number, which means nothing anywhere else.
                "<!-- wp:query {\"queryId\":7,\"query\":{\"perPage\":2,\"postType\":\"post\",\"order\":\"desc\",\"orderBy\":\"date\",\"taxQuery\":{\"category\":[{{id:cat-drainage}}]},\"inherit\":false}} -->\n" .
                "<div class=\"wp-block-query\"><!-- wp:post-template -->\n<!-- wp:post-title {\"isLink\":true} /-->\n\n<!-- wp:post-excerpt /-->\n<!-- /wp:post-template --></div>\n<!-- /wp:query -->",
                '<!-- wp:acf/call-to-action {"name":"acf/call-to-action","data":{"heading":"Have a wet road?","_heading":"field_cta_heading","text":"Send us a photograph of it, on the day it was wet.","_text":"field_cta_text","link":{"title":"Write to us","url":"https://spallravel.example/contact/","target":""},"_link":"field_cta_link"},"mode":"preview"} /-->'
            ),
        ],
        [
            'key' => 'page-notes', 'id' => 2011, 'type' => 'page', 'date' => '2019-02-11 11:10:00', 'author' => 'user-dev', 'order' => 30,
            // The posts page. WordPress never shows its body, so what is here has not been read since.
            'title' => 'Field notes', 'slug' => 'notes',
            'body' => p('Our blog lives here.'),
        ],
        $service(
            2020, 'page-services', 'Services', 'services', null, 20, '2019-02-18 10:00:00',
            p('We do three things, and we do them for people who own roads.'),
            bullets(
                '<a href="https://spallravel.example/services/traffic/">Traffic</a>: junctions, and the signals on them',
                '<a href="https://spallravel.example/services/drainage/">Drainage</a>: where the water goes, and where it should',
                '<a href="https://spallravel.example/services/structures/">Structures</a>: walls, and what is behind them'
            )
        ),
        $service(
            2021, 'page-traffic', 'Traffic', 'traffic', 'page-services', 1, '2019-02-18 10:10:00',
            p('Most traffic problems are junction problems. The road between two junctions is rarely what is slow.', 'We count, we model, and then we go and stand there.')
        ),
        $service(
            2022, 'page-drainage', 'Drainage', 'drainage', 'page-services', 2, '2019-02-18 10:20:00',
            p('A road is a roof with cars on it. The water has to go somewhere, and it is better if you choose.'),
            image('img-outfall', '1024x683', 'Water leaving a pipe for a stream', 'The end of the job, seen from the stream.'),
            p('We survey what is there, work out what it can carry, and design the least that will do.')
        ),
        $service(
            2023, 'page-structures', 'Structures', 'structures', 'page-services', 3, '2019-02-18 10:30:00',
            p('Small ones. Retaining walls, headwalls, and the odd footbridge. If it needs a crane with a name, ring somebody else.')
        ),
        $service(
            2024, 'page-junction-design', 'Junction design', 'junction-design', 'page-traffic', 1, '2019-02-25 10:00:00',
            p('Roundabouts, crossroads, and the ones that are neither. We model every arm at its peak, and we walk it at the hour it is worst.')
        ),
        $service(
            2025, 'page-signal-timing', 'Signal timing', 'signal-timing', 'page-traffic', 2, '2019-02-25 10:10:00',
            p('Before you rebuild a junction, let us look at its timings. It is the cheapest thing we do, and sometimes the only thing you need.')
        ),
        $service(
            2026, 'page-culverts', 'Culverts', 'culverts', 'page-drainage', 1, '2019-02-25 10:20:00',
            p('We find them, survey them, and work out what they can carry. The ones on record are the easy ones.')
        ),
        $service(
            2027, 'page-sustainable-drainage', 'Sustainable drainage', 'sustainable-drainage', 'page-drainage', 2, '2019-02-25 10:30:00',
            p('Swales, basins, and paving that lets the rain through. They slow the water down, which is most of what a pipe cannot do.')
        ),
        $service(
            // Shares its address with a post, a tag, and a picture.
            2028, 'page-retaining-walls', 'Retaining walls', 'retaining-walls', 'page-structures', 1, '2019-02-25 10:40:00',
            p('Gravity walls, cantilever walls, and an honest opinion of the one you have.')
        ),
        $service(
            2029, 'page-site-visits', 'Site visits', 'site-visits', null, 60, '2019-03-04 10:00:00',
            p('We like visitors. We like them more when we know they are coming.')
        ),
        $service(
            2030, 'page-working-with-us', 'Working with us', 'working-with-us', null, 61, '2019-03-04 10:10:00',
            p('You will get one name and one phone number, and they will belong to the same person for the whole job.')
        ),
        $service(
            2031, 'page-contact', 'Contact', 'contact', null, 70, '2019-03-04 10:20:00',
            p('Ring us, or fill this in. A person reads it.'),
            "<!-- wp:shortcode -->\n[contact-form-7 id=\"{{id:form-contact}}\" title=\"Enquiry\"]\n<!-- /wp:shortcode -->"
        ),

        /* POSTS */
        /* POSTS */
        /* POSTS */

        [
            'key' => 'post-new-editor', 'id' => 2101, 'type' => 'post', 'date' => '2019-02-11 12:00:00', 'author' => 'user-dev',
            'title' => 'The website has moved the furniture', 'slug' => 'the-website-has-moved-the-furniture',
            'terms' => ['category' => ['cat-news'], 'post_tag' => ['tag-office']],
            'body' => body(
                p('The editor is new. Everything is now a block, including this sentence.', 'Old posts still work. Please do not press the button that says <em>Convert</em>.')
            ),
        ],
        [
            'key' => 'post-from-above', 'id' => 2102, 'type' => 'post', 'date' => '2019-05-13 11:00:00', 'author' => 'user-priya', 'image' => 'img-interchange',
            'title' => 'Three places from above', 'slug' => 'three-places-from-above',
            'terms' => ['category' => ['cat-field-notes'], 'post_tag' => ['tag-traffic', 'tag-drainage']],
            'body' => body(
                p('A plan is a view nobody ever has. These three are the next best thing.'),
                "<!-- wp:gallery {\"columns\":3,\"linkTo\":\"none\"} -->\n<figure class=\"wp-block-gallery has-nested-images columns-3 is-cropped\">" .
                image('img-interchange', '1024x683', 'Slip roads crossing at four levels') . "\n\n" .
                image('img-river-town', '1024x683', 'A town on a river, with its walls and bridges') . "\n\n" .
                image('img-treatment-plant', '1024x683', 'A wastewater treatment plant, cut open') .
                "</figure>\n<!-- /wp:gallery -->"
            ),
        ],
        [
            'key' => 'post-film-again', 'id' => 2103, 'type' => 'post', 'date' => '2019-07-08 09:00:00', 'author' => 'user-priya',
            'title' => 'That film again', 'slug' => 'that-film-again',
            'terms' => ['category' => ['cat-signals']],
            'body' => body(
                p('Two of you asked for the link from <a href="https://spallravel.example/2014/06/two-films-worth-ten-minutes/">five years ago</a>. Here it is.'),
                "<!-- wp:embed {\"url\":\"https://vimeo.com/76979871\",\"type\":\"video\",\"providerNameSlug\":\"vimeo\",\"responsive\":true} -->\n<figure class=\"wp-block-embed is-type-video is-provider-vimeo wp-block-embed-vimeo\"><div class=\"wp-block-embed__wrapper\">\nhttps://vimeo.com/76979871\n</div></figure>\n<!-- /wp:embed -->"
            ),
        ],
        [
            'key' => 'post-hiring', 'id' => 2104, 'type' => 'post', 'date' => '2019-08-05 09:00:00', 'author' => 'user-dev', 'sticky' => true,
            'title' => 'We are looking for a drainage engineer', 'slug' => 'we-are-looking-for-a-drainage-engineer',
            'terms' => ['category' => ['cat-news'], 'post_tag' => ['tag-hiring', 'tag-drainage']],
            'body' => body(
                p('Somebody who will lift a cover and look, and then write down what was there.'),
                "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"https://spallravel.example/careers/\">How to apply</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->"
            ),
        ],
        [
            'key' => 'post-cabinet', 'id' => 2105, 'type' => 'post', 'date' => '2019-09-02 09:30:00', 'author' => 'user-priya', 'image' => 'img-signal-cabinet',
            'title' => 'What is in the gray cabinet', 'slug' => 'what-is-in-the-gray-cabinet',
            'excerpt' => 'Every signal junction has one. Hardly anybody has seen inside.',
            'terms' => ['category' => ['cat-signals'], 'post_tag' => ['tag-traffic']],
            'body' => body(
                p('Every signal junction has a gray cabinet on the corner. It holds the controller, which decides who goes.'),
                "<!-- wp:pullquote -->\n<figure class=\"wp-block-pullquote\"><blockquote><p>It is a clock that has met some traffic.</p><cite>Priya Shah</cite></blockquote></figure>\n<!-- /wp:pullquote -->",
                h2('What it knows'),
                "<!-- wp:table -->\n<figure class=\"wp-block-table\"><table class=\"has-fixed-layout\"><thead><tr><th>It is told</th><th>It decides</th></tr></thead><tbody><tr><td>A car is waiting</td><td>Whether to give it a turn</td></tr><tr><td>Nobody is waiting</td><td>Whether to skip that arm</td></tr><tr><td>Somebody pressed the button</td><td>When to let them cross</td></tr></tbody></table></figure>\n<!-- /wp:table -->",
                p('It does not know about the football. You have to tell it about the football.')
            ),
        ],
        [
            'key' => 'post-van', 'id' => 2106, 'type' => 'post', 'date' => '2019-10-14 09:30:00', 'author' => 'user-tom', 'image' => 'img-survey-van',
            'title' => 'In praise of the van', 'slug' => 'in-praise-of-the-van',
            'terms' => ['category' => ['cat-field-notes'], 'post_tag' => ['tag-surveys', 'tag-culvert']],
            'body' => body(
                "<!-- wp:media-text {\"mediaId\":{{id:img-survey-van}},\"mediaType\":\"image\"} -->\n<div class=\"wp-block-media-text is-stacked-on-mobile\"><figure class=\"wp-block-media-text__media\"><img src=\"https://spallravel.example{{path:img-survey-van:1024x683}}\" alt=\"The van, parked level for once\" class=\"wp-image-{{id:img-survey-van}} size-full\"/></figure><div class=\"wp-block-media-text__content\">" .
                p('It has a camera on a hundred meters of cable, two pumps, and a smell.') .
                "</div></div>\n<!-- /wp:media-text -->",
                p('We have found more under roads with that camera than with any set of drawings.'),
                "<!-- wp:html -->\n<p class=\"meta\">Mileage: <b>do not ask</b></p>\n<!-- /wp:html -->"
            ),
            'revisions' => ['2019-10-14 09:00:00' => p('It has a camera and a smell.')],
        ],
    ],
];
