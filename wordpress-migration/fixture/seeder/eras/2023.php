<?php

/**
 * 2023. A developer adds a project portfolio: three post types, two taxonomies, custom
 * fields of every kind, and an options page.
 */

namespace Spall;

$milestones = fn (array ...$rows): array => array_map(
    fn (array $row): array => ['date' => $row[0], 'title' => $row[1], 'done' => $row[2]],
    $rows
);
$text = fn (string $body): array => ['acf_fc_layout' => 'text', 'body' => $body];
$quote = fn (string $words, string $who): array => ['acf_fc_layout' => 'quote', 'words' => $words, 'who' => $who];
$photos = fn (string ...$keys): array => ['acf_fc_layout' => 'photo_strip', 'photos' => array_map(fn (string $key): string => "@$key", $keys)];
$cta = fn (string $heading, string $words): array => ['acf_fc_layout' => 'call_to_action', 'heading' => $heading, 'text' => $words, 'link' => ['title' => 'Write to us', 'url' => 'https://spallravel.example/contact/', 'target' => '']];

$field = fn (string $key, string $name, string $label, string $type, array $more = []): array => ['key' => "field_pr_$key", 'name' => $name, 'label' => $label, 'type' => $type] + $more;

return [
    'field_groups' => [[
        'date' => '2023-02-06 10:00:00',
        'group' => [
            'key' => 'group_project_details',
            'title' => 'Project details',
            'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'project']]],
            'fields' => [
                $field('reference', 'reference', 'Our reference', 'text'),
                $field('value', 'contract_value', 'Contract value', 'number'),
                $field('featured', 'featured', 'Show on the home page', 'true_false'),
                $field('started', 'started_on', 'Started', 'date_picker', ['display_format' => 'F j, Y', 'return_format' => 'F j, Y']),
                $field('finished', 'finished_on', 'Finished', 'date_picker', ['display_format' => 'F j, Y', 'return_format' => 'F j, Y']),
                $field('office', 'office', 'Office', 'post_object', ['post_type' => ['office'], 'return_format' => 'id']),
                $field('team', 'team', 'Team', 'relationship', ['post_type' => ['team_member'], 'return_format' => 'id']),
                $field('related', 'related_projects', 'Related projects', 'relationship', ['post_type' => ['project'], 'return_format' => 'id']),
                $field('hero', 'hero_image', 'Hero image', 'image', ['return_format' => 'id']),
                $field('drawing', 'drawing', 'Main drawing', 'file', ['return_format' => 'id']),
                $field('photos', 'photos', 'Photos', 'gallery', ['return_format' => 'id']),
                $field('milestones', 'milestones', 'Milestones', 'repeater', ['sub_fields' => [
                    $field('ms_date', 'date', 'Date', 'date_picker', ['return_format' => 'F j, Y']),
                    $field('ms_title', 'title', 'Title', 'text'),
                    $field('ms_done', 'done', 'Done', 'true_false'),
                ]]),
                $field('phases', 'phases', 'Phases', 'repeater', ['sub_fields' => [
                    $field('ph_name', 'name', 'Name', 'text'),
                    $field('ph_tasks', 'tasks', 'Tasks', 'repeater', ['sub_fields' => [
                        $field('ta_name', 'name', 'Name', 'text'),
                        $field('ta_deliverables', 'deliverables', 'Deliverables', 'repeater', ['sub_fields' => [
                            $field('de_name', 'name', 'Name', 'text'),
                            $field('de_file', 'file', 'File', 'file', ['return_format' => 'id']),
                        ]]),
                    ]]),
                ]]),
                $field('sections', 'sections', 'Sections', 'flexible_content', ['layouts' => [
                    ['key' => 'layout_pr_text', 'name' => 'text', 'label' => 'Text', 'sub_fields' => [
                        $field('se_body', 'body', 'Body', 'wysiwyg'),
                    ]],
                    ['key' => 'layout_pr_quote', 'name' => 'quote', 'label' => 'Quote', 'sub_fields' => [
                        $field('se_words', 'words', 'Words', 'textarea'),
                        $field('se_who', 'who', 'Who said it', 'text'),
                    ]],
                    ['key' => 'layout_pr_photos', 'name' => 'photo_strip', 'label' => 'Photo strip', 'sub_fields' => [
                        $field('se_photos', 'photos', 'Photos', 'gallery', ['return_format' => 'id']),
                    ]],
                    ['key' => 'layout_pr_cta', 'name' => 'call_to_action', 'label' => 'Call to action', 'sub_fields' => [
                        $field('se_heading', 'heading', 'Heading', 'text'),
                        $field('se_text', 'text', 'Text', 'textarea'),
                        $field('se_link', 'link', 'Link', 'link'),
                    ]],
                ]]),
            ],
        ],
    ]],

    'terms' => [
        ['key' => 'sector-transport', 'taxonomy' => 'sector', 'slug' => 'transport', 'name' => 'Transport', 'description' => 'Roads, and what meets on them.'],
        ['key' => 'sector-junctions', 'taxonomy' => 'sector', 'slug' => 'junctions', 'name' => 'Junctions', 'parent' => 'sector-transport'],
        ['key' => 'sector-roundabouts', 'taxonomy' => 'sector', 'slug' => 'roundabouts', 'name' => 'Roundabouts', 'parent' => 'sector-junctions'],
        ['key' => 'sector-water', 'taxonomy' => 'sector', 'slug' => 'water', 'name' => 'Water', 'description' => 'Drains, culverts, and the outfall at the end.'],
        ['key' => 'sector-culverts', 'taxonomy' => 'sector', 'slug' => 'culverts', 'name' => 'Culverts', 'parent' => 'sector-water'],
        ['key' => 'sector-structures', 'taxonomy' => 'sector', 'slug' => 'structures', 'name' => 'Structures'],
        ['key' => 'stage-planned', 'taxonomy' => 'project_stage', 'slug' => 'planned', 'name' => 'Planned'],
        ['key' => 'stage-active', 'taxonomy' => 'project_stage', 'slug' => 'active', 'name' => 'Active'],
        ['key' => 'stage-complete', 'taxonomy' => 'project_stage', 'slug' => 'complete', 'name' => 'Complete'],
    ],

    'term_fields' => [
        'sector-transport' => ['color' => '#b4532a', 'icon' => '@icon-traffic'],
        'sector-water' => ['color' => '#53707f', 'icon' => '@icon-drainage'],
        'sector-structures' => ['color' => '#22303c', 'icon' => '@icon-structures'],
    ],

    'media' => [
        ['key' => 'icon-traffic', 'id' => 4040, 'source' => '/fixture/media/sector-traffic.png', 'date' => '2023-02-06 11:00:00', 'title' => 'Sector icon: transport', 'author' => 'user-dev', 'alt' => ''],
        ['key' => 'icon-drainage', 'id' => 4041, 'source' => '/fixture/media/sector-drainage.png', 'date' => '2023-02-06 11:01:00', 'title' => 'Sector icon: water', 'author' => 'user-dev', 'alt' => ''],
        ['key' => 'icon-structures', 'id' => 4042, 'source' => '/fixture/media/sector-structures.png', 'date' => '2023-02-06 11:02:00', 'title' => 'Sector icon: structures', 'author' => 'user-dev', 'alt' => ''],
        ['key' => 'img-priya', 'id' => 4043, 'source' => '/fixture/media/priya-shah.jpg', 'date' => '2023-02-13 11:00:00', 'title' => 'Priya Shah', 'slug' => 'priya-shah-photo', 'author' => 'user-dev', 'alt' => 'Priya Shah'],
        ['key' => 'img-tom', 'id' => 4044, 'source' => '/fixture/media/tom-okafor.jpg', 'date' => '2023-02-13 11:01:00', 'title' => 'Tom Okafor', 'slug' => 'tom-okafor-photo', 'author' => 'user-dev', 'alt' => 'Tom Okafor'],
        ['key' => 'img-ines', 'id' => 4045, 'source' => '/fixture/media/ines-moreau.jpg', 'date' => '2023-02-13 11:02:00', 'title' => 'Ines Moreau', 'slug' => 'ines-moreau-photo', 'author' => 'user-dev', 'alt' => 'Ines Moreau'],
        ['key' => 'img-culvert', 'id' => 4046, 'source' => '/sample-assets/culvert.png', 'date' => '2023-03-06 11:00:00', 'title' => 'Culvert', 'slug' => 'culvert-photo', 'author' => 'user-tom', 'alt' => 'The mouth of a culvert under a road'],
        ['key' => 'img-roundabout', 'id' => 4047, 'source' => '/sample-assets/roundabout.png', 'date' => '2023-03-13 11:00:00', 'title' => 'Roundabout', 'slug' => 'roundabout-photo', 'author' => 'user-priya', 'alt' => 'A roundabout with four arms'],
        ['key' => 'pdf-roundabout', 'id' => 4048, 'source' => '/sample-assets/roundabout-functionality.pdf', 'date' => '2023-03-13 11:05:00', 'title' => 'How a roundabout works', 'author' => 'user-priya'],
    ],

    'posts' => [
        /* TEAM AND OFFICES */
        /* TEAM AND OFFICES */
        /* TEAM AND OFFICES */

        [
            'key' => 'team-priya-shah', 'id' => 4001, 'type' => 'team_member', 'date' => '2023-02-13 11:30:00', 'author' => 'user-dev', 'image' => 'img-priya',
            'title' => 'Priya Shah', 'slug' => 'priya-shah',
            'body' => body(p('Priya has spent fifteen years making junctions behave. She still counts cars by hand at least once a project.', 'She runs the traffic modelling group.')),
            'fields' => ['job_title' => 'Principal Traffic Engineer', 'years_experience' => 15, 'disciplines' => ['highways', 'traffic'], 'login' => '@user-priya'],
        ],
        [
            // The login says "Tom O.", and this says who he is.
            'key' => 'team-tom-okafor', 'id' => 4002, 'type' => 'team_member', 'date' => '2023-02-13 11:40:00', 'author' => 'user-dev', 'image' => 'img-tom',
            'title' => 'Tom Okafor', 'slug' => 'tom-okafor',
            'body' => body(p('Tom finds out where the water goes. He would rather look than guess, and he has the boots for it.')),
            'fields' => ['job_title' => 'Senior Drainage Engineer', 'years_experience' => 11, 'disciplines' => ['drainage'], 'login' => '@user-tom'],
        ],
        [
            // On the team, with no login.
            'key' => 'team-ines-moreau', 'id' => 4003, 'type' => 'team_member', 'date' => '2023-02-13 11:50:00', 'author' => 'user-dev', 'image' => 'img-ines',
            'title' => 'Inès Moreau', 'slug' => 'ines-moreau',
            'body' => body(p('Inès designs walls. She can tell you what is wrong with yours from the bus.')),
            'fields' => ['job_title' => 'Structural Engineer', 'years_experience' => 8, 'disciplines' => ['structures', 'drainage']],
        ],
        [
            'key' => 'office-head', 'id' => 4010, 'type' => 'office', 'date' => '2023-02-20 10:00:00', 'author' => 'user-dev', 'image' => 'img-head-office',
            'title' => 'Head office', 'slug' => 'head-office',
            'body' => body(p('The second floor, above what used to be a bakery. The bell sticks. Press it twice.')),
            'fields' => [
                'address' => ['street' => '14 Weir Street, second floor', 'city' => 'Harrow Falls', 'postcode' => '00000', 'country' => 'United States'],
                'phone' => '555-0142', 'is_head_office' => true,
            ],
        ],
        [
            'key' => 'office-yard', 'id' => 4011, 'type' => 'office', 'date' => '2023-02-20 10:10:00', 'author' => 'user-dev',
            'title' => 'The yard', 'slug' => 'the-yard',
            'body' => body(p('Where the van lives. Post goes to head office, because the yard has no letterbox.')),
            'fields' => [
                'address' => ['street' => 'Unit 3, Mill Lane', 'city' => 'Harrow Falls', 'postcode' => '00000', 'country' => 'United States'],
                'phone' => '555-0143', 'is_head_office' => false,
                // A clone of the address field: the same four values again, under a prefix.
                'postal_address' => ['street' => '14 Weir Street, second floor', 'city' => 'Harrow Falls', 'postcode' => '00000', 'country' => 'United States'],
            ],
        ],

        /* PROJECTS */
        /* PROJECTS */
        /* PROJECTS */

        [
            'key' => 'project-elm-street-culvert', 'id' => 4020, 'type' => 'project', 'date' => '2023-03-06 12:00:00', 'modified' => '2024-05-20 10:00:00', 'author' => 'user-tom', 'order' => 1, 'image' => 'img-culvert',
            'title' => 'Elm Street culvert', 'slug' => 'elm-street-culvert',
            'excerpt' => 'A culvert nobody had on record, and what we did about it.',
            'terms' => ['sector' => ['sector-culverts', 'sector-water'], 'project_stage' => ['stage-complete']],
            'body' => body(p('The street flooded at the same spot for years. The drain there was sound. It was full of somebody else\'s water.')),
            'fields' => [
                'reference' => 'SR-1703', 'contract_value' => '184000', 'featured' => true, 'started_on' => '20230306', 'finished_on' => '20240517',
                'office' => '@office-head', 'team' => ['@team-tom-okafor', '@team-ines-moreau'],
                // The second of these was deleted later. WordPress keeps the number.
                'related_projects' => ['@project-river-road-outfall', '@project-station-square', '@project-mill-lane-car-park'],
                'hero_image' => '@img-culvert', 'drawing' => '@pdf-site-plan-march', 'photos' => ['@img-culvert', '@img-campaign-hero', '@img-outfall'],
                'milestones' => $milestones(['20230306', 'Camera survey', true], ['20230612', 'Culvert mapped, end to end', true], ['20231002', 'Outfall re-routed', true], ['20240517', 'Street resurfaced', true]),
                'phases' => [
                    ['name' => 'Find it', 'tasks' => [
                        ['name' => 'Survey', 'deliverables' => [['name' => 'Levels', 'file' => '@zip-survey-data'], ['name' => 'Site plan', 'file' => '@pdf-site-plan-march']]],
                        ['name' => 'Search the records', 'deliverables' => [['name' => 'A letter saying there are none', 'file' => '']]],
                    ]],
                    ['name' => 'Fix it', 'tasks' => [
                        ['name' => 'Move the outfall', 'deliverables' => [['name' => 'As-built drawing', 'file' => '@pdf-site-plan-march']]],
                    ]],
                ],
                'sections' => [
                    $text('<p>The camera went in at the gully and came out somewhere that was not on the drawing.</p><p>It was a brick culvert, a meter across, still running.</p>'),
                    $photos('img-culvert', 'img-outfall'),
                    $quote('I have lived here thirty years and never knew it had a river.', 'A resident of number 12'),
                    $cta('Is your street wet in one place?', 'It may not be your drain.'),
                ],
            ],
            'revisions' => ['2023-03-06 12:00:00' => p('The street flooded at the same spot for years.')],
        ],
        [
            'key' => 'project-weir-street-roundabout', 'id' => 4021, 'type' => 'project', 'date' => '2023-03-13 12:00:00', 'author' => 'user-priya', 'order' => 2, 'image' => 'img-roundabout',
            'title' => 'Weir Street roundabout', 'slug' => 'weir-street-roundabout',
            'excerpt' => 'A crossroads that wanted to be a roundabout.',
            'terms' => ['sector' => ['sector-roundabouts'], 'project_stage' => ['stage-complete']],
            'body' => body(p('Drivers were already treating it as one. We drew what they were doing and tidied it up.')),
            'fields' => [
                'reference' => 'SR-1911', 'contract_value' => '612500.50', 'featured' => true, 'started_on' => '20211101', 'finished_on' => '20230224',
                'office' => '@office-head', 'team' => ['@team-priya-shah'],
                // One more than the three the samples allow.
                'related_projects' => ['@project-harrow-road-signals', '@project-school-crossing', '@project-mill-lane-car-park', '@project-elm-street-culvert'],
                'hero_image' => '@img-roundabout', 'drawing' => '@pdf-roundabout', 'photos' => ['@img-roundabout'],
                'milestones' => $milestones(['20211101', 'Counts', true], ['20220509', 'Design agreed', true], ['20230224', 'Open to traffic', true]),
                'sections' => [
                    $quote('It took me a week to stop stopping.', 'A bus driver'),
                    $text('<p>Queues on the north arm have gone. The south arm now arrives <em>sooner</em> at the next problem.</p>'),
                ],
            ],
        ],
        [
            'key' => 'project-harrow-road-signals', 'id' => 4022, 'type' => 'project', 'date' => '2023-03-20 12:00:00', 'author' => 'user-priya', 'order' => 3, 'image' => 'img-signal-cabinet',
            'title' => 'Harrow Road signals', 'slug' => 'harrow-road-signals',
            'terms' => ['sector' => ['sector-junctions'], 'project_stage' => ['stage-active']],
            'body' => body(p('Five sets of signals that had never met. We are introducing them.')),
            'fields' => [
                'reference' => 'SR-2204', 'contract_value' => '97000', 'featured' => false, 'started_on' => '20230110', 'office' => '@office-head', 'team' => ['@team-priya-shah'],
                'hero_image' => '@img-signal-cabinet',
                'milestones' => $milestones(['20230110', 'Timings collected', true], ['20230901', 'First two linked', false]),
            ],
        ],
        [
            'key' => 'project-river-road-outfall', 'id' => 4023, 'type' => 'project', 'date' => '2023-03-27 12:00:00', 'author' => 'user-tom', 'order' => 4, 'image' => 'img-outfall',
            'title' => 'River Road outfall', 'slug' => 'river-road-outfall',
            'terms' => ['sector' => ['sector-water'], 'project_stage' => ['stage-complete']],
            'body' => body(p('The river was coming up the drain. It has a flap on it now.')),
            'fields' => [
                'reference' => 'SR-2006', 'contract_value' => '43000', 'featured' => false, 'started_on' => '20200907', 'finished_on' => '20210326', 'office' => '@office-yard',
                'team' => ['@team-tom-okafor'], 'related_projects' => ['@project-elm-street-culvert'], 'hero_image' => '@img-outfall',
                'milestones' => $milestones(['20200907', 'Survey at low water', true], ['20210326', 'Flap valve fitted', true]),
            ],
        ],
        [
            'key' => 'project-mill-lane-car-park', 'id' => 4024, 'type' => 'project', 'date' => '2023-04-03 12:00:00', 'author' => 'user-dev', 'order' => 5,
            'title' => 'Mill Lane car park', 'slug' => 'mill-lane-car-park',
            'terms' => ['sector' => ['sector-water', 'sector-transport'], 'project_stage' => ['stage-complete']],
            'body' => body(p('48 spaces, and paving that lets the rain through.')),
            'fields' => [
                'reference' => 'SR-1709', 'contract_value' => '0', 'featured' => false, 'started_on' => '20170911', 'finished_on' => '20180430', 'office' => '@office-yard',
                'team' => ['@team-tom-okafor'], 'drawing' => '@pdf-site-plan-september',
                'milestones' => $milestones(['20180430', 'First car parked across two spaces', true]),
            ],
        ],
        [
            'key' => 'project-chapel-hill-wall', 'id' => 4025, 'type' => 'project', 'date' => '2023-04-11 12:00:00', 'author' => 'user-dev', 'order' => 6, 'image' => 'img-retaining-wall',
            'title' => 'Chapel Hill wall', 'slug' => 'chapel-hill-wall',
            'terms' => ['sector' => ['sector-structures'], 'project_stage' => ['stage-active']],
            'body' => body(p('The wall was leaning. It turned out to be the hill.')),
            'fields' => [
                'reference' => 'SR-2210', 'contract_value' => '231000', 'featured' => true, 'started_on' => '20221003', 'office' => '@office-head',
                'team' => ['@team-ines-moreau', '@team-tom-okafor'], 'hero_image' => '@img-retaining-wall',
                'milestones' => $milestones(['20221003', 'Pins set in the wall', true], ['20230403', 'Six months of readings', true], ['20231120', 'New drain behind it', false]),
                'sections' => [$text('<p>We put pins in it and read them every month. The wall had not moved against the ground. The ground had moved.</p>')],
            ],
        ],
        [
            'key' => 'project-school-crossing', 'id' => 4026, 'type' => 'project', 'date' => '2023-04-17 12:00:00', 'author' => 'user-priya', 'order' => 7,
            'title' => 'School crossing, Weir Street', 'slug' => 'school-crossing-weir-street',
            'terms' => ['sector' => ['sector-transport'], 'project_stage' => ['stage-complete']],
            'body' => body(p('Four minutes a day, at the only time it matters.')),
            'fields' => [
                'reference' => 'SR-2101', 'contract_value' => '28500', 'featured' => false, 'started_on' => '20210412', 'finished_on' => '20210830', 'office' => '@office-head', 'team' => ['@team-priya-shah'],
                'related_projects' => ['@project-weir-street-roundabout'],
            ],
        ],
        [
            'key' => 'project-canal-footbridge', 'id' => 4027, 'type' => 'project', 'date' => '2023-05-02 12:00:00', 'author' => 'user-dev', 'order' => 8, 'image' => 'img-footbridge',
            'title' => 'Canal footbridge', 'slug' => 'canal-footbridge',
            'terms' => ['sector' => ['sector-structures', 'sector-transport'], 'project_stage' => ['stage-planned']],
            'body' => body(p('The odd footbridge. This is the odd one.')),
            'fields' => ['reference' => 'SR-2302', 'contract_value' => '', 'featured' => false, 'office' => '@office-head', 'team' => ['@team-ines-moreau'], 'hero_image' => '@img-footbridge'],
        ],
        [
            'key' => 'project-bakery-drain', 'id' => 4028, 'type' => 'project', 'date' => '2023-05-08 12:00:00', 'author' => 'user-tom', 'order' => 9,
            'title' => 'The drain under the bakery', 'slug' => 'the-drain-under-the-bakery',
            'terms' => ['sector' => ['sector-water'], 'project_stage' => ['stage-planned']],
            'body' => body(p('Our own. We have been meaning to.')),
            'fields' => ['reference' => 'SR-1401', 'contract_value' => '1', 'featured' => false, 'office' => '@office-head', 'team' => ['@team-tom-okafor']],
        ],
        [
            // The only project without the abandoned field: it was entered after the field went.
            'key' => 'project-county-gullies', 'id' => 4029, 'type' => 'project', 'date' => '2023-11-06 12:00:00', 'author' => 'user-tom', 'order' => 10, 'image' => 'img-gully-pot',
            'title' => 'Every gully in the county', 'slug' => 'every-gully-in-the-county',
            'terms' => ['sector' => ['sector-water'], 'project_stage' => ['stage-active']],
            'body' => body(p('We are counting them. There are more than the county thought, and fewer than the county paid to have emptied.')),
            'fields' => ['reference' => 'SR-2311', 'contract_value' => '76000', 'featured' => true, 'started_on' => '20231106', 'office' => '@office-yard', 'team' => ['@team-tom-okafor'], 'hero_image' => '@img-gully-pot', 'milestones' => $milestones(['20231106', 'First thousand', true], ['20240701', 'The rest', false])],
        ],
        [
            'key' => 'project-station-square', 'id' => 4030, 'type' => 'project', 'status' => 'trash', 'date' => '2023-04-24 12:00:00', 'modified' => '2023-12-04 10:00:00', 'author' => 'user-dev', 'order' => 11,
            'title' => 'Station Square', 'slug' => 'station-square',
            'terms' => ['sector' => ['sector-transport'], 'project_stage' => ['stage-planned']],
            'body' => body(p('We did not win this one.')),
            'fields' => ['reference' => 'SR-2301', 'contract_value' => '540000', 'office' => '@office-head'],
        ],
    ],
];
