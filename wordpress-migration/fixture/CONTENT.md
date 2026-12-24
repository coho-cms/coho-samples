# What is on the site, and why

Made by `make content` from [manifest.yaml](manifest.yaml) and the site itself. Change those, not this.

## By pattern

| Pattern | What it is | How WordPress keeps it | Where to look |
|---|---|---|---|
| BODY-01 | Classic bodies | post_content with no \<p\> tags; WordPress adds them on display | `post-hello`, `post-counting-cars`, `page-about` |
| BODY-02 | Block bodies | HTML between \<!-- wp:… --\> comments | `page-home`, `post-new-editor`, `post-from-above`, `post-hiring`, and 6 more |
| BODY-03 | Classic and blocks in one body | Old text left as it was, with blocks added after it | `post-ten-years` |
| BODY-04 | Core shortcodes and embeds | [gallery], [caption], [embed], or an address alone on a line | `post-counting-cars`, `post-lock-visit`, `post-signal-video`, `img-dam`, and 2 more |
| BODY-05 | The theme's own shortcodes | [spall_quote] in the text; its code is in the theme | `post-clay-pipe`, `post-frost-heave`, `post-gully-pot`, `block-safety-notice` |
| BODY-06 | Reused blocks | A wp_block post, and its number wherever it is used | `block-safety-notice`, `page-services`, `page-traffic`, `page-structures`, and 10 more |
| BODY-07 | Blocks that build themselves | Settings in a comment, and no HTML | `page-home`, `page-notes`, `page-notes-de` |
| BODY-08 | Tables from Word | HTML with merged cells and Word's styles | `post-pipe-capacity`, `post-cabinet` |
| BODY-09 | More | \<!--more--\> and \<!--nextpage--\> | `post-counting-cars`, `post-frost-heave` |
| BODY-10 | Elementor pages | JSON in the _elementor_data meta row; the body is a flattened copy | `page-campaign-flooding`, `page-campaign-junctions`, `page-campaign-brochure` |
| TYPE-01 | Custom post types | wp_posts, with another post_type; registered in the theme | `project-elm-street-culvert`, `project-harrow-road-signals`, `project-river-road-outfall`, `project-chapel-hill-wall`, and 6 more |
| TYPE-02 | Pages under pages | post_parent and menu_order | `page-history`, `page-services`, `page-traffic`, `page-structures`, and 6 more |
| TYPE-03 | Formats, sticky posts, and templates | A term, an option, and a file name in meta | `post-lock-visit`, `post-signal-video`, `post-aside`, `page-downloads`, and 1 more |
| ACF-01 | Plain values | A string in wp_postmeta, and a partner row with the field's key | `project-elm-street-culvert`, `project-weir-street-roundabout`, `project-mill-lane-car-park`, `project-canal-footbridge`, and 3 more |
| ACF-02 | Repeaters | A count, then milestones_0_date and so on | `project-elm-street-culvert`, `project-weir-street-roundabout`, `project-harrow-road-signals`, `project-river-road-outfall`, and 4 more |
| ACF-03 | Relationships | A serialized list of post numbers, as strings | `project-elm-street-culvert`, `project-weir-street-roundabout`, `project-station-square` |
| ACF-04 | Images, files, and galleries | One attachment number, or a serialized list | `img-signal-cabinet`, `img-survey-van`, `img-outfall`, `img-campaign-hero`, and 4 more |
| ACF-05 | Flexible content | A serialized list of layout names, then a row per value | `project-elm-street-culvert`, `project-weir-street-roundabout` |
| ACF-06 | Groups and clones | Rows under a prefix | `office-head`, `office-yard`, `office-leipzig`, `office-leipzig-de` |
| ACF-07 | Options pages | options_… rows in wp_options | `site-settings-page` |
| ACF-08 | Fields inside a block | JSON in the block's comment, and not in meta | `page-home` |
| ACF-09 | Values with no field | Meta rows whose field was deleted | `project-elm-street-culvert`, `project-weir-street-roundabout`, `project-mill-lane-car-park`, `project-canal-footbridge`, and 5 more |
| ACF-10 | Repeaters in repeaters | phases_0_tasks_1_deliverables_0_name | `project-elm-street-culvert` |
| TAX-01 | Tags and categories | wp_terms, with near-duplicates | `post-retaining-walls`, `post-office-news-spring`, `post-office-news-autumn`, `post-long-title`, and 24 more |
| TAX-02 | Categories under categories | parent in wp_term_taxonomy | `cat-junctions`, `cat-signals`, `sector-transport`, `sector-water`, and 4 more |
| TAX-03 | A taxonomy that is a status | Three terms, one per project | `project-harrow-road-signals`, `project-river-road-outfall`, `project-chapel-hill-wall`, `project-school-crossing`, and 4 more |
| TAX-04 | Fields on a term | wp_termmeta, with partner rows | `icon-traffic`, `icon-drainage`, `icon-structures`, `sector-transport`, and 2 more |
| USER-01 | Authors who are logins | post_author is a row in wp_users | `user-dev`, `user-marguerite`, `user-priya`, `user-tom`, and 5 more |
| MEDIA-01 | Sizes in the text | photo-300x200.jpg in a body | `post-ten-years`, `post-gully-pot`, `img-junction-sketch`, `img-tally-sheet`, and 24 more |
| MEDIA-02 | One name for two files | 2017/03/site-plan.pdf and 2017/09/site-plan.pdf | `post-mill-lane`, `pdf-site-plan-march`, `pdf-site-plan-september` |
| MEDIA-03 | Two texts for one image | Alt text on the file, and another in the post | `post-ten-years`, `post-counting-cars`, `img-junction-sketch`, `img-frost-heave`, and 2 more |
| MEDIA-04 | Files Coho does not store | Word documents and zips in the library | `post-office-news-spring`, `post-office-news-autumn`, `post-mill-lane`, `page-downloads`, and 4 more |
| MEDIA-05 | Private, lost, and borrowed files | A file on a private page, one gone from the disk, one on another site | `post-council-said`, `img-lost`, `post-photo-elsewhere`, `pdf-tender-notes` |
| NAV-01 | Menus | nav_menu_item posts, with the target in meta | `menu-main`, `nav-main-home`, `nav-main-about`, `nav-main-history`, and 26 more |
| NAV-02 | Widgets | Serialized options | `site-widgets` |
| SEO-01 | Titles and descriptions | Yoast's rows in wp_postmeta | `post-frost-heave`, `page-drainage`, `post-seven-reasons`, `post-elm-street`, and 2 more |
| SEO-02 | Title templates | %%title%% %%sep%% %%sitename%% in an option | `post-clay-pipe`, `site-title-templates` |
| SEO-03 | Canonical, noindex, and social images | More of Yoast's rows, on a few items | `page-campaign-flooding`, `page-campaign-brochure`, `post-seven-reasons` |
| URL-01 | Permalinks | Worked out from a setting, the date, and the slug | `page-services`, `page-traffic`, `page-structures`, `page-junction-design`, and 4 more |
| URL-02 | Links between pages | Whole addresses: http, www, staging, or ?p=106 | `post-hello`, `post-clay-pipe`, `post-retaining-walls`, `page-careers`, and 3 more |
| URL-03 | Redirects | The plugin's own table, and _wp_old_slug | `post-ten-years`, `team-anja-vogt-de`, `site-redirects` |
| I18N-01 | Translations | A separate post per language, linked by a term | `page-home-de`, `page-about-de`, `page-services-de`, `page-traffic-de`, and 22 more |
| I18N-02 | Translations that differ | Another slug, date, or image per language | `page-careers-de`, `team-anja-vogt-de`, `office-leipzig-de`, `post-leipzig-opens-de`, and 3 more |
| I18N-03 | Only in German | A post with no translation | `post-linde`, `post-meter` |
| STATE-01 | Draft, pending, and scheduled | post_status | `page-structures-de`, `draft-gullies`, `draft-untitled`, `pending-wall`, and 3 more |
| STATE-02 | Private and password-protected | A status, and a post_password | `page-tender-notes`, `page-client-area`, `nav-footer-client-area` |
| STATE-03 | Revisions, autosaves, and the trash | More rows in wp_posts | `post-ten-years`, `post-van`, `project-elm-street-culvert`, `project-station-square`, and 1 more |
| STATE-04 | Dates | Local time, and a GMT date that may be zero | `post-clocks`, `draft-gullies`, `draft-untitled` |
| APP-01 | Comments | wp_comments | `comment-worn-verge`, `comment-worn-verge-reply`, `comment-worn-verge-again`, `comment-flask`, and 10 more |
| APP-02 | Forms | A post, named by a shortcode | `form-contact`, `page-contact`, `page-campaign-brochure`, `page-contact-de`, and 1 more |
| APP-03 | Shop products | Posts and meta | *phase 3* |
| APP-04 | Shop orders | WooCommerce's own tables | *phase 3* |
| DATA-01 | Broken serialized values | Lengths that a find-and-replace made wrong | `page-about`, `site-theme-options` |
| DATA-02 | Entities and encodings | &amp;amp; in titles, garbled quotation marks, a percent-encoded slug | `post-hello`, `post-osaka`, `post-council-said`, `post-retaining-walls` |

