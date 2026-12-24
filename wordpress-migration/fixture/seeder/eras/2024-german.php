<?php

/**
 * 2024, the rest of it. Anja switches on Polylang and starts to translate the site. She did the
 * pages that people in Leipzig ask about, and then there was work to do.
 *
 * In Polylang a translation is a post of its own, with its own slug, date, picture, and number.
 * `translates` names the English one. An item with none has only ever been in German.
 */

namespace Spall;

$notice = reusable('block-safety-notice-de');

/** A German page, by Anja. */
$page = fn (int $id, string $of, string $title, string $slug, ?string $parent, int $order, string $date, string $body): array => [
    'key' => "$of-de", 'translates' => $of, 'id' => $id, 'type' => 'page', 'date' => $date, 'author' => 'user-anja', 'order' => $order,
    'title' => $title, 'slug' => $slug, 'body' => $body,
] + ($parent === null ? [] : ['parent' => $parent]);

return [
    'terms' => [
        ['key' => 'cat-news-de', 'translates' => 'cat-news', 'taxonomy' => 'category', 'slug' => 'neuigkeiten', 'name' => 'Neuigkeiten'],
        ['key' => 'cat-field-notes-de', 'translates' => 'cat-field-notes', 'taxonomy' => 'category', 'slug' => 'feldnotizen', 'name' => 'Feldnotizen', 'description' => 'Was wir gesehen haben, und was wir davon halten.'],
        ['key' => 'cat-drainage-de', 'translates' => 'cat-drainage', 'taxonomy' => 'category', 'slug' => 'entwaesserung', 'name' => 'Entwässerung'],
    ],

    'posts' => [
        [
            'key' => 'block-safety-notice-de', 'translates' => 'block-safety-notice', 'id' => 5151, 'type' => 'wp_block', 'date' => '2024-02-19 09:00:00', 'author' => 'user-anja',
            'title' => 'Sicherheitshinweis', 'slug' => 'sicherheitshinweis',
            'body' => body(
                "<!-- wp:group {\"className\":\"cta\",\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group cta\">" .
                p('<strong>Sie kommen auf eine unserer Baustellen?</strong> Melden Sie sich zuerst an. Stiefel, Helm und Weste ziehen Sie vor dem Tor an, nicht dahinter. Wenn Sie niemanden finden, rufen Sie [spall_phone] an und bleiben Sie, wo Sie sind.') .
                "</div>\n<!-- /wp:group -->"
            ),
        ],
        [
            // Polylang does not know about forms, so nothing connects this one to the English one.
            'key' => 'form-contact-de', 'id' => 5152, 'type' => 'wpcf7_contact_form', 'date' => '2024-02-19 09:30:00', 'author' => 'user-anja',
            'title' => 'Anfrage', 'slug' => 'anfrage',
        ],

        /* PAGES */
        /* PAGES */
        /* PAGES */

        $page(5101, 'page-home', 'Startseite', 'startseite', null, 0, '2024-02-19 10:00:00', body(
            "<!-- wp:cover {\"url\":\"https://spallravel.example{{path:img-interchange}}\",\"id\":{{id:img-interchange}},\"dimRatio\":50} -->\n" .
            "<div class=\"wp-block-cover\"><img class=\"wp-block-cover__image-background wp-image-{{id:img-interchange}}\" alt=\"\" src=\"https://spallravel.example{{path:img-interchange}}\" data-object-fit=\"cover\"/><span aria-hidden=\"true\" class=\"wp-block-cover__background has-background-dim\"></span><div class=\"wp-block-cover__inner-container\">" .
            "<!-- wp:heading {\"level\":1} -->\n<h1 class=\"wp-block-heading\">Knotenpunkte, Kanäle und kleine Bauwerke</h1>\n<!-- /wp:heading -->" .
            "</div></div>\n<!-- /wp:cover -->",
            p('Wir sind ein Ingenieurbüro mit zwölf Leuten. Wir schauen hin, bevor wir zeichnen.'),
            h2('Zuletzt'),
            '<!-- wp:latest-posts {"postsToShow":3,"displayPostDate":true,"displayFeaturedImage":true} /-->',
            h2('Aus der Entwässerung'),
            "<!-- wp:query {\"queryId\":7,\"query\":{\"perPage\":2,\"postType\":\"post\",\"order\":\"desc\",\"orderBy\":\"date\",\"taxQuery\":{\"category\":[{{id:cat-drainage-de}}]},\"inherit\":false}} -->\n" .
            "<div class=\"wp-block-query\"><!-- wp:post-template -->\n<!-- wp:post-title {\"isLink\":true} /-->\n\n<!-- wp:post-excerpt /-->\n<!-- /wp:post-template --></div>\n<!-- /wp:query -->",
            '<!-- wp:acf/call-to-action {"name":"acf/call-to-action","data":{"heading":"Ist Ihre Straße nass?","_heading":"field_cta_heading","text":"Schicken Sie uns ein Foto davon, vom Tag, an dem sie nass war.","_text":"field_cta_text","link":{"title":"Schreiben Sie uns","url":"https://spallravel.example/de/kontakt/","target":""},"_link":"field_cta_link"},"mode":"preview"} /-->'
        )),
        $page(5102, 'page-notes', 'Notizen', 'notizen', null, 30, '2024-02-19 10:10:00', p('Hier steht unser Blog.')),
        $page(5103, 'page-about', 'Über uns', 'ueber-uns', null, 10, '2024-02-19 10:20:00', body(
            p('Spall &amp; Ravel Associates ist ein kleines Ingenieurbüro. Wir planen Knotenpunkte, Kanäle und die Mauern, die den Rest halten.', 'Wir sind zwölf Leute. Alle fahren auf die Baustelle.'),
            h2('Wie wir arbeiten'),
            p('Wir schauen hin, bevor wir zeichnen. Wir sagen, was wir nicht wissen. Und wir sagen Ihnen lieber, dass Sie uns nicht brauchen, als Ihnen dafür eine Rechnung zu schicken.')
        )),
        $page(5104, 'page-services', 'Leistungen', 'leistungen', null, 20, '2024-02-26 10:00:00', body(
            p('Wir machen drei Dinge, und wir machen sie für Leute, denen Straßen gehören.'),
            bullets(
                '<a href="https://spallravel.example/de/leistungen/verkehr/">Verkehr</a>: Knotenpunkte und die Ampeln daran',
                '<a href="https://spallravel.example/de/leistungen/entwaesserung/">Entwässerung</a>: wohin das Wasser läuft, und wohin es laufen sollte',
                // She never got to this one, so the link goes to the English page.
                '<a href="https://spallravel.example/services/structures/">Bauwerke</a>: Mauern, und was dahinter ist (auf Englisch)'
            ),
            $notice
        )),
        $page(5105, 'page-traffic', 'Verkehr', 'verkehr', 'page-services-de', 1, '2024-02-26 10:10:00', body(
            p('Die meisten Verkehrsprobleme sind Knotenpunktprobleme. Langsam ist selten die Straße dazwischen.', 'Wir zählen, wir rechnen, und dann stellen wir uns hin und schauen zu.'),
            $notice
        )),
        $page(5106, 'page-drainage', 'Entwässerung', 'entwaesserung', 'page-services-de', 2, '2024-02-26 10:20:00', body(
            p('Eine Straße ist ein Dach, auf dem Autos fahren. Das Wasser muss irgendwohin, und es ist besser, wenn Sie aussuchen, wohin.'),
            image('img-outfall', '1024x683', 'Wasser fließt aus einem Rohr in einen Bach', 'Das Ende der Arbeit, vom Bach aus gesehen.'),
            p('Wir nehmen auf, was da ist, rechnen aus, was es ableiten kann, und planen das Wenigste, das reicht.'),
            $notice
        )),
        $page(5107, 'page-culverts', 'Durchlässe', 'durchlaesse', 'page-drainage-de', 1, '2024-02-26 10:30:00', body(
            p('Wir finden sie, vermessen sie und rechnen aus, was sie ableiten können. Die in den Akten sind die einfachen.'),
            $notice
        )),
        $page(5108, 'page-contact', 'Kontakt', 'kontakt', null, 70, '2024-02-19 10:30:00', body(
            p('Rufen Sie an, oder füllen Sie das hier aus. Ein Mensch liest es.'),
            "<!-- wp:shortcode -->\n[contact-form-7 id=\"{{id:form-contact-de}}\" title=\"Anfrage\"]\n<!-- /wp:shortcode -->",
            $notice
        )),
        $page(5109, 'page-careers', 'Stellen', 'stellen', null, 50, '2024-03-04 10:00:00', body(
            p('Wir stellen etwa eine Person im Jahr ein, und wir lassen uns Zeit damit.', 'Wenn Sie gern draußen sind und es aushalten, wenn man Ihnen sagt, dass Sie falschliegen, schreiben Sie uns.'),
            // The English page has nothing like it.
            '<!-- wp:acf/call-to-action {"name":"acf/call-to-action","data":{"heading":"In Leipzig ist ein Schreibtisch frei","_heading":"field_cta_heading","text":"Mit Blick auf ein anderes Büro.","_text":"field_cta_text","link":{"title":"Schreiben Sie Anja","url":"https://spallravel.example/de/kontakt/","target":""},"_link":"field_cta_link"},"mode":"preview"} /-->'
        )),
        // Begun, and not finished. A translation can be a draft while the page it translates is not.
        ['status' => 'draft', 'date_gmt' => '0000-00-00 00:00:00'] + $page(5110, 'page-structures', 'Bauwerke', 'bauwerke', 'page-services-de', 3, '2024-03-04 10:10:00', p('Kleine. Stützmauern, Stirnwände und TODO: headwall?')),

        [
            // It asked for the slug that the English one has, and WordPress gave it a number.
            'key' => 'team-anja-vogt-de', 'translates' => 'team-anja-vogt', 'id' => 5120, 'type' => 'team_member', 'date' => '2024-02-19 11:00:00', 'author' => 'user-anja', 'image' => 'img-anja',
            'title' => 'Anja Vogt', 'slug' => 'anja-vogt',
            'body' => p('Anja hat das Leipziger Büro mit zwei Schreibtischen und einem Theodoliten eröffnet. Inzwischen sind es vier Schreibtische.'),
            'fields' => ['job_title' => 'Büroleitung Leipzig', 'years_experience' => 14, 'disciplines' => ['highways', 'drainage']],
        ],
        [
            'key' => 'office-leipzig-de', 'translates' => 'office-leipzig', 'id' => 5121, 'type' => 'office', 'date' => '2024-02-19 11:10:00', 'author' => 'user-anja', 'image' => 'img-leipzig-office',
            'title' => 'Büro Leipzig', 'slug' => 'buero-leipzig',
            'body' => p('Dritter Stock, auf der Hofseite. Nehmen Sie die Treppe: Der Aufzug wird geprüft.'),
            'fields' => [
                // The country is a word too, and an address has no language.
                'address' => ['street' => 'Musterstraße 12', 'city' => 'Leipzig', 'postcode' => '00000', 'country' => 'Deutschland'],
                'phone' => '555-0144', 'is_head_office' => false,
            ],
        ],

        /* POSTS */
        /* POSTS */
        /* POSTS */

        [
            // Out four days before the English one, with another picture and one more category.
            'key' => 'post-leipzig-opens-de', 'translates' => 'post-leipzig-opens', 'id' => 5201, 'type' => 'post', 'date' => '2024-02-01 09:00:00', 'author' => 'user-anja', 'image' => 'img-survey-van',
            'title' => 'Wir haben jetzt ein Büro in Leipzig', 'slug' => 'wir-haben-jetzt-ein-buero-in-leipzig',
            'terms' => ['category' => ['cat-news-de', 'cat-field-notes-de']],
            'body' => body(p('Es hat <a href="https://spallravel.example/de/offices/buero-leipzig/">eine Adresse</a>, zwei Schreibtische und Blick auf ein anderes Büro.', 'Die Kanäle sind ausgezeichnet. Wir haben nachgesehen, bevor wir unterschrieben haben.')),
        ],
        [
            'key' => 'post-clay-pipe-de', 'translates' => 'post-clay-pipe', 'id' => 5202, 'type' => 'post', 'date' => '2024-03-11 09:00:00', 'author' => 'user-anja', 'image' => 'img-clay-pipe',
            'title' => 'Ein gutes Wort für das Tonrohr', 'slug' => 'ein-gutes-wort-fuer-das-tonrohr',
            'excerpt' => 'Ton ist alt, schwer und spröde, und wir finden ihn immer wieder in besserem Zustand als das, was ihn ersetzt hat.',
            'terms' => ['category' => ['cat-drainage-de']],
            'body' => body(
                p('Ton ist alt, schwer und spröde. Wir graben ihn immer wieder in besserem Zustand aus als das, was ihn ersetzt hat.'),
                '[spall_quote who="Ravel, auf der Baustelle"]Dem Rohr geht es gut. Es sind die Muffen, die eine Meinung haben.[/spall_quote]',
                p('Er hat recht. Schauen Sie sich also die Muffen an. Wenn sie dicht sind, lassen Sie das Rohr in Ruhe. Mehr dazu unter <a href="https://spallravel.example/de/leistungen/entwaesserung/">Entwässerung</a>.')
            ),
        ],
        [
            // Filed under another category than the English one, and with no picture.
            'key' => 'post-frost-heave-de', 'translates' => 'post-frost-heave', 'id' => 5203, 'type' => 'post', 'date' => '2024-11-25 09:00:00', 'author' => 'user-anja',
            'title' => 'Frosthebung, langsam erklärt', 'slug' => 'frosthebung-langsam-erklaert',
            'terms' => ['category' => ['cat-drainage-de']],
            'body' => body(
                p('Viele glauben, eine Straße hebt sich im Winter, weil Wasser sich beim Gefrieren ausdehnt. Das tut es, um etwa ein Zehntel, und das reicht nicht.'),
                h2('Was wirklich passiert'),
                p('Der Boden gefriert von oben. Wasser wird von unten angesaugt und gefriert in Schichten. Jede Schicht ist eine Eislinse, und sie wächst, solange es kalt bleibt und Wasser nachkommt.'),
                h2('Drei Dinge braucht es'),
                p('Kälte, Wasser und einen Boden, der fein genug ist, um das eine zum anderen zu ziehen. Gegen die Kälte können Sie wenig tun. Bleiben Kanäle und Schotter, und das ist das meiste von dem, was wir machen.')
            ),
        ],

        /* ONLY IN GERMAN */
        /* ONLY IN GERMAN */
        /* ONLY IN GERMAN */

        [
            'key' => 'post-linde', 'german' => true, 'id' => 5210, 'type' => 'post', 'date' => '2024-05-13 09:00:00', 'author' => 'user-anja',
            'title' => 'Der Gully unter der Linde', 'slug' => 'der-gully-unter-der-linde',
            'excerpt' => 'Er ist jeden Juni verstopft, und jeden Juni fragt jemand, warum.',
            'terms' => ['category' => ['cat-drainage-de']],
            'body' => body(
                p('Vor unserem Büro steht eine Linde, und unter der Linde ist ein Gully. Er ist jeden Juni verstopft, und jeden Juni fragt jemand, warum.'),
                p('Es sind die Blüten. Man kann den Baum fällen, den Gully versetzen oder im Juni einmal öfter kehren. Wir empfehlen den Besen. Der Rest steht unter <a href="https://spallravel.example/de/leistungen/entwaesserung/">Entwässerung</a>.')
            ),
        ],
        [
            'key' => 'post-meter', 'german' => true, 'id' => 5211, 'type' => 'post', 'date' => '2024-09-16 09:00:00', 'author' => 'user-anja', 'image' => 'img-leipzig-office',
            'title' => 'Warum unsere Pläne jetzt zwei Maßstäbe haben', 'slug' => 'warum-unsere-plaene-jetzt-zwei-massstaebe-haben',
            'terms' => ['category' => ['cat-news-de']],
            'body' => body(
                p('Die Kollegen in Harrow Falls messen in Fuß. Wir messen in Metern. Eine Woche lang hat das niemand gemerkt.'),
                p('Seitdem steht auf jedem Plan beides. Der <a href="https://spallravel.example/projects/elm-street-culvert/">Durchlass unter der Elm Street</a> war der erste. Er ist in beiden Einheiten zu klein.')
            ),
        ],
    ],

    'seo' => [
        'page-home-de' => ['Ingenieurbüro für Knotenpunkte und Entwässerung', 'Ein kleines Ingenieurbüro für Straßen, Entwässerung und kleine Bauwerke. Wir schauen hin, bevor wir zeichnen.'],
        'page-drainage-de' => ['', 'Was ist da, was kann es ableiten, und was ist das Wenigste, das reicht. Straßenentwässerung von Leuten, die im Regen nachsehen.'],
        'post-linde' => ['', 'Warum ein Gully unter einer Linde jeden Juni verstopft ist, und warum ein Besen hilft.'],
    ],

    // What Polylang calls strings: words that are in no post. By what they are in English.
    'strings' => [
        'Junctions, drains, and small structures' => 'Knotenpunkte, Kanäle und kleine Bauwerke',
        'Lately' => 'Zuletzt',
        '<p>&copy; Spall &amp; Ravel Associates. Registered in the usual place.</p>' => '<p>&copy; Spall &amp; Ravel Associates. Eingetragen, wo man das eben tut.</p>',
    ],
];
