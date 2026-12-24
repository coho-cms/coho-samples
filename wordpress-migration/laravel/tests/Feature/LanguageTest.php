<?php

namespace Tests\Feature;

use App\Mail\Enquiry;
use Illuminate\Support\Facades\Mail;
use Psr\Http\Client\ClientInterface;
use Tests\FakeCoho;
use Tests\TestCase;

/** The site in two languages: one entry, with an address in each that it is in. */
class LanguageTest extends TestCase
{
    private FakeCoho $coho;

    protected function setUp(): void
    {
        parent::setUp();
        $this->coho = new FakeCoho();
        $this->app->instance(ClientInterface::class, $this->coho);
    }

    public function test_a_german_page_is_german_all_the_way_round(): void
    {
        $this->get('/de/leistungen/entwaesserung/')->assertOk()->assertSeeInOrder([
            '<html lang="de-DE">', '<title>Entwässerung | Spall &amp; Ravel Associates</title>', 'Was ist da, was kann es ableiten',
            'Zum Inhalt springen', '<a href="/de/" class="site-name">', 'aria-label="Hauptmenü"',
            '<a href="/services/drainage/" lang="en-US" hreflang="en-US">English</a>',
            'aria-label="Sie sind hier"', '<li><a href="/de/leistungen/">Leistungen</a></li>',
            'Eine Straße ist ein Dach', '<figcaption>Das Ende der Arbeit, vom Bach aus gesehen.</figcaption>', 'Sie kommen auf eine unserer Baustellen?',
            'Eingetragen, wo man das eben tut.',
        ], false);
    }

    public function test_a_page_says_where_it_is_in_the_other_language(): void
    {
        $at = rtrim(config('app.url'), '/');
        foreach (['/careers/', '/de/stellen/'] as $path)
        {
            $this->get($path)
                ->assertSee("<link rel=\"alternate\" hreflang=\"en-US\" href=\"{$at}/careers/\">", false)
                ->assertSee("<link rel=\"alternate\" hreflang=\"de-DE\" href=\"{$at}/de/stellen/\">", false);
        }
        // The one that is only in German has nowhere to send anybody, and neither has a second page.
        $this->get('/de/2024/05/der-gully-unter-der-linde/')->assertOk()->assertDontSee('hreflang', false);
        $this->get('/notes/page/2/')->assertOk()->assertDontSee('rel="alternate"', false)->assertSee('hreflang="de-DE">Deutsch', false);
    }

    public function test_the_menu_has_what_there_is_in_the_language(): void
    {
        $html = (string) $this->get('/de/')->assertSeeInOrder([
            'aria-label="Hauptmenü"', '<a href="/de/" aria-current="true">Startseite</a>', '<a href="/de/ueber-uns/">Über uns</a>', '<a href="/de/leistungen/">Leistungen</a>',
            '<a href="/de/leistungen/verkehr/">Verkehr</a>', '<a href="/de/notizen/">Blog</a>', '<a href="/de/kontakt/">Kontakt</a>',
            'aria-label="Fußzeile"', '<a href="/de/stellen/">Stellen</a>',
        ], false)->getContent();
        foreach (['Projects', 'Our history', 'Downloads', 'Structures'] as $english)
        {
            $this->assertStringNotContainsString(">{$english}</a>", $html);
        }
        // The home page is above every other, and is the page itself only when it is.
        $this->get('/de/kontakt/')->assertSee('<a href="/de/">Startseite</a>', false);
    }

    public function test_a_list_has_the_posts_that_are_in_the_language(): void
    {
        $this->get('/de/notizen/')->assertSeeInOrder(['Warum unsere Pläne', 'Der Gully unter der Linde', 'Büro in Leipzig', 'Ein gutes Wort für das Tonrohr'])
            ->assertDontSee('Civil works')->assertDontSee('Seite 1');
        $this->get('/notes/')->assertDontSee('Linde');
        $this->get('/category/drainage/')->assertDontSee('Linde');
        $this->get('/de/category/entwaesserung/')->assertSee('Linde')->assertSee('Tonrohr');
        $this->assertSame(5, substr_count((string) $this->get('/de/')->getContent(), '<time '));
    }