## People

### `user-dev`

“admin”: user, 2014-03-01, number 1. Patterns: USER-01.

Dev Lindqvist, the office manager. The first login, made with the site, and used by anybody who forgot their own.

**Why it is here.** An account called admin that owns half the pages, and wrote few of them.

- Trap `admin-is-not-an-author`, in post_author: should end as **adapted**.

### `user-marguerite`

“Marguerite Spall”: user, 2014-03-01, number 2. Patterns: USER-01.

Marguerite Spall, co-founder. Retired in 2020.

**Why it is here.** Wrote most of 2014 and has no team page, so an author has nothing to match.

- Trap `author-with-no-profile`, in post_author: should end as **adapted**.

### `user-priya`

“Priya Shah”: user, 2014-04-07, number 3. Patterns: USER-01.

Priya Shah, as in the blog samples.

**Why it is here.** A login and a team page that agree.

### `user-tom`

“Tom O.”: user, 2016-09-05, number 4. Patterns: USER-01.

Tom Okafor, who typed his own display name in a hurry.

**Why it is here.** The login says "Tom O." and the team page says "Tom Okafor". Matching on the name fails; the login field on the team page does not.

- Trap `two-names-one-person`, in display_name: should end as **converted**.

### `user-anja`

“Anja Vogt”: user, 2024-01-15, number 5. Patterns: USER-01.

Anja Vogt, who opened the Leipzig office in 2024.

**Why it is here.** She writes in two languages, so the site has two lists of what she wrote, at two addresses.

## 2014: the founders

### `post-hello`

“Hello from Spall & Ravel”: post, publish, 2014-03-03, number 101. Patterns: BODY-01, URL-02, DATA-02.

The first post, written the morning the site went up.

**Why it is here.** The plainest classic body there is, and the firm's name with an entity in it.

- Trap `entity-in-title`, in title: should end as **converted**.

### `post-ten-years`

“Ten years of bad junctions”: post, publish, 2014-03-31, number 102. Patterns: BODY-03, MEDIA-01, MEDIA-03, STATE-03, URL-03.

A list of ten junctions that did not work. Somebody opened it in the new editor in 2020 to add the ending.

**Why it is here.** Classic text and blocks in one body. Each half converts by its own rule.

- Trap `unnamed-block`, in body: should end as **converted**.
- Trap `filename-as-alt-text`, in the image: should end as **reported**.
- Trap `moved-once`, in _wp_old_slug: should end as **adapted**.

### `post-counting-cars`

“Counting cars by hand”: post, publish, 2014-04-14, number 103. Patterns: BODY-01, BODY-04, BODY-09, MEDIA-03.

Priya's first post, on why somebody still sits by the road with a clipboard.

**Why it is here.** A caption with markup in it, and a more tag where an excerpt should be.

- Trap `more-becomes-summary`, in \<!--more-->: should end as **adapted**.

