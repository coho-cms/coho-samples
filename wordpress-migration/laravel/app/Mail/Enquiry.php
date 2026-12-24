<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** What somebody typed into a form, as words. Replying to it replies to them. */
final class Enquiry extends Mailable
{
    /** @param list<array{label: string, answer: string}> $lines */
    public function __construct(
        public readonly string $title,
        public readonly string $page,
        public readonly array $lines,
        public readonly ?string $sender,
    )
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: $this->sender === null ? [] : [new Address($this->sender)],
            subject: "{$this->title}, from {$this->page}",
        );
    }

    public function content(): Content
    {
        return new Content(text: 'mail.enquiry');
    }
}
