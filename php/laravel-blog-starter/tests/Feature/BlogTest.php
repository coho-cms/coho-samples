<?php

namespace Tests\Feature;

use Psr\Http\Client\ClientInterface;
use Tests\FakeCoho;
use Tests\TestCase;

/** The blog's pages, read from a Coho that is not there: see tests/FakeCoho.php. */
class BlogTest extends TestCase
{
    private FakeCoho $coho;

    protected function setUp(): void
    {
        parent::setUp();
        $this->coho = new FakeCoho();
        // Coho's service provider reads through the app's PSR-18 client, where it has one.
        $this->app->instance(ClientInterface::class, $this->coho);
    }

    public function test_the_home_page_lists_the_latest_posts_newest_first(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSeeInOrder(['Inspecting a truss bridge', 'Reading a load rating']);
        $response->assertSee('October 1, 2026');
        $response->assertSee('Ana Reyes');
        $response->assertSee('Featured');
        $response->assertSee('/posts/inspecting-a-truss-bridge">Inspecting a truss bridge</a>', false);
        $this->assertCount(1, $this->coho->requests);
        $this->assertStringContainsString('order=-publishedAt', $this->coho->requests[0]);
    }

    public function test_a_post_shows_its_author_its_tags_and_its_related_posts(): void
    {
        $response = $this->get('/posts/inspecting-a-truss-bridge');

        $response->assertOk();
        $response->assertSee('<title>Inspecting a truss bridge · Field notes</title>', false);
        $response->assertSee('content="A field guide to truss bridge inspection."', false);
        $response->assertSee('6 min read');
        $response->assertSee('<li>Bridges</li>', false);
        $response->assertSee('<li>Inspection</li>', false);
        $response->assertSee('Principal engineer');
        $response->assertSee('<strong>twenty years</strong>', false);
        $response->assertSee('/posts/reading-a-load-rating">Reading a load rating</a>', false);
    }

    public function test_a_posts_body_is_markdown_and_html_typed_into_it_is_not_run(): void
    {
        $response = $this->get('/posts/inspecting-a-truss-bridge');

        $response->assertSee('<h2>Start at the bearings</h2>', false);
        $response->assertDontSee('<script>alert', false);
        $response->assertSee('&lt;script&gt;', false);
    }

    public function test_a_posts_layout_reaches_the_page(): void
    {
        $this->get('/posts/reading-a-load-rating')->assertSee('data-layout="wide"', false);
    }

    public function test_an_unknown_post_is_not_found(): void
    {
        $response = $this->get('/posts/nope');

        $response->assertNotFound();
        $response->assertSee('There is nothing at this address.');
    }

    public function test_an_entry_that_is_not_a_post_is_not_found_as_one(): void
    {
        $this->get('/posts/ana-reyes')->assertNotFound();
    }

    public function test_a_refusal_from_coho_is_a_bad_gateway_not_a_stack_trace(): void
    {
        config(['app.debug' => false]);
        $this->coho->failWith = 401;

        $response = $this->get('/');

        $response->assertStatus(502);
        $response->assertSee('its content could not be read');
    }
}