### `post-lock-visit`

“A day out at the lock”: post, publish, 2014-05-19, number 104. Patterns: BODY-04, TYPE-03.

A day out that nobody billed for.

**Why it is here.** The gallery shortcode, which holds numbers and no addresses.

### `post-signal-video`

“Two films worth ten minutes”: post, publish, 2014-06-02, number 105. Patterns: BODY-04, TYPE-03.

What the office watched at lunch. Both films are the players' own demonstration videos.

**Why it is here.** One film in a shortcode, and one as an address alone on a line, which is only a film because WordPress says so.

- Trap `bare-address`, in body: should end as **converted**.

### `post-clay-pipe`

“A word for clay pipe”: post, publish, 2014-06-23, number 106. Patterns: BODY-05, URL-02, SEO-02.

A defense of clay, with Ravel's one recorded opinion.

**Why it is here.** The theme's quotation shortcode, used properly, and a link to the www address.

### `post-frost-heave`

“Frost heave, explained slowly”: post, publish, 2014-12-08, number 107. Patterns: BODY-05, BODY-09, SEO-01.

Marguerite explains ice lenses, over two pages.

**Why it is here.** A page break, which Coho has no use for, and a description well over 160 characters.

- Trap `page-break`, in \<!--nextpage-->: should end as **adapted**.
- Trap `long-description`, in _yoast_wpseo_metadesc: should end as **reported**.

### `post-gully-pot`

“The gully pot does one job”: post, publish, 2014-10-06, number 108. Patterns: BODY-05, MEDIA-01.

Nobody has noticed that the quotation has never worked.

**Why it is here.** The closing tag is spelled wrong, so readers have seen the brackets for twelve years.

- Trap `mistyped-shortcode`, in [/spall_qoute]: should end as **reported**.

### `post-clocks`

“The clocks went back, and so did the signals”: post, publish, 2014-11-02, number 109. Patterns: STATE-04.

Priya, at a junction, at half past one in the morning, twice.

**Why it is here.** The local time happened twice that night. Only the GMT date says which.

- Trap `hour-that-happened-twice`, in post_date: should end as **converted**.

### `post-osaka`

“大阪の歩道橋: the footbridges of Osaka”: post, publish, 2015-05-11, number 110. Patterns: DATA-02.

Marguerite's holiday.

**Why it is here.** A Japanese slug, which WordPress stores percent-encoded and Coho does not take.

- Trap `slug-to-rebuild`, in post_name: should end as **adapted**.

### `post-council-said`

“What the council said”: post, publish, 2014-07-21, number 111. Patterns: DATA-02, MEDIA-05.

The wall that was nobody's. The site changed hosts in 2016, and the quotation marks did not survive.

**Why it is here.** Text saved in one encoding and read in another, and a picture that is gone from the disk.

- Trap `garbled-quotation-marks`, in body: should end as **adapted**.
- Trap `lost-picture`, in the image: should end as **reported**.

### `post-aside`

post, publish, 2014-08-04, number 112. Patterns: TYPE-03.

One line, about a survey nail.

**Why it is here.** A post with no title. Coho needs a name for every entry.

- Trap `no-title`, in title: should end as **adapted**.

### `post-retaining-walls`

“Retaining walls – a short defence”: post, publish, 2015-02-09, number 113. Patterns: URL-02, TAX-01, DATA-02.

In defense of walls.

**Why it is here.** Links by number and to the staging site, six tags where the samples allow five, until two of the six turn out to be one, and a slug that a page and a tag have too.

- Trap `link-by-number`, in ?p=106: should end as **converted**.
- Trap `link-to-staging`, in body: should end as **converted**.
- Trap `six-tags`, in tags: should end as **adapted**.
- Trap `slug-taken`, in retaining-walls: should end as **adapted**.

### `page-about`

“About us”: page, publish, 2014-03-03, number 120. Patterns: BODY-01, DATA-01.

Half of it is from 2014, and somebody changed "two people" to "twelve".

**Why it is here.** A sidebar link in a serialized value that no longer opens.

- Trap `broken-lengths`, in spall_sidebar_link: should end as **reported**.

### `page-history`

“Our history”: page, publish, 2014-03-03, number 121. Patterns: TYPE-02.

A room over a bakery.

**Why it is here.** A page under a page.

### `img-junction-sketch`

“junction-sketch”: attachment, inherit, 2014-03-03, number 140. Patterns: MEDIA-01, MEDIA-03.

Straight from the camera, with the camera's name for it.

**Why it is here.** The alt text on the file is a file name, and the alt text in the post is a description.

- Trap `camera-name-as-alt-text`, in alt: should end as **reported**.

### `img-tally-sheet` and 4 more

attachment, inherit, 2014-04-14. Patterns: MEDIA-01.

Also `img-lock-gates`, `img-clay-pipe`, `img-gully-pot`, `img-footbridge`.

Marguerite's scans of the office sketchbook.

**Why it is here.** Ordinary pictures, each with the sizes WordPress made from it.

### `img-dam` and 1 more

attachment, inherit, 2014-05-19. Patterns: MEDIA-01, BODY-04.

Also `img-canal-lock`.

Large drawings, uploaded as they came.

**Why it is here.** Over a megabyte each, and used in a gallery.

### `img-frost-heave`

“Frost heave”: attachment, inherit, 2014-12-08, number 146. Patterns: MEDIA-03.

Uploaded in a hurry.

**Why it is here.** No alt text anywhere.

- Trap `no-alt-text`, in alt: should end as **reported**.

### `img-retaining-wall`

“Retaining walls”: attachment, inherit, 2015-02-09, number 148. Patterns: MEDIA-01.

The wall, in section.

**Why it is here.** It asked for the slug retaining-walls, and WordPress gave the slug to the post.

### `img-lost`

“Site visit, July”: attachment, inherit, 2014-07-21, number 150. Patterns: MEDIA-05.

The photograph that proved there was a wall.

**Why it is here.** In the library, and not on the disk.

- Trap `file-not-on-disk`, in the file: should end as **reported**.

## 2017: the office manager

