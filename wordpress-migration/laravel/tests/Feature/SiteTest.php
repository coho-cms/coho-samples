<?php

namespace Tests\Feature;

use Psr\Http\Client\ClientInterface;
use Tests\FakeCoho;
use Tests\TestCase;

/** The whole site, read from what the migration makes: see tests/FakeCoho.php. */
class SiteTest extends TestCase
{
    private FakeCoho $coho;

    protected function setUp(): void
    {
        parent::setUp();
        $this->coho = new FakeCoho();
        // Coho's service provider reads through the app's PSR-18 client, where it has one.
        $this->app->instance(ClientInterface::class, $this->coho);
    }

    public function test_every_entry_answers_at_its_old_address(): void
    {
        $visited = [];
        foreach ($this->coho->entries as $locale => $entries)
        {
            foreach ($entries as $slug => $entry)
            {
                $path = $entry['fields']['path'] ?? null;
                if ($path === null)
                {
                    $elsewhere = array_filter($this->coho->entries, fn (array $in): bool => isset($in[$slug]['fields']['path']));
                    $this->assertTrue($elsewhere !== [] || in_array($entry['type'], ['sharedSection', 'form', 'siteNavigation', 'siteSettings', 'redirect'], true), "{$slug} has no address");
                    continue;
                }
                $response = $this->get($path);
                $this->assertSame(200, $response->status(), $path);
                $response->assertSee("<html lang=\"{$locale}\">", false);
                if (!in_array($path, ['/', '/de/'], true))
                {
                    $this->assertSame(1, substr_count((string) $response->getContent(), '</h1>'), $path);
                    $response->assertSee($entry['fields']['title'] ?? $entry['fields']['fullName'] ?? $entry['fields']['name']);
                }
                $response->assertSee('<link rel="canonical" href="' . rtrim(config('app.url'), '/') . $path . '">', false);
                $visited[$locale] = ($visited[$locale] ?? 0) + 1;
            }
        }
        $this->assertSame(['en-US' => 94, 'de-DE' => 19], $visited);
    }

    public function test_nothing_of_wordpress_and_no_dead_link_is_on_any_page(): void
    {
        $status = [];
        $todo = ['/'];
        foreach ($this->coho->entries as $entries)
        {
            array_push($todo, ...array_filter(array_map(fn (array $entry): ?string => $entry['fields']['path'] ?? null, array_values($entries))));
        }
        while (($path = array_shift($todo)) !== null)
        {
            if (isset($status[$path]))
            {
                continue;
            }
            $response = $this->get($path);
            $status[$path] = $response->status();
            $html = (string) $response->getContent();
            $this->assertDoesNotMatchRegularExpression('/asset:|entry:|wp-content|spallravel\.example|<!-- wp:|\[\/?(caption|gallery|embed|spall_|contact-form)|&amp;(amp|#?\w+);/', $html, $path);
            preg_match_all('/ href="(\/[^"#]*)"/', $html, $links);
            array_push($todo, ...array_map(html_entity_decode(...), $links[1]));
        }
        $dead = array_keys(array_filter($status, fn (int $each): bool => $each !== 200));
        $this->assertSame([], $dead);
    }

    public function test_an_address_without_its_slash_goes_to_the_one_with_it(): void
    {
        foreach (['/about' => '/about/', '/projects?from=mail' => '/projects/?from=mail', '/notes/page/2' => '/notes/page/2/'] as $asked => $sent)
        {
            $response = $this->get($asked);
            $this->assertSame([301, $sent], [$response->status(), $response->baseResponse->headers->get('Location')]);
        }
    }

    public function test_every_redirect_goes_in_one_step_to_something_that_is_there(): void
    {
        $gone = [];
        $redirects = array_filter($this->coho->entries['en-US'], fn (array $entry): bool => $entry['type'] === 'redirect');
        $this->assertNotEmpty($redirects);
        foreach ($redirects as $entry)
        {
            ['from' => $from, 'to' => $to, 'temporary' => $temporary] = $entry['fields'] + ['to' => null, 'temporary' => false];
            $response = $this->get($from);
            if ($to === null)
            {
                $response->assertStatus(410)->assertSee('has been taken down');
                $gone[] = $from;
                continue;
            }
            $this->assertSame([$temporary ? 302 : 301, $to], [$response->status(), $response->baseResponse->headers->get('Location')], $from);
            if (str_starts_with($to, '/'))
            {
                $this->assertSame(200, $this->get($to)->status(), "{$from} goes to {$to}");
            }
        }
        $this->assertSame(['/competition/'], $gone);
    }

