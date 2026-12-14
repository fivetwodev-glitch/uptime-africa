<?php

namespace App\Mail;

use App\Enums\NotificationEvent;
use App\Models\Incident;
use App\Support\Format;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Alerte de panne ou de retour en ligne d'un site. */
class IncidentAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Incident $incident, public NotificationEvent $event) {}

    public function envelope(): Envelope
    {
        $site = $this->incident->site->name;

        return new Envelope(
            subject: $this->isOpened()
                ? "[Hors ligne] {$site} ne répond plus"
                : "[Rétabli] {$site} est de nouveau en ligne",
        );
    }

    public function content(): Content
    {
        $site = $this->incident->site;

        return new Content(
            markdown: 'emails.incident-alert',
            with: [
                'opened' => $this->isOpened(),
                'siteName' => $site->name,
                'siteUrl' => $site->url,
                'cause' => $this->incident->description,
                'startedAt' => Format::datetime($this->incident->started_at),
                'resolvedAt' => Format::datetime($this->incident->resolved_at),
                'duration' => Format::duration($this->incident->duration_seconds),
                'incidentUrl' => route('incidents.show', $this->incident),
            ],
        );
    }

    private function isOpened(): bool
    {
        return $this->event === NotificationEvent::IncidentOpened;
    }
}