### `post-pipe-capacity`

“How much water fits down a pipe”: post, publish, 2017-03-20, number 1001. Patterns: BODY-08.

The table from the office wall, pasted out of Word.

**Why it is here.** Merged cells and Word's styles. Markdown has no merged cells.

- Trap `merged-cells`, in the table: should end as **adapted**.

### `post-office-news-spring` and 1 more

post, publish, 2017-04-03. Patterns: MEDIA-04, TAX-01.

Also `post-office-news-autumn`.

Two posts, six months apart, with one title between them.

**Why it is here.** Coho keeps names unique within a type, so both cannot be called "Office news".

- Trap `title-used-twice`, in title: should end as **adapted**.

### `post-mill-lane`

“Mill Lane car park: drawings”: post, publish, 2017-09-11, number 1004. Patterns: MEDIA-02, MEDIA-04.

Dev files the drawings on the blog.

**Why it is here.** Links to both of the files called site-plan.pdf, and to a zip.

### `post-photo-elsewhere`

“Fog”: post, publish, 2017-11-06, number 1005. Patterns: MEDIA-05.

Fog.

**Why it is here.** The picture belongs to another site, and could go at any time.

- Trap `borrowed-picture`, in the image: should end as **reported**.

### `post-long-title`

“Please read this before you come to site, before you park, and before you ask Tom where the drawings are, because the answer is that they are in the van and the van is in Mill Lane”: post, publish, 2017-06-19, number 1006. Patterns: TAX-01.

Dev puts the whole message in the title, so that it is read.

**Why it is here.** The samples allow a title 140 characters. This one is longer.

- Trap `title-too-long`, in title: should end as **reported**.

### `page-downloads`

“Downloads”: page, publish, 2017-04-03, number 1010. Patterns: MEDIA-04, TYPE-03.

The firm's filing cabinet.

**Why it is here.** Two Word documents and a zip, which Coho does not store, on a page with a template of its own.

- Trap `files-with-no-home`, in body: should end as **reported**.

### `page-careers`

“Careers”: page, publish, 2017-08-07, number 1011. Patterns: URL-02.

About one person a year.

**Why it is here.** A link that is already a path from the root, and needs nothing.

### `page-tender-notes`

“Tender notes”: page, private, 2017-06-05, number 1012. Patterns: STATE-02.

What the firm would settle for.

**Why it is here.** Private. It must not reach Coho, and neither must the file on it.

- Trap `private-page`, in the page: should end as **reported**.

### `page-client-area`

“Client area”: page, publish, 2017-06-05, number 1013. Patterns: STATE-02.

One password, given to every client since 2017.

**Why it is here.** Its status is publish, so a query for published pages finds it.

- Trap `password-page-looks-public`, in post_status: should end as **reported**.

### `pdf-site-plan-march` and 1 more

attachment, inherit, 2017-03-13. Patterns: MEDIA-02.

Also `pdf-site-plan-september`.

Two drawings, both saved as site-plan.pdf.

**Why it is here.** The folder is all that tells them apart.

- Trap `one-name-two-files`, in the file name: should end as **adapted**.

### `doc-fee-proposal` and 3 more

attachment, inherit, 2017-04-03. Patterns: MEDIA-04.

Also `doc-site-induction`, `zip-drawing-pack`, `zip-survey-data`.

The office's own files.

**Why it is here.** Coho takes images, PDFs, audio, and video.

- Trap `type-not-stored`, in the file: should end as **reported**.

### `pdf-capability`

“Capability statement”: attachment, inherit, 2017-05-15, number 1026. Patterns: MEDIA-01.

One page, which is about right.

**Why it is here.** A PDF with nothing wrong with it.

### `pdf-tender-notes`

“Tender notes”: attachment, inherit, 2017-06-05, number 1027. Patterns: MEDIA-05.

Attached to the private page, by somebody who took "private" to cover it.

**Why it is here.** The page is private and the file is not. Anybody with the address can read it today.

- Trap `private-file`, in the file: should end as **excluded**.

### `img-head-office`

“IMG_2207”: attachment, inherit, 2017-05-15, number 1028. Patterns: MEDIA-03.

IMG_2207.

**Why it is here.** A title from the camera, and no alt text.

## 2019: the block editor

### `block-safety-notice`

“Safety notice”: wp_block, publish, 2019-02-11, number 2001. Patterns: BODY-06, BODY-05.

Written once, after somebody turned up to site in sandals.

**Why it is here.** Twelve pages show it. It has a shortcode inside it too, for the phone number.

- Trap `shortcode-in-a-reused-block`, in [spall_phone]: should end as **adapted**.

### `form-contact`

“Enquiry”: wpcf7_contact_form, publish, 2019-03-04, number 2002. Patterns: APP-02.

Which road, and what is it doing.

**Why it is here.** A form is a post, and two pages name it by number.

- Trap `form`, in the form: should end as **adapted**.

### `page-home`

“Home”: page, publish, 2019-02-11, number 2010. Patterns: BODY-07, ACF-08, BODY-02.

Rebuilt in 2019, with a call to action added by the developer in 2023.

**Why it is here.** Two lists that build themselves, one of them by a category's number, and a block with custom fields inside.

- Trap `list-is-settings`, in wp:latest-posts: should end as **converted**.
- Trap `category-by-number`, in wp:query: should end as **converted**.

### `page-notes`

“Field notes”: page, publish, 2019-02-11, number 2011. Patterns: BODY-07.

The posts page.

**Why it is here.** It has a body, and WordPress has never shown it.

- Trap `body-nobody-sees`, in body: should end as **excluded**.

### `page-services`

“Services”: page, publish, 2019-02-18, number 2020. Patterns: TYPE-02, BODY-06, URL-01.

The top of the services pages.

**Why it is here.** The root of the tree, so its address is its own slug, and nothing has to change.

### `page-traffic` and 6 more

page, publish, 2019-02-18. Patterns: TYPE-02, BODY-06, URL-01.

Also `page-structures`, `page-junction-design`, `page-signal-timing`, `page-culverts`, `page-sustainable-drainage`, `page-retaining-walls`.

