<?php

/**
 * 2014. The founders launch a blog on a theme of their own. Everything is written in the
 * classic editor, so a body has no <p> tags, links are http://, and pull quotes are a
 * shortcode the theme provides.
 */

return [
    'users' => [
        // The first login, made with the site. It wrongly owns half the pages.
        ['key' => 'user-dev', 'login' => 'admin', 'email' => 'office@example.com', 'name' => 'admin', 'first' => 'Dev', 'last' => 'Lindqvist', 'role' => 'administrator', 'registered' => '2014-03-01 15:00:00'],
        ['key' => 'user-marguerite', 'login' => 'mspall', 'email' => 'marguerite@example.com', 'name' => 'Marguerite Spall', 'first' => 'Marguerite', 'last' => 'Spall', 'role' => 'editor', 'registered' => '2014-03-01 15:10:00', 'bio' => 'Co-founder. Retired in 2020, and still reads the drawings.'],
        ['key' => 'user-priya', 'login' => 'pshah', 'email' => 'priya@example.com', 'name' => 'Priya Shah', 'first' => 'Priya', 'last' => 'Shah', 'role' => 'author', 'registered' => '2014-04-07 14:00:00', 'bio' => 'Priya looks after junctions and signals.'],
        ['key' => 'user-tom', 'login' => 'tokafor', 'email' => 'tom@example.com', 'name' => 'Tom O.', 'first' => 'Tom', 'last' => 'Okafor', 'role' => 'author', 'registered' => '2016-09-05 14:00:00', 'bio' => 'Tom looks after drains.'],
        ['key' => 'user-anja', 'login' => 'avogt', 'email' => 'anja@example.com', 'name' => 'Anja Vogt', 'first' => 'Anja', 'last' => 'Vogt', 'role' => 'editor', 'registered' => '2024-01-15 09:00:00', 'bio' => 'Anja leads the Leipzig office.'],
    ],

    'terms' => [
        ['key' => 'cat-uncategorized', 'existing' => true, 'taxonomy' => 'category', 'slug' => 'uncategorized', 'name' => 'Uncategorized'],
        ['key' => 'cat-field-notes', 'taxonomy' => 'category', 'slug' => 'field-notes', 'name' => 'Field notes', 'description' => 'What we saw, and what we made of it.'],
        ['key' => 'cat-news', 'taxonomy' => 'category', 'slug' => 'news', 'name' => 'News'],
        ['key' => 'cat-traffic', 'taxonomy' => 'category', 'slug' => 'traffic', 'name' => 'Traffic'],
        ['key' => 'cat-junctions', 'taxonomy' => 'category', 'slug' => 'junctions', 'name' => 'Junctions', 'parent' => 'cat-traffic'],
        ['key' => 'cat-signals', 'taxonomy' => 'category', 'slug' => 'signals', 'name' => 'Signals', 'parent' => 'cat-traffic'],
        ['key' => 'cat-drainage', 'taxonomy' => 'category', 'slug' => 'drainage', 'name' => 'Drainage'],
        ['key' => 'cat-structures', 'taxonomy' => 'category', 'slug' => 'structures', 'name' => 'Structures &amp; walls'],

        ['key' => 'tag-drainage', 'taxonomy' => 'post_tag', 'slug' => 'drainage', 'name' => 'Drainage', 'description' => 'What happens to the water once the road is down.'],
        // Site::damage() puts the space back that WordPress trims from the end of this name.
        ['key' => 'tag-drainage-again', 'taxonomy' => 'post_tag', 'slug' => 'drainage-2', 'name' => 'drainage'],
        ['key' => 'tag-traffic', 'taxonomy' => 'post_tag', 'slug' => 'traffic', 'name' => 'Traffic', 'description' => 'Signals, roundabouts, flow and the people who sit in it.'],
        ['key' => 'tag-culverts', 'taxonomy' => 'post_tag', 'slug' => 'culverts', 'name' => 'Culverts'],
        ['key' => 'tag-culvert', 'taxonomy' => 'post_tag', 'slug' => 'culvert', 'name' => 'Culvert'],
        ['key' => 'tag-surveys', 'taxonomy' => 'post_tag', 'slug' => 'surveys', 'name' => 'Surveys'],
        ['key' => 'tag-winter', 'taxonomy' => 'post_tag', 'slug' => 'winter', 'name' => 'Winter'],
        ['key' => 'tag-history', 'taxonomy' => 'post_tag', 'slug' => 'history', 'name' => 'History'],
        ['key' => 'tag-retaining-walls', 'taxonomy' => 'post_tag', 'slug' => 'retaining-walls', 'name' => 'Retaining walls'],
    ],

    'media' => [
        ['key' => 'img-junction-sketch', 'id' => 140, 'source' => '/fixture/media/junction-sketch.jpg', 'date' => '2014-03-03 09:20:00', 'title' => 'junction-sketch', 'author' => 'user-marguerite', 'alt' => 'DSC_0031'],
        ['key' => 'img-tally-sheet', 'id' => 141, 'source' => '/fixture/media/tally-sheet.jpg', 'date' => '2014-04-14 08:30:00', 'title' => 'Tally sheet', 'author' => 'user-priya', 'alt' => 'A tally sheet, counted in fives'],
        ['key' => 'img-dam', 'id' => 142, 'source' => '/sample-assets/gallery/01_dam.png', 'date' => '2014-05-19 10:00:00', 'title' => 'Arch dam', 'author' => 'user-marguerite', 'alt' => 'An arch dam, cut open to show the turbines', 'caption' => 'The dam'],
        ['key' => 'img-canal-lock', 'id' => 143, 'source' => '/sample-assets/gallery/02_canal_lock.png', 'date' => '2014-05-19 10:01:00', 'title' => 'Canal lock', 'author' => 'user-marguerite', 'alt' => 'A canal lock between two water levels', 'caption' => 'The lock'],
        ['key' => 'img-lock-gates', 'id' => 144, 'source' => '/fixture/media/lock-gates.jpg', 'date' => '2014-05-19 10:02:00', 'title' => 'Lock gates', 'author' => 'user-marguerite', 'alt' => 'Lock gates, closed against the higher water'],
        ['key' => 'img-clay-pipe', 'id' => 145, 'source' => '/fixture/media/clay-pipe.jpg', 'date' => '2014-06-23 09:00:00', 'title' => 'Clay pipe', 'author' => 'user-marguerite', 'alt' => 'Clay pipe'],
        ['key' => 'img-frost-heave', 'id' => 146, 'source' => '/fixture/media/frost-heave.jpg', 'date' => '2014-12-08 09:00:00', 'title' => 'Frost heave', 'author' => 'user-marguerite', 'alt' => ''],
        ['key' => 'img-gully-pot', 'id' => 147, 'source' => '/fixture/media/gully-pot.jpg', 'date' => '2014-10-06 09:00:00', 'title' => 'Gully pot', 'author' => 'user-marguerite', 'alt' => 'A gully pot in section'],
        // The file's own address is the one a post and a tag use as well.
        ['key' => 'img-retaining-wall', 'id' => 148, 'source' => '/fixture/media/retaining-wall.jpg', 'date' => '2015-02-09 09:00:00', 'title' => 'Retaining walls', 'slug' => 'retaining-walls', 'author' => 'user-marguerite', 'alt' => 'A gravity wall in section, with the soil pushing on it'],
        ['key' => 'img-footbridge', 'id' => 149, 'source' => '/fixture/media/footbridge.jpg', 'date' => '2015-05-11 09:00:00', 'title' => 'Footbridge', 'author' => 'user-marguerite', 'alt' => 'A tied-arch footbridge'],
        ['key' => 'img-lost', 'id' => 150, 'source' => '/fixture/media/lost-photo.jpg', 'date' => '2014-07-21 09:00:00', 'title' => 'Site visit, July', 'author' => 'user-marguerite', 'alt' => 'The wall on the day we first saw it', 'lost' => true],
    ],

    'posts' => [
        [
            'key' => 'post-hello', 'id' => 101, 'type' => 'post', 'date' => '2014-03-03 09:30:00', 'author' => 'user-marguerite',
            'title' => 'Hello from Spall &amp; Ravel', 'slug' => 'hello-from-spall-ravel',
            'terms' => ['category' => ['cat-news'], 'post_tag' => ['tag-history']],
            'body' => <<<'HTML'
We have started a company, and now a website.

There are two of us. One draws junctions and one draws drains, and we have shared an office long enough to know that the two are the same job. Water and traffic both go where it is easiest, and neither reads the drawings.

We will write here when we have something to say. Some of it will be about <a href="http://spallravel.example/services/">what we do</a>, and most of it will be about what we got wrong first.

<strong>Marguerite</strong>
HTML,
        ],
        [
            'key' => 'post-ten-years', 'id' => 102, 'type' => 'post', 'date' => '2014-03-31 09:00:00', 'modified' => '2020-01-20 10:00:00', 'author' => 'user-marguerite',
            'title' => 'Ten years of bad junctions', 'slug' => 'ten-years-of-bad-junctions',
            'terms' => ['category' => ['cat-field-notes', 'cat-junctions'], 'post_tag' => ['tag-traffic', 'tag-history']],
            'old_slugs' => ['ten-years-bad-junctions'],
            // Opened in the block editor in 2020, which left the old text as it was and added blocks after it.
            'body' => <<<'HTML'
Before we had a company we kept a list. It was of junctions that did not work, and what people did instead.

<img class="alignright size-medium wp-image-{{id:img-junction-sketch}}" src="http://spallravel.example{{path:img-junction-sketch:300x200}}" alt="A plan of a crossroads with two short stop lines" width="300" height="200" />

Drivers are honest critics. If the lane they want is not there, they make one, and the worn verge shows you where.

<!-- wp:heading -->
<h2 class="wp-block-heading">Added in 2020</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Six years on, four of the ten have been rebuilt. One of them was ours, and it is back on the list.</p>
<!-- /wp:paragraph -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li>The two with worn verges now have a lane where the verge was.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>The one with the hidden stop line has a visible one.</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->
HTML,
            'revisions' => [
                '2014-03-31 09:00:00' => "Before we had a company we kept a list. It was of junctions that did not work, and what people did instead.\n\nDrivers are honest critics.",
                '2014-04-01 08:15:00' => "Before we had a company we kept a list. It was of junctions that did not work, and what people did instead.\n\nDrivers are honest critics. If the lane they want is not there, they make one, and the worn verge shows you where.",
            ],
        ],
        [
            'key' => 'post-counting-cars', 'id' => 103, 'type' => 'post', 'date' => '2014-04-14 09:00:00', 'author' => 'user-priya',
            'title' => 'Counting cars by hand', 'slug' => 'counting-cars-by-hand',
            'terms' => ['category' => ['cat-field-notes', 'cat-traffic'], 'post_tag' => ['tag-traffic', 'tag-surveys']],
            'body' => <<<'HTML'
A counter in the road tells you how many. A person with a clipboard tells you why.

We still count one peak by hand on every job. It takes a flask, a folding chair, and somebody to take over at half past eight.

<!--more-->

[caption id="attachment_{{id:img-tally-sheet}}" align="aligncenter" width="300"]<img class="size-medium wp-image-{{id:img-tally-sheet}}" src="http://spallravel.example{{path:img-tally-sheet:300x200}}" alt="Twelve groups of five on a tally sheet" width="300" height="200" /> Sixty cars, and one <em>very</em> long lorry.[/caption]

What the clipboard caught last week, and the counter did not:

<ul>
	<li>a school crossing that ran four minutes late</li>
	<li>a delivery van in the left lane from eight until nine</li>
	<li>everybody turning round in the garage forecourt</li>
</ul>

None of that is in the numbers. All of it is in the design.
HTML,
        ],
        [
            'key' => 'post-lock-visit', 'id' => 104, 'type' => 'post', 'date' => '2014-05-19 11:00:00', 'author' => 'user-marguerite', 'format' => 'gallery',
            'title' => 'A day out at the lock', 'slug' => 'a-day-out-at-the-lock',
            'terms' => ['category' => ['cat-field-notes'], 'post_tag' => ['tag-history']],
            'body' => <<<'HTML'
We went to look at a canal lock. Nobody was paying us to.

A lock is two gates and some patience. The gates meet at an angle, pointing at the higher water, so the water that wants to get through is what holds them shut.

[gallery columns="3" size="medium" ids="{{id:img-dam}},{{id:img-canal-lock}},{{id:img-lock-gates}}"]

We have since used that idea in a flap valve, and told nobody where it came from.
HTML,
        ],
        [
            'key' => 'post-signal-video', 'id' => 105, 'type' => 'post', 'date' => '2014-06-02 09:00:00', 'author' => 'user-priya', 'format' => 'video',
            'title' => 'Two films worth ten minutes', 'slug' => 'two-films-worth-ten-minutes',
            'terms' => ['category' => ['cat-signals']],
            'body' => <<<'HTML'
Somebody asked what we watch at lunch.

[embed width="640"]https://vimeo.com/76979871[/embed]

The second one is on YouTube.

https://www.youtube.com/watch?v=M7lc1UVf-VE

Neither is about traffic signals. We needed a rest.
HTML,
        ],
        [
            'key' => 'post-clay-pipe', 'id' => 106, 'type' => 'post', 'date' => '2014-06-23 09:30:00', 'author' => 'user-marguerite', 'image' => 'img-clay-pipe',
            'title' => 'A word for clay pipe', 'slug' => 'a-word-for-clay-pipe',
            'excerpt' => 'Clay is old, heavy, and brittle, and we keep finding it in better shape than what replaced it.',
            'terms' => ['category' => ['cat-drainage'], 'post_tag' => ['tag-drainage']],
            'body' => <<<'HTML'
Clay is old, heavy, and brittle. We keep digging it up in better shape than what replaced it.

[spall_quote who="Ravel, on site"]The pipe is fine. It is the joints that have opinions.[/spall_quote]

He is right. When a clay run fails it nearly always fails where two lengths meet, because the ground has moved and the pipe has not.

So look at the joints. If they are sound, leave the pipe alone and spend the money somewhere else. We say more under <a href="http://www.spallravel.example/services/drainage/">drainage</a>.
HTML,
        ],
        [
            'key' => 'post-frost-heave', 'id' => 107, 'type' => 'post', 'date' => '2014-12-08 09:30:00', 'author' => 'user-marguerite', 'image' => 'img-frost-heave',
            'title' => 'Frost heave, explained slowly', 'slug' => 'frost-heave-explained-slowly',
            'terms' => ['category' => ['cat-field-notes'], 'post_tag' => ['tag-winter', 'tag-drainage-again']],
            'body' => <<<'HTML'
People think a road lifts in winter because water swells when it freezes. It does swell, by about a tenth, and that is not enough.

<h3>What really happens</h3>
As the ground freezes from the top, water is drawn up from below and freezes in layers. Each layer is a lens of ice, and it keeps growing for as long as the cold lasts and the water keeps coming.

<!--nextpage-->

<h3>Three things it needs</h3>
Cold, water, and a soil fine enough to draw one up to meet the other. Take away any one and the road stays where you put it.

You cannot do much about the cold. That leaves drains and stone, which is most of what we do.

[spall_quote who="Marguerite Spall"]Keep the water out and the winter is somebody else's problem.[/spall_quote]
HTML,
        ],
        [
            'key' => 'post-gully-pot', 'id' => 108, 'type' => 'post', 'date' => '2014-10-06 09:30:00', 'author' => 'user-marguerite',
            'title' => 'The gully pot does one job', 'slug' => 'the-gully-pot-does-one-job',
            'terms' => ['category' => ['cat-drainage'], 'post_tag' => ['tag-drainage', 'tag-surveys']],
            // The closing tag was mistyped, so WordPress shows the shortcode as text.
            'body' => <<<'HTML'
A gully pot is a bucket under a grating. Its job is to catch the grit before the grit reaches the pipe.

<a href="http://spallravel.example{{path:img-gully-pot}}"><img class="aligncenter size-large wp-image-{{id:img-gully-pot}}" src="http://spallravel.example{{path:img-gully-pot:1024x683}}" alt="" width="1024" height="683" /></a>

It can only do that if somebody empties it.

[spall_quote who="A man with a tanker"]Nobody rings me until it rains.[/spall_qoute]

We now ask when the pots were last emptied before we look at anything else. It has saved two clients a new pipe.
HTML,
        ],
        [
            'key' => 'post-clocks', 'id' => 109, 'type' => 'post', 'author' => 'user-priya',
            // Written in the hour that happened twice that night. It was the second one.
            'date' => '2014-11-02 01:30:00', 'date_gmt' => '2014-11-02 07:30:00',
            'title' => 'The clocks went back, and so did the signals', 'slug' => 'the-clocks-went-back',
            'terms' => ['category' => ['cat-signals'], 'post_tag' => ['tag-traffic']],
            'body' => <<<'HTML'
I am standing at a junction at half past one in the morning, for the second time tonight.

Signals keep a timetable. When the clocks change, the controller has to change with them, and an old one sometimes needs to be told. This one did.

If your road is busy at the wrong hour next week, look up. It may not be the drivers.
HTML,
        ],
        [
            'key' => 'post-osaka', 'id' => 110, 'type' => 'post', 'date' => '2015-05-11 09:30:00', 'author' => 'user-marguerite', 'image' => 'img-footbridge',
            // WordPress stores this address percent-encoded.
            'title' => '大阪の歩道橋: the footbridges of Osaka', 'slug' => '大阪の歩道橋',
            'terms' => ['category' => ['cat-structures'], 'post_tag' => ['tag-history']],
            'body' => <<<'HTML'
A holiday, in theory.

A 歩道橋 is a footbridge over a road, and a big junction may have one that goes all the way round, with a stair at every corner. You climb once and choose your street from above.

They are hard on anybody with a pushchair. They are also never blocked by a queue of traffic. We came home with sixty photographs and an argument we have not finished.
HTML,
        ],
        [
            'key' => 'post-council-said', 'id' => 111, 'type' => 'post', 'date' => '2014-07-21 09:30:00', 'author' => 'user-marguerite',
            'title' => 'What the council said', 'slug' => 'what-the-council-said',
            'terms' => ['category' => ['cat-uncategorized']],
            // Saved once as UTF-8 and read back as Windows-1252, when the site changed hosts in 2016.
            'body' => <<<'HTML'
We asked for a meeting about the wall. The council said, â€œWe donâ€™t have a wall.â€

We sent a photograph.

<img src="http://spallravel.example{{path:img-lost}}" alt="The wall" />

They said it was a very good photograph, and that it was not their wall. It took until October to find out whose it was. It was ours to fix either way.
HTML,
        ],
        [
            'key' => 'post-aside', 'id' => 112, 'type' => 'post', 'date' => '2014-08-04 12:10:00', 'author' => 'user-marguerite', 'format' => 'aside',
            // An aside has no title, so its address is its number.
            'title' => '', 'slug' => '112',
            'terms' => ['category' => ['cat-uncategorized']],
            'body' => 'Somebody has parked on the survey nail. We have asked nicely.',
        ],
        [
            'key' => 'post-retaining-walls', 'id' => 113, 'type' => 'post', 'date' => '2015-02-09 09:30:00', 'author' => 'user-marguerite',
            'title' => 'Retaining walls &#8211; a short defence', 'slug' => 'retaining-walls',
            'terms' => ['category' => ['cat-structures'], 'post_tag' => ['tag-retaining-walls', 'tag-drainage', 'tag-drainage-again', 'tag-winter', 'tag-surveys', 'tag-history']],
            'body' => <<<'HTML'
A retaining wall is blamed for a great many things that are the fault of water.

<img class="alignnone size-medium wp-image-{{id:img-retaining-wall}}" src="{{path:img-retaining-wall:300x200}}" alt="Arrows show the soil pushing on a wall" width="300" height="200" />

Dry soil leans on a wall. Wet soil leans a good deal harder, and the water in it leans as well. So most of designing a wall is giving the water a way out: a drain behind it, and holes that somebody has not painted over.

We looked at the same thing from underneath in <a href="http://spallravel.example/?p=106">A word for clay pipe</a>, and in <a href="http://staging.spallravel.example/2014/12/frost-heave-explained-slowly/">the one about frost</a>.
HTML,
        ],

        /* PAGES */
        /* PAGES */
        /* PAGES */

        [
            'key' => 'page-about', 'id' => 120, 'type' => 'page', 'date' => '2014-03-03 10:00:00', 'modified' => '2020-07-06 10:00:00', 'author' => 'user-dev', 'order' => 10,
            'title' => 'About us', 'slug' => 'about',
            'body' => <<<'HTML'
Spall &amp; Ravel Associates is a small civil engineering practice. We design junctions, drains, and the walls that hold the rest of it up.

We are twelve people. Everybody goes to site.

<h2>How we work</h2>
We look before we draw. We say what we do not know. And we would rather tell you that you do not need us than send a bill for finding out.
HTML,
        ],
        [
            'key' => 'page-history', 'id' => 121, 'type' => 'page', 'date' => '2014-03-03 10:10:00', 'author' => 'user-dev', 'parent' => 'page-about', 'order' => 1,
            'title' => 'Our history', 'slug' => 'our-history',
            'body' => <<<'HTML'
The firm began in 2014, in a room over a bakery. The rent was fair and the drawings smelled of bread.

Marguerite Spall retired in 2020. She has kept a key.
HTML,
        ],
    ],
];
