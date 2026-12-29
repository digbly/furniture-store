<?php

namespace Modules\Ecommerce\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OrderNotification extends Mailable
{
    public function __construct(
        public string $subjectLine,
        public string $bodyText
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        $escaped = htmlspecialchars($this->bodyText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return new Content(
            htmlString: '<div style="font-family:sans-serif;font-size:14px;line-height:1.5;white-space:pre-line">'.$escaped.'</div>',
        );
    }
}