The services pages, three levels of them, rewritten in one week in February.

**Why it is here.** The tree is in the addresses. Every page ends with the safety notice, and several share a slug with a category, a tag, or a sector.

- Trap `slug-in-use-elsewhere`, in post_name: should end as **adapted**.

### `page-drainage`

“Drainage”: page, publish, 2019-02-18, number 2022. Patterns: TYPE-02, BODY-06, SEO-01, MEDIA-03.

The page the agency wrote a title for.

**Why it is here.** A search description over 160 characters.

- Trap `description-too-long`, in _yoast_wpseo_metadesc: should end as **reported**.

### `page-site-visits` and 1 more

page, publish, 2019-03-04. Patterns: BODY-06.

Also `page-working-with-us`.

What clients ask on the phone, written down.

**Why it is here.** Two more places for the safety notice.

### `page-contact`

“Contact”: page, publish, 2019-03-04, number 2031. Patterns: APP-02, BODY-06.

A person reads it.

**Why it is here.** A form in a shortcode, in a block.

- Trap `form-shortcode`, in [contact-form-7]: should end as **adapted**.

### `post-new-editor`

“The website has moved the furniture”: post, publish, 2019-02-11, number 2101. Patterns: BODY-02.

Dev, on the first morning of the block editor.

**Why it is here.** Two paragraphs, and nothing else. The easy case.

### `post-from-above`

“Three places from above”: post, publish, 2019-05-13, number 2102. Patterns: BODY-02, MEDIA-01.

Priya finds the gallery block.

**Why it is here.** A gallery of image blocks, which is not how the shortcode kept it.

### `post-film-again`

“That film again”: post, publish, 2019-07-08, number 2103. Patterns: BODY-04, URL-02.

The same film, five years later.

**Why it is here.** The same address as the 2014 post, as a block.

### `post-hiring`

“We are looking for a drainage engineer”: post, publish, 2019-08-05, number 2104. Patterns: TYPE-03, BODY-02.

Stuck to the top of the blog in 2019. The post was filled in 2019.

**Why it is here.** Sticky, and a button that has to become a link or a component.

### `post-cabinet`

“What is in the gray cabinet”: post, publish, 2019-09-02, number 2105. Patterns: BODY-02, BODY-08.

What is in the gray cabinet.

**Why it is here.** A pull quote, and a table simple enough for Markdown.

### `post-van`

“In praise of the van”: post, publish, 2019-10-14, number 2106. Patterns: BODY-02, STATE-03.

Tom, on the van.

**Why it is here.** A picture beside text, and a block of raw HTML.

- Trap `raw-html`, in wp:html: should end as **adapted**.

### `img-interchange` and 2 more

attachment, inherit, 2019-05-13. Patterns: MEDIA-01.

Also `img-river-town`, `img-treatment-plant`.

Three large drawings.

**Why it is here.** Used at full size in one place, and at a made size in another.

### `img-signal-cabinet` and 2 more

attachment, inherit, 2019-09-02. Patterns: MEDIA-01, ACF-04.

Also `img-survey-van`, `img-outfall`.

From the office sketchbook.

**Why it is here.** Used in a body, as a featured image, and in a custom field.

## 2021: the agency

### `page-campaign-flooding`

“Is your road flooding?”: page, publish, 2021-04-12, number 3001. Patterns: BODY-10, SEO-03.

The agency's first page, and the only one anybody remembers.

**Why it is here.** A hero, three boxes, and a list of questions, all in JSON.

- Trap `body-is-a-copy`, in post_content: should end as **adapted**.

### `page-campaign-junctions`

“Fix the junction, not the drivers”: page, publish, 2021-06-07, number 3002. Patterns: BODY-10.

Fix the junction, not the drivers.

**Why it is here.** Two columns and a testimonial.

### `page-campaign-brochure`

“Get the brochure”: page, publish, 2021-09-13, number 3003. Patterns: BODY-10, APP-02, SEO-03.

Offer ends when the firm runs out of brochures. It has not.

**Why it is here.** A form's shortcode inside a widget, and raw HTML with its own colors.

- Trap `shortcode-in-a-widget`, in _elementor_data: should end as **adapted**.

### `post-seven-reasons`

“7 reasons your business needs a drainage partner”: post, publish, 2021-05-03, number 3010. Patterns: SEO-01, SEO-03.

The agency wrote seven reasons. The firm published one.

**Why it is here.** A search title of 83 characters, and a canonical address that is another page.

- Trap `title-over-60`, in _yoast_wpseo_title: should end as **reported**.

### `img-campaign-hero`

“hero-final-v3-USE-THIS-ONE”: attachment, inherit, 2021-04-12, number 3020. Patterns: MEDIA-01, ACF-04.

hero-final-v3-USE-THIS-ONE.

**Why it is here.** Used by Elementor, by Yoast, as a featured image, and in a project's gallery.

## 2023: the portfolio

### `project-elm-street-culvert`

“Elm Street culvert”: project, publish, 2023-03-06, number 4020. Patterns: TYPE-01, ACF-01, ACF-02, ACF-03, ACF-04, ACF-05, ACF-09, ACF-10, STATE-03.

The culvert found under Elm Street became a project of its own. Entered by the developer who built the portfolio, to try every field.

**Why it is here.** Every kind of custom field on one post. If only one item is migrated by hand, make it this one.

- Trap `relationship-to-the-trash`, in related_projects[1]: should end as **reported**.
- Trap `layout-meta-is-not-a-field`, in _sections_layout_meta: should end as **excluded**.
- Trap `abandoned-value`, in old_budget: should end as **excluded**.
- Trap `zip-in-a-file-field`, in phases_0_tasks_0_deliverables_0_file: should end as **reported**.

### `project-weir-street-roundabout`

“Weir Street roundabout”: project, publish, 2023-03-13, number 4021. Patterns: ACF-01, ACF-02, ACF-03, ACF-05, ACF-09.

A crossroads that wanted to be a roundabout.

**Why it is here.** Four related projects where the samples allow three, a value with cents, and a file that is also in the samples.

