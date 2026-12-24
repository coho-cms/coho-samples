<?php

namespace Tests\Feature;

use App\Mail\Enquiry;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Psr\Http\Client\ClientInterface;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;
use Tests\FakeCoho;
use Tests\TestCase;

/** The form: its words are in Coho, and its answers are sent, and are not. */
class EnquiryTest extends TestCase
{
    private const ANSWERS = [
        'fields-your-name' => "O'Brien & Daughter",
        'fields-your-email' => 'ob@example.net',
        'fields-the-road' => 'Mill Lane',
        'fields-your-message' => "It is <b>wet</b>.\nVery.",
    ];

    private FakeCoho $coho;

    protected function setUp(): void
    {
        parent::setUp();
        $this->coho = new FakeCoho();
        $this->app->instance(ClientInterface::class, $this->coho);
    }

    /**
     * @param array<string, mixed> $answers Instead of the ones above.
     * @param array<string, mixed> $more What else is sent.
     */
    private function send(array $answers = [], array $more = [], string $path = '/contact/'): TestResponse
    {
        return $this->post($path, $more + ['form' => 'enquiry', 'answers' => $answers + self::ANSWERS]);
    }

    public function test_the_form_is_the_one_in_the_content(): void
    {
        foreach (['/contact/', '/get-the-brochure/'] as $path)
        {
            $this->get($path)->assertSeeInOrder([
                '<form method="post" action="' . $path . '" aria-label="Enquiry">',
                'Your name</label>', 'Your email</label>', 'type="email"', 'Which road? <span>(optional)</span>', 'What is it doing?', '<textarea', 'Send</button>',
            ], false);
        }
    }

    public function test_an_enquiry_is_sent_and_the_visitor_is_thanked(): void
    {
        Mail::fake();
        $this->send()->assertStatus(303)->assertHeader('Location', '/contact/#form-enquiry');
        Mail::assertSent(Enquiry::class, function (Enquiry $mail): bool
        {
            $mail->assertTo('enquiries@example.com');
            $mail->assertHasReplyTo('ob@example.net');
            $mail->assertHasSubject('Enquiry, from /contact/');
            $mail->assertSeeInOrderInText(['Your name', "O'Brien & Daughter", 'Which road?', 'Mill Lane', 'What is it doing?', "It is <b>wet</b>.\nVery."]);

            return true;
        });
        $this->get('/contact/')->assertSee('Thank you for your message. It has been sent.')->assertDontSee('<form method', false);
        // Only once: the next visit has the form again, with nothing in it.
        $this->get('/contact/')->assertSee('<form method', false)->assertDontSee('Mill Lane');
    }

    public function test_answers_that_are_wrong_come_back_with_a_reason(): void
    {
        Mail::fake();
        $this->send(['fields-your-name' => ' ', 'fields-your-email' => 'nobody'])->assertHeader('Location', '/contact/#form-enquiry');
        Mail::assertNothingSent();
        $this->get('/contact/')->assertOk()->assertSeeInOrder([
            'role="alert"', 'aria-invalid="true"', 'Fill this in.', 'value="nobody"', 'This is not an email address.', 'value="Mill Lane"', 'It is &lt;b&gt;wet&lt;/b&gt;.',
        ], false);
    }

    public function test_nothing_that_can_be_sent_breaks_it(): void
    {
        Mail::fake();
        $this->send(['fields-your-email' => ['a', 'b']])->assertStatus(303);
        $this->get('/contact/')->assertOk();
        $this->post('/contact/', ['form' => 'enquiry', 'answers' => 'words'])->assertStatus(303);
        $this->get('/contact/')->assertOk();
        $this->send(['fields-your-email' => "a@example.net\r\nBcc: everybody@example.net"])->assertStatus(303);
        $this->send(['fields-your-message' => str_repeat('a', 5001)])->assertStatus(303);
        Mail::assertNothingSent();
        // A field that is not on the form is not in the message.
        $this->send(['fields-more' => 'Buy this']);
        Mail::assertSent(Enquiry::class, fn (Enquiry $mail): bool => !str_contains(implode(array_column($mail->lines, 'answer')), 'Buy this'));
    }

    public function test_a_form_that_is_not_on_the_page_is_not_found(): void
    {
        Mail::fake();
        $this->send(path: '/about/')->assertNotFound();
        $this->send(path: '/nope/')->assertNotFound();
        $this->send(path: '/projects/')->assertNotFound();
        $this->send(more: ['form' => 'another'])->assertNotFound();
        $this->send(more: ['form' => ['enquiry']])->assertNotFound();
        Mail::assertNothingSent();
    }

    public function test_a_program_that_fills_in_everything_is_thanked_and_ignored(): void
    {
        Mail::fake();
        $this->send(more: ['website' => 'https://example.net'])->assertStatus(303);
        Mail::assertNothingSent();
        $this->get('/contact/')->assertSee('Thank you for your message.');
    }

    public function test_a_sixth_in_a_minute_waits_and_keeps_its_answers(): void
    {
        Mail::fake();
        for ($sent = 0; $sent < 6; $sent++)
        {
            $this->send()->assertStatus(303);
        }
        Mail::assertSentCount(5);
        $this->get('/contact/')->assertSee('several of these in a minute')->assertSee('value="Mill Lane"', false);
        $this->travel(61)->seconds();
        $this->send();
        Mail::assertSentCount(6);
    }

    public function test_when_it_cannot_be_sent_it_says_so_and_keeps_the_answers(): void
    {
        config(['site.enquiries_to' => null]);
        $this->send()->assertStatus(303);
        $this->get('/contact/')->assertSee('This could not be sent. Try again, or ring us on 555-0142.')->assertSee('value="Mill Lane"', false);

        config(['site.enquiries_to' => 'enquiries@example.com']);
        Mail::mailer()->setSymfonyTransport(new class implements TransportInterface
        {
            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                throw new TransportException('The mail server is away.');
            }

            public function __toString(): string
            {
                return 'away';
            }
        });
        $this->send()->assertStatus(303);
        $this->get('/contact/')->assertSee('This could not be sent.')->assertDontSee('mail server');
    }

    public function test_a_page_that_was_open_for_too_long_gives_the_answers_back(): void
    {
        Mail::fake();
        // Laravel does not check a token in a test, unless it is told that this is not one.
        $this->app->bind(PreventRequestForgery::class, fn (Application $app): PreventRequestForgery => new class($app, $app->make(Encrypter::class)) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
        $this->send(more: ['_token' => 'from yesterday'])->assertStatus(303)->assertHeader('Location', '/contact/#form-enquiry');
        Mail::assertNothingSent();
        $this->get('/contact/')->assertSee('had been open for a long time')->assertSee('value="Mill Lane"', false);

        // Sending it again works, with the token that the page has now.
        $this->send(more: ['_token' => session()->token()]);
        Mail::assertSentCount(1);
    }
}
