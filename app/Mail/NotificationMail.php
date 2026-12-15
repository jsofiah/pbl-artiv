<?php

namespace App\Mail;

use App\Models\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Notification $notification) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->notification->title . ' — Artiv');
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.notification',
            with: [
                'title' => $this->notification->title,
                'body'  => $this->notification->body,
                'url'   => url($this->notification->data['url'] ?? '/'),
            ],
        );
    }
}