- Trap `four-related`, in related_projects: should end as **reported**.

### `project-mill-lane-car-park`

“Mill Lane car park”: project, publish, 2023-04-03, number 4024. Patterns: ACF-01, ACF-09.

Done at cost, for a neighbor.

**Why it is here.** Its contract value is "0", which is a value.

- Trap `zero-is-not-empty`, in contract_value: should end as **converted**.

### `project-canal-footbridge`

“Canal footbridge”: project, publish, 2023-05-02, number 4027. Patterns: ACF-01, ACF-09.

Not started.

**Why it is here.** Its contract value is empty, which is not zero, and it has no dates.

- Trap `empty-is-not-zero`, in contract_value: should end as **converted**.

### `project-harrow-road-signals` and 4 more

project, publish, 2023-03-20. Patterns: TYPE-01, ACF-02, ACF-09, TAX-03.

Also `project-river-road-outfall`, `project-chapel-hill-wall`, `project-school-crossing`, `project-bakery-drain`.

The rest of the portfolio, entered in one spring.

**Why it is here.** Ordinary projects, each with most of the fields and one that was abandoned.

### `project-county-gullies`

“Every gully in the county”: project, publish, 2023-11-06, number 4029. Patterns: TYPE-01, ACF-02.

They are still counting.

**Why it is here.** The only project with nothing abandoned on it, since it came after the field went.

### `project-station-square`

“Station Square”: project, trash, 2023-04-24, number 4030. Patterns: STATE-03, ACF-03.

The one they did not win.

**Why it is here.** In the trash, and still named by another project and by the footer menu.

- Trap `in-the-trash`, in the project: should end as **excluded**.

### `team-priya-shah` and 1 more

team_member, publish, 2023-02-13. Patterns: TYPE-01, ACF-01, USER-01.

Also `team-ines-moreau`.

Priya has a login. Inès does not, and has never needed one.

**Why it is here.** A team member may have no login, as an author may have no team page.

### `team-tom-okafor`

“Tom Okafor”: team_member, publish, 2023-02-13, number 4002. Patterns: USER-01, ACF-01.

Tom, with his whole name.

**Why it is here.** The other half of "Tom O.".

### `office-head`

“Head office”: office, publish, 2023-02-20, number 4010. Patterns: ACF-06.

The bell sticks.

**Why it is here.** An address as a group of fields.

### `office-yard`

“The yard”: office, publish, 2023-02-20, number 4011. Patterns: ACF-06.

Where the van lives.

**Why it is here.** A second address, made by cloning the first field. Its partner rows name the first field, not the clone.

- Trap `clone-has-the-first-key`, in _postal_address_city: should end as **converted**.

### `img-priya` and 4 more

attachment, inherit, 2023-02-13. Patterns: MEDIA-01.

Also `img-tom`, `img-ines`, `img-anja`, `img-leipzig-office`.

Portraits, of a sort, and an office.

**Why it is here.** One featured image each.

### `img-culvert`

“Culvert”: attachment, inherit, 2023-03-06, number 4046. Patterns: MEDIA-01, ACF-04.

The culvert, as the blog samples show it.

**Why it is here.** The same file the samples upload, so the two can be compared.

### `img-roundabout` and 1 more

attachment, inherit, 2023-03-13. Patterns: MEDIA-01, ACF-04.

Also `pdf-roundabout`.

The roundabout, and how it works.

**Why it is here.** Also in the blog samples.

### `icon-traffic` and 2 more

attachment, inherit, 2023-02-06. Patterns: TAX-04.

Also `icon-drainage`, `icon-structures`.

One for each kind of work.

**Why it is here.** Used only from a term's custom field, so a search of the posts finds no use for them.

- Trap `looks-unused`, in the file: should end as **converted**.

## 2024: Leipzig

### `team-anja-vogt`

“Anja Vogt”: team_member, publish, 2024-01-15, number 5001. Patterns: TYPE-01, USER-01.

Two desks and a theodolite.

**Why it is here.** A team member who writes under her own login.

### `office-leipzig`

“Leipzig”: office, publish, 2024-01-15, number 5002. Patterns: ACF-06.

The elevator is under review.

**Why it is here.** An address with a letter that is not in English.

### `post-leipzig-opens`

“We have an office in Leipzig”: post, publish, 2024-02-05, number 5010. Patterns: URL-02, BODY-02.

The drains are excellent.

**Why it is here.** Links to a custom post type's own address.

### `page-home-de` and 5 more

page, publish, 2024-02-19. Patterns: I18N-01.

Also `page-about-de`, `page-services-de`, `page-traffic-de`, `page-drainage-de`, `page-culverts-de`.

The pages people in Leipzig ask about. She did nine of the site's pages, and then there was work to do.

**Why it is here.** A post for each language, with its own slug under a parent of its own. A reader needs one page in two languages, and not two pages.

- Trap `two-pages-or-one`, in the translation: should end as **adapted**.

### `page-notes-de`

“Notizen”: page, publish, 2024-02-19, number 5102. Patterns: I18N-01, BODY-07.

“Hier steht unser Blog.” Nobody has ever seen it.

**Why it is here.** The posts page in German. Only its English number is in the settings, so its body looks like one that is shown.

### `page-contact-de`

“Kontakt”: page, publish, 2024-02-19, number 5108. Patterns: I18N-01, APP-02.

Ein Mensch liest es.

**Why it is here.** The same page with another form on it.

### `form-contact-de`

“Anfrage”: wpcf7_contact_form, publish, 2024-02-19, number 5152. Patterns: APP-02, I18N-01.

The same four questions, in German.

**Why it is here.** Polylang does not know about forms, so nothing says that this one translates the other. The names of the fields do.

- Trap `form-with-no-language`, in the translation: should end as **adapted**.

### `page-careers-de`

“Stellen”: page, publish, 2024-03-04, number 5109. Patterns: I18N-01, I18N-02.

There is a free desk in Leipzig, with a view of another office.

**Why it is here.** It has a part that the English page does not, and that part must not show up in English.

- Trap `part-in-one-language`, in sections: should end as **adapted**.

