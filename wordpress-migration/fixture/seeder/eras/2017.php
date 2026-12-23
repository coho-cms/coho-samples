<?php

/**
 * 2017. The office manager runs the site: titles used twice, tables pasted from Word, and
 * the media library as the firm's filing cabinet.
 */

return [
    'terms' => [
        ['key' => 'tag-office', 'taxonomy' => 'post_tag', 'slug' => 'office', 'name' => 'Office'],
        ['key' => 'tag-forms', 'taxonomy' => 'post_tag', 'slug' => 'forms', 'name' => 'Forms'],
    ],

    'media' => [
        // Two files with one name, a different drawing in each.
        ['key' => 'pdf-site-plan-march', 'id' => 1020, 'source' => '/fixture/media/site-plan-elm-street.pdf', 'name' => 'site-plan.pdf', 'date' => '2017-03-13 14:00:00', 'title' => 'site-plan', 'author' => 'user-dev'],
        ['key' => 'pdf-site-plan-september', 'id' => 1021, 'source' => '/fixture/media/site-plan-mill-lane.pdf', 'name' => 'site-plan.pdf', 'date' => '2017-09-11 14:00:00', 'title' => 'site-plan', 'author' => 'user-dev'],
        ['key' => 'doc-fee-proposal', 'id' => 1022, 'source' => '/fixture/media/fee-proposal-template.docx', 'date' => '2017-04-03 14:00:00', 'title' => 'Fee proposal template', 'author' => 'user-dev'],
        ['key' => 'doc-site-induction', 'id' => 1023, 'source' => '/fixture/media/site-induction.docx', 'date' => '2017-04-03 14:05:00', 'title' => 'Site induction', 'author' => 'user-dev'],
        ['key' => 'zip-drawing-pack', 'id' => 1024, 'source' => '/fixture/media/drawing-pack.zip', 'date' => '2017-09-11 14:10:00', 'title' => 'Mill Lane drawings', 'author' => 'user-dev'],
        ['key' => 'zip-survey-data', 'id' => 1025, 'source' => '/fixture/media/survey-data.zip', 'date' => '2017-03-13 14:10:00', 'title' => 'Elm Street levels', 'author' => 'user-dev'],
        ['key' => 'pdf-capability', 'id' => 1026, 'source' => '/fixture/media/capability-statement.pdf', 'date' => '2017-05-15 14:00:00', 'title' => 'Capability statement', 'author' => 'user-dev'],
        ['key' => 'pdf-tender-notes', 'id' => 1027, 'source' => '/fixture/media/tender-notes.pdf', 'date' => '2017-06-05 14:00:00', 'title' => 'Tender notes', 'slug' => 'tender-notes', 'author' => 'user-dev', 'attached' => 'page-tender-notes'],
        ['key' => 'img-head-office', 'id' => 1028, 'source' => '/fixture/media/head-office.jpg', 'date' => '2017-05-15 14:10:00', 'title' => 'IMG_2207', 'author' => 'user-dev', 'alt' => ''],
    ],

    'posts' => [
        [
            'key' => 'post-pipe-capacity', 'id' => 1001, 'type' => 'post', 'date' => '2017-03-20 10:00:00', 'author' => 'user-tom',
            'title' => 'How much water fits down a pipe', 'slug' => 'how-much-water-fits-down-a-pipe',
            'excerpt' => 'The four sizes we get asked about, at two slopes, running full.',
            'terms' => ['category' => ['cat-drainage'], 'post_tag' => ['tag-drainage', 'tag-surveys']],
            'body' => <<<'HTML'
We get asked this every month, so here is the table from the office wall.

<table class="MsoTableGrid" style="border-collapse: collapse; border: none; mso-border-alt: solid windowtext .5pt;" border="1" cellspacing="0" cellpadding="0">
<tbody>
<tr style="mso-yfti-irow: 0;">
<td style="width: 120.5pt;" rowspan="2"><strong>Pipe</strong></td>
<td style="width: 241.0pt; text-align: center;" colspan="2"><strong>Flow, running full (litres a second)</strong></td>
</tr>
<tr style="mso-yfti-irow: 1;">
<td><strong>Slope 1 in 200</strong></td>
<td><strong>Slope 1 in 100</strong></td>
</tr>
<tr><td>225 mm</td><td>32</td><td>45</td></tr>
<tr><td>300 mm</td><td>68</td><td>97</td></tr>
<tr><td>450 mm</td><td>202</td><td>285</td></tr>
<tr><td>600 mm</td><td>434</td><td>614</td></tr>
<tr><td style="background: #F2F2F2;" colspan="3"><p class="MsoNormal"><span style="font-size: 9.0pt; font-family: 'Calibri',sans-serif;">Manning, <em>n</em> = 0.013. A clean pipe. Yours is not.</span></p></td></tr>
</tbody>
</table>

Look at what doubling the slope does, and then at what the next size up does. Buy the bigger pipe.
HTML,
        ],
        [
            'key' => 'post-office-news-spring', 'id' => 1002, 'type' => 'post', 'date' => '2017-04-03 15:00:00', 'author' => 'user-dev',
            'title' => 'Office news', 'slug' => 'office-news',
            'terms' => ['category' => ['cat-news'], 'post_tag' => ['tag-office', 'tag-forms']],
            'body' => <<<'HTML'
Three things.

<ol>
	<li>The new <a href="http://spallravel.example{{path:doc-fee-proposal}}">fee proposal template</a> is up. Please stop using the old one.</li>
	<li>So is the <a href="http://spallravel.example{{path:doc-site-induction}}">site induction form</a>.</li>
	<li>The kettle is not a planning matter.</li>
</ol>
HTML,
        ],
        [
            'key' => 'post-office-news-autumn', 'id' => 1003, 'type' => 'post', 'date' => '2017-10-02 15:00:00', 'author' => 'user-dev',
            'title' => 'Office news', 'slug' => 'office-news-2',
            'terms' => ['category' => ['cat-news'], 'post_tag' => ['tag-office']],
            'body' => <<<'HTML'
We have taken the rest of the second floor. The plotter has its own room, and is quieter in it.

The door code has changed. It is not going on the website.
HTML,
        ],
        [
            'key' => 'post-mill-lane', 'id' => 1004, 'type' => 'post', 'date' => '2017-09-11 15:00:00', 'author' => 'user-dev',
            'title' => 'Mill Lane car park: drawings', 'slug' => 'mill-lane-car-park-drawings',
            'terms' => ['category' => ['cat-uncategorized'], 'post_tag' => ['tag-drainage']],
            'body' => <<<'HTML'
The drawings for the car park are ready. There are 48 spaces, two of them wide enough for the minibus.

<a href="http://spallravel.example{{path:pdf-site-plan-september}}">Site plan (PDF)</a>
<a href="http://spallravel.example{{path:zip-drawing-pack}}">All sheets (zip)</a>

The earlier <a href="http://spallravel.example{{path:pdf-site-plan-march}}">site plan</a> is for Elm Street. Please check which one you have open.
HTML,
        ],
        [
            'key' => 'post-photo-elsewhere', 'id' => 1005, 'type' => 'post', 'date' => '2017-11-06 15:00:00', 'author' => 'user-dev',
            'title' => 'Fog', 'slug' => 'fog',
            'terms' => ['category' => ['cat-uncategorized']],
            // The picture is on somebody else's site, and always was.
            'body' => <<<'HTML'
The level could not see the staff, and the staff could not see the level.

<img src="https://photos.example.net/weather/fog-0117.jpg" alt="Fog over a car park" width="640" height="427" />

We went home. Survey tomorrow.
HTML,
        ],
        [
            'key' => 'post-long-title', 'id' => 1006, 'type' => 'post', 'date' => '2017-06-19 15:00:00', 'author' => 'user-dev',
            'title' => 'Please read this before you come to site, before you park, and before you ask Tom where the drawings are, because the answer is that they are in the van and the van is in Mill Lane',
            'slug' => 'please-read-this-before-you-come-to-site',
            'terms' => ['category' => ['cat-news'], 'post_tag' => ['tag-office']],
            'body' => <<<'HTML'
The title covers it.

If you have read this far: boots, hat, and vest. The <a href="/downloads/">downloads page</a> has the form.
HTML,
        ],

        /* PAGES */
        /* PAGES */
        /* PAGES */

        [
            'key' => 'page-downloads', 'id' => 1010, 'type' => 'page', 'date' => '2017-04-03 14:30:00', 'author' => 'user-dev', 'order' => 40, 'template' => 'page-wide.php',
            'title' => 'Downloads', 'slug' => 'downloads',
            'body' => <<<'HTML'
<h2>For clients</h2>
<a href="http://spallravel.example{{path:pdf-capability}}">Capability statement (PDF)</a>

<h2>For the office</h2>
<a href="http://spallravel.example{{path:doc-fee-proposal}}">Fee proposal template (Word)</a>
<a href="http://spallravel.example{{path:doc-site-induction}}">Site induction form (Word)</a>
<a href="http://spallravel.example{{path:zip-survey-data}}">Elm Street levels (zip)</a>
HTML,
        ],
        [
            'key' => 'page-careers', 'id' => 1011, 'type' => 'page', 'date' => '2017-08-07 14:00:00', 'author' => 'user-dev', 'order' => 50,
            'title' => 'Careers', 'slug' => 'careers',
            'body' => <<<'HTML'
We hire about one person a year, and we take our time over it.

If you like being outdoors and do not mind being told you are wrong, write to us from the <a href="/contact/">contact page</a>.
HTML,
        ],
        [
            'key' => 'page-tender-notes', 'id' => 1012, 'type' => 'page', 'status' => 'private', 'date' => '2017-06-05 14:30:00', 'author' => 'user-dev', 'order' => 90,
            'title' => 'Tender notes', 'slug' => 'tender-notes-internal',
            'body' => <<<'HTML'
Not for clients. What we would charge, and what we would settle for: <a href="http://spallravel.example{{path:pdf-tender-notes}}">notes (PDF)</a>.
HTML,
        ],
        [
            'key' => 'page-client-area', 'id' => 1013, 'type' => 'page', 'date' => '2017-06-05 14:40:00', 'author' => 'user-dev', 'order' => 91, 'password' => 'culvert',
            'title' => 'Client area', 'slug' => 'client-area',
            'body' => <<<'HTML'
Drafts for Mill Lane are here until the client has signed them. Please do not pass the password on.
HTML,
        ],
    ],
];
