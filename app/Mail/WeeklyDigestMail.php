<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class WeeklyDigestMail extends Mailable
{
    use Queueable;

    /**
     * @param  list<array{name: string, uptime: float|null, avgMs: int|null}>  $rows
     */
    public function __construct(public string $workspace, public array $rows, public int $incidents) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Your week in uptime: {$this->workspace}");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.weekly-digest');
    }
}