    public function test_a_redirect_keeps_what_came_after_the_question_mark_and_forgives_a_lost_slash(): void
    {
        foreach (['/jobs' => '/careers/', '/jobs/?from=mail' => '/careers/?from=mail', '/?p=106' => '/2014/06/a-word-for-clay-pipe/'] as $asked => $sent)
        {
            $response = $this->get($asked);
            $this->assertSame([301, $sent], [$response->status(), $response->baseResponse->headers->get('Location')]);
        }
        $this->get('/?from=mail')->assertOk();
    }

    public function test_the_menus_are_the_ones_in_the_content(): void
    {
        $this->get('/services/drainage/')->assertSeeInOrder([
            'aria-label="Main"',
            '<a href="/">Home</a>',
            '<a href="/about/">About</a>', '<a href="/about/our-history/">Our history</a>',
            // The one with no label has the page's own name, and the one with a label has that.
            '<a href="/services/" aria-current="true">Services</a>', '<a href="/services/drainage/" aria-current="true">Drainage</a>',
            '<a href="/services/structures/">Walls &amp; structures</a>',
            '<a href="/projects/">Projects</a>',
            '<a href="/category/news/">News</a>',
            'aria-label="Footer"',
            '<a href="/downloads/">Downloads</a>',
        ], false);
    }

    public function test_what_every_page_says_is_in_the_content(): void
    {
        $this->get('/about/')->assertSeeInOrder([
            '<title>About us | Spall &amp; Ravel Associates</title>',
            '<p class="notice">Weir Street is closed on Sunday morning. That is us.</p>',
            'aria-label="Footer"',
            // The address is the office's own.
            '<a href="/offices/head-office/">Head office</a>', '14 Weir Street, second floor',
            '<a href="tel:5550142">555-0142</a>', 'mailto:enquiries@example.com', 'Photographs of drains',
            'Registered in the usual place.',
        ], false);
        // A tag has no description, so a search engine is given the tagline.
        $this->get('/tag/winter/')->assertSee('<meta name="description" content="Junctions, drains, and small structures">', false);
    }

    public function test_a_notice_that_is_turned_off_is_not_shown(): void
    {
        $this->coho->change('site-settings', ['showNotice' => false]);
        $this->get('/about/')->assertOk()->assertDontSee('Weir Street is closed')->assertDontSee('class="notice"', false);
    }

    public function test_what_is_not_published_is_not_here(): void
    {
        $drafts = glob(__DIR__ . '/../../../expected/drafts/*.json') ?: [];
        $this->assertNotEmpty($drafts);
        foreach ($drafts as $file)
        {
            $draft = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            $this->get($draft['fields']['path']['en-US'])->assertNotFound();
        }
        // A translation that is not finished is not here, and the page it is of is as it was.
        $this->get('/de/leistungen/bauwerke/')->assertNotFound();
        $this->get('/services/structures/')->assertOk()->assertDontSee('hreflang', false);
    }

    public function test_an_address_in_another_script_answers_however_it_is_encoded(): void
    {
        $this->get('/2015/05/%E5%A4%A7%E9%98%AA%E3%81%AE%E6%AD%A9%E9%81%93%E6%A9%8B/')->assertOk()->assertSee('Osaka');
    }

    public function test_an_address_with_nothing_at_it_is_not_found(): void
    {
        foreach (['/nope/', '/about/page/2/', '/notes/page/4/', '/tag/drainage/page/9/', '/2026/10/elm-street-drainage/page/2/'] as $path)
        {
            $this->get($path)->assertNotFound()->assertSee('There is nothing at this address.');
        }
    }