### `page-structures-de`

“Bauwerke”: page, draft, 2024-03-04, number 5110. Patterns: I18N-01, STATE-01.

Begun in March 2024. It still says TODO.

**Why it is here.** A draft that translates a page that is out. Half a translation must not reach the page.

- Trap `half-a-translation`, in post_status: should end as **reported**.

### `block-safety-notice-de`

“Sicherheitshinweis”: wp_block, publish, 2024-02-19, number 5151. Patterns: I18N-01, BODY-06.

Stiefel, Helm und Weste.

**Why it is here.** A reused block has translations too, and the German pages use the German one.

### `team-anja-vogt-de`

“Anja Vogt”: team_member, publish, 2024-02-19, number 5120. Patterns: I18N-01, I18N-02, URL-03.

The same person, twice.

**Why it is here.** Her name is the same in both, so WordPress put a number on the second slug. Joined, she needs no number, and the address must stay as it was.

### `office-leipzig-de`

“Büro Leipzig”: office, publish, 2024-02-19, number 5121. Patterns: I18N-02, ACF-06.

Büro Leipzig. Der Aufzug wird geprüft.

**Why it is here.** The country in its address is a word, and was translated. An address has no language.

- Trap `translated-country`, in address.country: should end as **reported**.

### `post-leipzig-opens-de`

“Wir haben jetzt ein Büro in Leipzig”: post, publish, 2024-02-01, number 5201. Patterns: I18N-02.

The German one was out four days before the English one.

**Why it is here.** Its own date, picture, and categories, where an entry has one of each.

- Trap `earlier-in-german`, in publishedAt: should end as **adapted**.
- Trap `another-picture`, in image: should end as **reported**.
- Trap `one-more-category`, in categories: should end as **reported**.

### `post-clay-pipe-de`

“Ein gutes Wort für das Tonrohr”: post, publish, 2024-03-11, number 5202. Patterns: I18N-02.

Ten years after Marguerite wrote it, and shorter.

**Why it is here.** Another author, another date, and no tags, because nobody translated the tags.

- Trap `tags-nobody-translated`, in tags: should end as **adapted**.

### `post-frost-heave-de`

“Frosthebung, langsam erklärt”: post, publish, 2024-11-25, number 5203. Patterns: I18N-02.

Filed under drainage this time.

**Why it is here.** A category that the English one does not have, and no picture.

- Trap `another-category`, in categories: should end as **reported**.
- Trap `no-picture-in-german`, in image: should end as **adapted**.

### `post-linde` and 1 more

post, publish, 2024-05-13. Patterns: I18N-03.

Also `post-meter`.

A drain under a lime tree, and an office that measures in feet.

**Why it is here.** Only in German. A site that asks for them in English has to be told that they are not there, and a list must leave them out.

## 2026: before the move

### `post-elm-street`

“What the drainage survey found under Elm Street”: post, publish, 2026-10-01, number 6002. Patterns: BODY-02, STATE-03, SEO-01.

Tom's account of the survey, and the post every blog sample loads.

**Why it is here.** Migrating it must give the same title, summary, body, and date as the entry the samples write by hand. Its autosave holds a note that must never be published.

- Trap `note-in-an-autosave`, in the autosave: should end as **excluded**.

### `post-roundabout`

“Why every roundabout needs a second opinion”: post, publish, 2026-09-15, number 6001. Patterns: BODY-02, SEO-01.

Priya's, and the samples' other post.

**Why it is here.** The second post to compare with the samples.

### `post-civil-works`

“Civil works, from above”: post, publish, 2026-10-20, number 6003. Patterns: BODY-02, SEO-01.

Five drawings, in words.

**Why it is here.** The third. In the samples it is a kind of post of its own.

### `draft-gullies` and 1 more

post, draft, 2026-11-02. Patterns: STATE-01, STATE-04.

Also `draft-untitled`.

Started, and left.

**Why it is here.** No slug and no GMT date. One of them is a third "Office news".

- Trap `draft-has-no-date`, in post_date_gmt: should end as **adapted**.

### `pending-wall` and 1 more

post, pending, 2026-11-16. Patterns: STATE-01.

Also `pending-page-team`.

Waiting for Tom.

**Why it is here.** Finished, and not approved.

### `future-winter` and 1 more

post, future, 2030-12-02. Patterns: STATE-01.

Also `future-notice`.

Written ahead, for once.

**Why it is here.** Scheduled for 2030, so they are always still to come. Coho does not schedule; a branch waits.

- Trap `scheduled`, in post_status: should end as **adapted**.

## Terms

### `cat-uncategorized`

“Uncategorized”: category, number 1. Patterns: TAX-01.

Where a post goes when nobody chooses.

**Why it is here.** A category that means nothing, with real posts in it.

- Trap `category-that-means-nothing`, in the term: should end as **excluded**.

### `cat-field-notes` and 4 more

category. Patterns: TAX-01.

Also `cat-news`, `cat-traffic`, `cat-drainage`, `cat-structures`.

The founders' categories, used as the menu for the first few years.

**Why it is here.** Several have the slug of a page or a tag. One has an entity in its name.

### `cat-junctions` and 1 more

category. Patterns: TAX-02.

Also `cat-signals`.

Priya asked for them.

**Why it is here.** Categories under a category.

### `tag-drainage` and 1 more

post_tag. Patterns: TAX-01.

Also `tag-drainage-again`.

One of these came from an import in 2016, with a space on the end.

**Why it is here.** One idea and two tags. They should become one, and the posts of both should point at it.

- Trap `nearly-the-same`, in name: should end as **adapted**.

### `tag-culverts` and 1 more

post_tag. Patterns: TAX-01.

Also `tag-culvert`.

Tom adds the s. Dev does not.

**Why it is here.** Are these one tag? A program cannot say.

- Trap `perhaps-the-same`, in name: should end as **reported**.

### `tag-traffic` and 9 more

post_tag. Patterns: TAX-01.

Also `tag-surveys`, `tag-winter`, `tag-history`, `tag-retaining-walls`, `tag-office`, `tag-forms`, `tag-hiring`, `tag-project-notes`, `tag-roundabouts`.

