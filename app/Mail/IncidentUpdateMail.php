<?php

namespace App\Mail;

use App\Models\IncidentUpdate;
use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class IncidentUpdateMail extends Mailable
{
    use Queueable, SerializesModels;

    public bool $deleteWhenMissingModels = true;

    public string $unsubscribeUrl;

    public function __construct(public IncidentUpdate $update, public Subscriber $subscriber)
    {
        $this->unsubscribeUrl = route('subscribers.unsubscribe', $subscriber->token);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "[{$this->update->status->value}] {$this->update->incident->title}");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.incident-update');
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => "<{$this->unsubscribeUrl}>",
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }
}