    public function test_a_date_and_an_author_are_shown_in_the_language(): void
    {
        $this->get('/de/2024/05/der-gully-unter-der-linde/')->assertSee('13. Mai 2024')->assertSee('<a href="/de/people/anja-vogt-2/">Anja Vogt</a>', false);
        // There is no page about Marguerite in German, or a tag, so there is nowhere to go.
        $this->get('/de/2024/03/ein-gutes-wort-fuer-das-tonrohr/')->assertSee('Marguerite Spall')->assertDontSee('/author/', false)->assertDontSee('/tag/', false);
    }

    public function test_a_part_that_is_only_in_one_language_is_only_there(): void
    {
        $this->get('/de/stellen/')->assertSee('In Leipzig ist ein Schreibtisch frei');
        $this->get('/careers/')->assertDontSee('Schreibtisch')->assertDontSee('class="action"', false);
        // And the other way: a part that nobody has translated yet.
        $sections = $this->coho->entries['de-DE']['contact']['fields']['sections'];
        unset($sections[0]['body']);
        $this->coho->change('contact', ['sections' => $sections], 'de-DE');
        $this->get('/de/kontakt/')->assertOk()->assertSee('<h1>Kontakt</h1>', false)->assertDontSee('Ein Mensch liest es');
    }

    public function test_what_nobody_translated_for_every_page_is_in_the_sites_own_language(): void
    {
        $this->get('/de/ueber-uns/')->assertSee('Weir Street is closed on Sunday morning.')->assertSee('Photographs of drains')->assertSee('<span>Head office</span>', false)->assertSee('content="Knotenpunkte, Kanäle und kleine Bauwerke"', false);
    }

    public function test_nothing_at_an_address_is_said_in_the_language_of_what_is_near_it(): void
    {
        $this->get('/de/gibt-es-nicht/')->assertNotFound()->assertSee('Unter dieser Adresse gibt es nichts.')->assertSee('<a href="/de/">Zur Startseite</a>', false);
        $this->get('/nope/')->assertNotFound()->assertSee('There is nothing at this address.');
        // It is one application, and the language is of one request.
        $this->get('/about/')->assertSee('<html lang="en-US">', false);
    }

    public function test_the_form_asks_and_answers_in_the_language_of_its_page(): void
    {
        Mail::fake();
        $answers = ['fields-your-name' => 'Ute', 'fields-your-email' => 'niemand', 'fields-the-road' => 'Lindenweg'];
        $this->get('/de/kontakt/')->assertSeeInOrder(['action="/de/kontakt/"', 'Ihr Name</label>', 'Welche Straße? <span>(freiwillig)</span>', 'Senden</button>'], false);
        $this->post('/de/kontakt/', ['form' => 'enquiry', 'answers' => $answers])->assertHeader('Location', '/de/kontakt/#form-enquiry');
        $this->get('/de/kontakt/')->assertSeeInOrder(['Das wurde noch nicht gesendet.', 'value="niemand"', 'Das ist keine E-Mail-Adresse.'], false);

        $this->post('/de/kontakt/', ['form' => 'enquiry', 'answers' => ['fields-your-email' => 'ute@example.net'] + $answers]);
        Mail::assertSent(Enquiry::class, fn (Enquiry $mail): bool => $mail->hasSubject('Anfrage, from /de/kontakt/') && in_array(['label' => 'Welche Straße?', 'answer' => 'Lindenweg'], $mail->lines, true));
        $this->get('/de/kontakt/')->assertSee('Vielen Dank für Ihre Nachricht.');
    }

    public function test_every_word_in_the_views_has_a_translation(): void
    {
        $known = json_decode((string) file_get_contents(base_path('lang/de-DE.json')), true, flags: JSON_THROW_ON_ERROR);
        $used = [];
        foreach (['app', 'bootstrap', 'resources/views'] as $folder)
        {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path($folder), \FilesystemIterator::SKIP_DOTS)) as $file)
            {
                preg_match_all("/__\\('([^']+)'/", (string) file_get_contents((string) $file), $words);
                array_push($used, ...$words[1]);
            }
        }
        $messages = (new \ReflectionClass(\App\Http\Controllers\EnquiryController::class))->getConstant('MESSAGES');
        $this->assertSame([], array_values(array_diff([...$used, ...array_values($messages)], array_keys($known))));
        $this->assertSame([], array_values(array_diff(array_keys($known), $used, $messages)));
    }
}