    public function test_the_notes_are_on_three_pages_as_they_were(): void
    {
        $this->get('/notes/')->assertSeeInOrder(['Civil works, from above', 'Page 1 of 3', '/notes/page/2/'], false)->assertDontSee('Newer');
        $this->get('/notes/page/2/')->assertSee('href="/notes/" rel="prev"', false)->assertSee('/notes/page/3/', false)->assertSee('/notes/page/2/">', false);
        $this->get('/notes/page/3/')->assertSee('Hello from Spall')->assertDontSee('Older');
    }

    public function test_the_home_page_lists_the_latest_posts_and_the_latest_about_drainage(): void
    {
        $html = (string) $this->get('/')->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, '<ul class="posts">'));
        $this->assertSame(5, substr_count($html, '<time '));
    }

    public function test_a_category_has_the_posts_of_the_categories_under_it(): void
    {
        $under = array_filter($this->coho->entries['en-US'], fn (array $entry): bool => in_array('junctions-category', $entry['fields']['categories'] ?? [], true)
            && !in_array('traffic', $entry['fields']['categories'], true));
        $this->assertNotEmpty($under);
        $traffic = $this->get('/category/traffic/')->getContent() . $this->get('/category/traffic/page/2/')->getContent();
        foreach ($under as $entry)
        {
            $this->assertStringContainsString($entry['fields']['path'], $traffic);
        }
    }

    public function test_a_project_shows_what_were_rows_of_custom_fields(): void
    {
        $this->get('/projects/elm-street-culvert/')
            ->assertSee('$184,000')
            ->assertSee('March 6, 2023')
            ->assertSee('<a href="/people/tom-okafor/">Tom Okafor</a>', false)
            ->assertSee('A resident of number 12')
            ->assertSeeInOrder(['Find it', 'Search the records', 'A letter saying there are none'])
            ->assertSee('site-plan-1020.pdf?dl=1', false);
    }

    public function test_a_picture_in_a_body_has_a_size_from_the_site_and_a_caption_from_the_content(): void
    {
        $this->get('/2014/05/a-day-out-at-the-lock/')
            ->assertSee('<figcaption>The dam</figcaption>', false)
            ->assertSee('src="https://assets.test/01-dam-142/image?w=720&amp;fm=auto', false);
    }

    public function test_a_page_says_what_it_is_to_a_search_engine(): void
    {
        $this->get('/services/')
            ->assertSee('<title>Civil Engineering Services | Spall &amp; Ravel Associates</title>', false)
            ->assertSee('content="Traffic, drainage, and structures. Three things, for people who own roads."', false);
        // Nobody wrote a title for this one, so it has its own.
        $this->get('/services/drainage/')
            ->assertSee('<title>Drainage | Spall &amp; Ravel Associates</title>', false)
            ->assertSee('<li><a href="/services/">Services</a></li>', false);
    }

    public function test_a_page_that_was_made_with_elementor_is_a_page_like_any_other(): void
    {
        $this->get('/is-your-road-flooding/')->assertSeeInOrder([
            '<h1>Is your road flooding?</h1>', '<a href="/contact/">Book a survey</a>', 'https://assets.test/ditch-3020/',
            '<h2>We look</h2>', '<h2>We measure</h2>', '<h2>We fix</h2>',
            '<h2>Questions we get</h2>', '<h3>How long does a survey take?</h3>', 'Two if we find something.',
        ], false)->assertDontSee('name="robots"', false);
        $this->get('/fix-the-junction/')->assertSeeInOrder(['<figcaption>One of the ten.</figcaption>', 'We had already bought the sign.', 'A county engineer'], false);
        // The agency asked search engines to leave this one out.
        $this->get('/get-the-brochure/')->assertSee('<meta name="robots" content="noindex">', false)->assertSee('Offer ends when we run out of brochures.');
    }

    public function test_html_typed_into_a_body_is_not_run(): void
    {
        $html = (string) \App\Site::prose($this->app->make(\App\Content\Coho::class)->byId('about', locale: 'en-US'), "<script>alert(1)</script>\n\n[x](javascript:alert(1))");
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_a_refusal_from_coho_is_a_bad_gateway_and_not_a_stack_trace(): void
    {
        config(['app.debug' => false]);
        $this->coho->failWith = 401;
        $this->get('/')->assertStatus(502)->assertSee('its content could not be read');
    }
}
