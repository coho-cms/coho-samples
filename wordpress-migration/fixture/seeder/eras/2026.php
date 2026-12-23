<?php

/**
 * 2026. The last posts before the move. The first three are the ones the blog samples in
 * this repository load into Coho by hand: migrating them must give the same title, summary,
 * body, and date.
 */

namespace Spall;

return [
    'terms' => [
        ['key' => 'tag-project-notes', 'taxonomy' => 'post_tag', 'slug' => 'project-notes', 'name' => 'Project notes', 'description' => 'Field notes from live jobs.'],
        ['key' => 'tag-roundabouts', 'taxonomy' => 'post_tag', 'slug' => 'roundabouts', 'name' => 'Roundabouts'],
    ],

    'posts' => [
        [
            'key' => 'post-roundabout', 'id' => 6001, 'type' => 'post', 'date' => '2026-09-15 04:00:00', 'author' => 'user-priya', 'image' => 'img-roundabout',
            'title' => 'Why every roundabout needs a second opinion', 'slug' => 'roundabout-second-opinion',
            'excerpt' => 'A roundabout that looks right on paper can still jam at rush hour. Here is how we check.',
            'terms' => ['category' => ['cat-junctions'], 'post_tag' => ['tag-traffic', 'tag-roundabouts']],
            'body' => body(
                p('A roundabout is a simple idea with a surprising number of ways to go wrong.'),
                h2('Check the approaches'),
                p('Every arm has to be modelled at peak flow, not average flow. Queues form where drivers hesitate, and that is rarely where the drawings say they will.'),
                h2('Walk it'),
                p('We walk the junction at the time it will be busiest. A model cannot tell you how a bus driver judges a gap.')
            ),
        ],
        [
            'key' => 'post-elm-street', 'id' => 6002, 'type' => 'post', 'date' => '2026-10-01 04:00:00', 'author' => 'user-tom', 'image' => 'img-culvert',
            'title' => 'What the drainage survey found under Elm Street', 'slug' => 'elm-street-drainage',
            'excerpt' => 'The survey was meant to be routine. It was not.',
            'terms' => ['category' => ['cat-drainage'], 'post_tag' => ['tag-drainage', 'tag-project-notes']],
            'body' => body(
                p('We expected a clay pipe and a bit of silt. We found a culvert nobody had on record.'),
                h2('What we did'),
                p('We camera-surveyed the full run, mapped the connections and re-routed the outfall before the resurfacing crew arrived.'),
                h2('What we would do differently'),
                p('Records are a starting point. Walk the line with a camera before you commit to a design.')
            ),
            'revisions' => ['2026-09-30 10:00:00' => p('We expected a clay pipe and a bit of silt.')],
            'autosave' => ['2026-10-02 08:00:00', p('We expected a clay pipe and a bit of silt. We found a culvert nobody had on record. TODO: ask Tom if we can say whose it was.')],
        ],
        [
            'key' => 'post-civil-works', 'id' => 6003, 'type' => 'post', 'date' => '2026-10-20 04:00:00', 'author' => 'user-priya', 'image' => 'img-dam',
            'title' => 'Civil works, from above', 'slug' => 'civil-works-from-above',
            'excerpt' => 'A dam, a canal lock, an interchange, a river town and a treatment plant, cut open to show how they work.',
            'terms' => ['category' => ['cat-field-notes'], 'post_tag' => ['tag-project-notes']],
            'body' => body(
                p(
                    'Most of what a civil engineer builds is easiest to understand from above, with the ground cut away. These five cutaways are the kinds of places we work.',
                    'An <strong>arch dam</strong> holds back a reservoir and turns its fall into power. A <strong>canal lock</strong> lifts barges between two water levels. A <strong>motorway interchange</strong> lets traffic change roads without crossing it. A <strong>river town</strong> lives with its walls and bridges. And a <strong>treatment plant</strong> cleans the town\'s water before it goes back to the river.'
                )
            ),
        ],

        /* NOT PUBLISHED */
        /* NOT PUBLISHED */
        /* NOT PUBLISHED */

        [
            // WordPress gives a draft no GMT date until it is published.
            'key' => 'draft-gullies', 'id' => 6010, 'type' => 'post', 'status' => 'draft', 'date' => '2026-11-02 10:00:00', 'date_gmt' => '0000-00-00 00:00:00', 'author' => 'user-tom',
            'title' => 'How many gullies is too many', 'body' => p('Ask the county. TODO: numbers from Tom.'),
        ],
        [
            'key' => 'draft-untitled', 'id' => 6011, 'type' => 'post', 'status' => 'draft', 'date' => '2026-11-09 10:00:00', 'date_gmt' => '0000-00-00 00:00:00', 'author' => 'user-dev',
            'title' => 'Office news', 'body' => p('The kettle.'),
        ],
        [
            'key' => 'pending-wall', 'id' => 6012, 'type' => 'post', 'status' => 'pending', 'date' => '2026-11-16 10:00:00', 'date_gmt' => '0000-00-00 00:00:00', 'author' => 'user-tom',
            'title' => 'It was the hill', 'body' => p('Chapel Hill, one year on. The pins have settled down and so have we.'),
        ],
        [
            'key' => 'pending-page-team', 'id' => 6013, 'type' => 'page', 'status' => 'pending', 'date' => '2026-11-16 11:00:00', 'date_gmt' => '0000-00-00 00:00:00', 'author' => 'user-dev', 'order' => 11,
            'title' => 'Our team', 'body' => p('Everybody, in one place. Waiting for Tom to like his photograph.'),
        ],
        [
            'key' => 'future-winter', 'id' => 6014, 'type' => 'post', 'status' => 'future', 'date' => '2030-12-02 09:00:00', 'author' => 'user-priya',
            'title' => 'Before the frost', 'slug' => 'before-the-frost',
            'terms' => ['category' => ['cat-field-notes'], 'post_tag' => ['tag-winter']],
            'body' => p('Three things to look at while you can still feel your hands.'),
        ],
        [
            'key' => 'future-notice', 'id' => 6015, 'type' => 'post', 'status' => 'future', 'date' => '2030-12-20 09:00:00', 'author' => 'user-dev',
            'title' => 'Closed until January', 'slug' => 'closed-until-january',
            'terms' => ['category' => ['cat-news'], 'post_tag' => ['tag-office']],
            'body' => p('If a road is under water, ring the county. If it is one of ours, ring Tom.'),
        ],
    ],

    'seo' => [
        'post-roundabout' => ['', 'Why roundabouts need a second check at peak flow, and why walking the junction still matters.'],
        'post-elm-street' => ['', 'A routine drainage survey turned up an unrecorded culvert under Elm Street.'],
        'post-civil-works' => ['Five civil works, cut open', 'Cutaways of a dam, a canal lock, a motorway interchange, a river town and a wastewater treatment plant.'],
    ],
];