The rest of the tags.

**Why it is here.** Traffic, Drainage, and Project notes are the blog samples' own three.

### `tag-safety`

“Safety”: post_tag, number 21. Patterns: TAX-01.

Made with the safety notice, and never used.

**Why it is here.** A tag on nothing.

- Trap `tag-on-nothing`, in the term: should end as **excluded**.

### `sector-transport` and 2 more

sector. Patterns: TAX-04, TAX-02.

Also `sector-water`, `sector-structures`.

The developer's three sectors, with a color and an icon each.

**Why it is here.** Custom fields on a term.

### `sector-junctions` and 2 more

sector. Patterns: TAX-02.

Also `sector-roundabouts`, `sector-culverts`.

And what is under them.

**Why it is here.** The third level, and three more slugs that are taken.

### `stage-planned` and 2 more

project_stage. Patterns: TAX-03.

Also `stage-active`, `stage-complete`.

Three words, which somebody made a taxonomy.

**Why it is here.** A fixed list with one answer is a choice, not a set of entries.

- Trap `status-as-terms`, in the taxonomy: should end as **adapted**.

### `cat-news-de` and 2 more

category. Patterns: TAX-01, I18N-01.

Also `cat-field-notes-de`, `cat-drainage-de`.

The three she needed.

**Why it is here.** Terms are translated like posts, each with its own slug and its own list. The other five have no German.

## Menus

### `menu-main` and 11 more

nav_menu. Patterns: NAV-01.

Also `nav-main-home`, `nav-main-about`, `nav-main-history`, `nav-main-services`, `nav-main-traffic`, `nav-main-drainage`, `nav-main-structures`, `nav-main-projects`, `nav-main-notes`, `nav-main-news`, `nav-main-contact`.

The menu, last changed when the portfolio went in.

**Why it is here.** Items that link to a page, a category, a list of projects, and a plain address, two levels deep. Some have a label of their own.

### `menu-footer` and 3 more

nav_menu. Patterns: NAV-01.

Also `nav-footer-downloads`, `nav-footer-careers`, `nav-footer-visits`.

Whatever did not fit at the top.

**Why it is here.** The second menu.

### `nav-footer-client-area`

nav_menu_item, publish, 2023-06-12, number 6046. Patterns: NAV-01, STATE-02.

So that clients can find it.

**Why it is here.** A link to a page that is not coming.

- Trap `link-to-a-page-left-behind`, in the item: should end as **reported**.

### `nav-footer-brochure`

“Brochure”: nav_menu_item, publish, 2023-06-12, number 6047. Patterns: NAV-01, URL-02.

The 2016 brochure.

**Why it is here.** An address on the www site, for a page that went years ago.

- Trap `dead-link`, in the item: should end as **reported**.

### `nav-footer-station-square`

nav_menu_item, publish, 2023-06-12, number 6048. Patterns: NAV-01.

Added the week before they lost it.

**Why it is here.** It points at a project in the trash. WordPress hides it, so nobody has seen it since.

- Trap `hidden-menu-item`, in the item: should end as **excluded**.

### `menu-main-de` and 9 more

nav_menu. Patterns: NAV-01, I18N-01.

Also `menu-footer-de`, `nav-main-de-home`, `nav-main-de-about`, `nav-main-de-services`, `nav-main-de-traffic`, `nav-main-de-drainage`, `nav-main-de-notes`, `nav-main-de-contact`, `nav-footer-de-careers`.

The same menu, as far as she had got.

**Why it is here.** Polylang keeps a menu for each language and place, in an option of its own. They have to become one menu, where an item is in the languages that its page is in.

### `nav-main-de-leipzig`

nav_menu_item, publish, 2024-02-26, number 6055. Patterns: NAV-01, I18N-02.

Only the German menu says where the German office is.

**Why it is here.** An item in one language's menu, for a page that is in both.

- Trap `item-in-one-menu`, in the item: should end as **reported**.

## Comments

### `comment-worn-verge` and 13 more

comment, 1, 2014-04-02. Patterns: APP-01.

Also `comment-worn-verge-reply`, `comment-worn-verge-again`, `comment-flask`, `comment-joints`, `comment-joints-reply`, `comment-wrong-wall`, `comment-lenses`, `comment-table`, `comment-old-advice`, `comment-football`, `comment-smell`, `comment-culvert`, `comment-culvert-reply`.

The neighbors. Pat at number 9 settles the matter of the wall.

**Why it is here.** Threads, a comment waiting since 2018, and people who gave an email address. The other 46 are made by the seeder and marked so.

- Trap `comments`, in wp_comments: should end as **excluded**.

## Settings

### `site-settings-page`

“options_phone”: setting. Patterns: ACF-07.

The phone number, the social links, and the notice bar, which says the same thing every Sunday.

**Why it is here.** One set of values for the whole site.

### `site-widgets`

“sidebars_widgets”: setting. Patterns: NAV-02.

The footer.

**Why it is here.** The office's address again, typed out, and a list of posts that builds itself.

- Trap `address-typed-twice`, in widget_text: should end as **adapted**.

### `site-title-templates`

“wpseo_titles”: setting. Patterns: SEO-02.

Set up by the agency.

**Why it is here.** A template fills in every title nobody wrote. Copied onto entries, it goes stale.

- Trap `template-is-not-a-title`, in wpseo_titles: should end as **excluded**.

### `site-redirects`

“redirection_options”: setting. Patterns: URL-03.

Every address the agency could think of.

**Why it is here.** 25 rules, with one chain, one loop, one pattern, and one page that is gone and says so.

- Trap `chain`, in /surveys/: should end as **adapted**.
- Trap `loop`, in /visit/: should end as **reported**.

### `site-theme-options`

“spall_theme_options”: setting. Patterns: DATA-01.

Broken by the move to https in 2018. The theme has shown its default logo ever since.

**Why it is here.** A serialized value whose lengths are wrong.

- Trap `broken-option`, in spall_theme_options: should end as **reported**.
