<?php

namespace App\Services\Otp;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A short plain message. */
class TextMail extends Mailable
{
    public function __construct(public string $heading, public string $text, public string $fromAddress, public string $fromName) {}

    public function envelope(): Envelope
    {
        return new Envelope(from: new Address($this->fromAddress, $this->fromName), subject: $this->heading);
    }

    public function content(): Content
    {
        return new Content(htmlString: '<p>'.e($this->text).'</p>');
    }
}
