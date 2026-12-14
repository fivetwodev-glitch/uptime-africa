<?php

namespace App\Services\Notifications;

use App\Enums\ChannelType;
use App\Enums\NotificationEvent;
use App\Enums\NotificationStatus;
use App\Jobs\SendIncidentAlert;
use App\Models\Incident;
use App\Models\NotificationChannel;
use App\Models\NotificationLog;
use App\Models\NotificationPreference;
use App\Services\WhatsApp\WhatsAppClient;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Prépare les alertes d'un incident : une ligne du journal par canal concerné,
 * puis un job d'envoi. L'index unique (incident, canal, événement) empêche
 * tout double envoi, même si la synchronisation repasse sur le même incident.
 */
class IncidentAlerts
{
    public function opened(Incident $incident): int
    {
        return $this->dispatch($incident, NotificationEvent::IncidentOpened);
    }

    public function resolved(Incident $incident): int
    {
        return $this->dispatch($incident, NotificationEvent::IncidentResolved);
    }

    private function dispatch(Incident $incident, NotificationEvent $event): int
    {
        $queued = 0;

        foreach ($this->channels($incident) as $channel) {
            $preference = $this->preference($channel, $incident->site_id);

            if ($preference !== null && ! $preference->is_active) {
                continue;
            }

            $wanted = $event === NotificationEvent::IncidentOpened
                ? ($preference?->notify_on_down ?? true)
                : ($preference?->notify_on_recovery ?? true);

            if (! $wanted) {
                continue;
            }

            // Retour en ligne : seulement si la panne a réellement été annoncée sur ce canal.
            if ($event === NotificationEvent::IncidentResolved && ! $this->openingWasSent($incident, $channel)) {
                continue;
            }

            $log = $this->createLog($incident, $channel, $event);

            if ($log === null) {
                continue; // déjà journalisé : anti-doublon
            }

            $delay = $event === NotificationEvent::IncidentOpened ? (int) ($preference?->delay_minutes ?? 0) : 0;
            try {
                SendIncidentAlert::dispatch($log->id)->delay($delay > 0 ? now()->addMinutes($delay) : null);
            } catch (Throwable $e) {
                // Un envoi en échec ne doit jamais interrompre la synchronisation des statuts.
                Log::warning('Alerte non transmise à la file', ['notification_log_id' => $log->id, 'error' => class_basename($e)]);
            }
            $queued++;
        }

        return $queued;
    }

    /** Canaux actifs de l'agence ; WhatsApp seulement si l'envoi est configuré sur le serveur. */
    private function channels(Incident $incident)
    {
        $types = WhatsAppClient::isConfigured() ? [ChannelType::Email, ChannelType::WhatsApp] : [ChannelType::Email];

        return NotificationChannel::withoutGlobalScopes()
            ->where('agency_id', $incident->agency_id)
            ->where('is_active', true)
            ->whereIn('type', $types)
            ->orderBy('id')
            ->get();
    }

    /** La préférence propre au site l'emporte sur la préférence « tous les sites ». */
    private function preference(NotificationChannel $channel, ?string $siteId): ?NotificationPreference
    {
        $preferences = NotificationPreference::withoutGlobalScopes()
            ->where('notification_channel_id', $channel->id)
            ->where(fn ($q) => $q->whereNull('site_id')->when($siteId, fn ($q) => $q->orWhere('site_id', $siteId)))
            ->get();

        return $preferences->firstWhere('site_id', $siteId) ?? $preferences->firstWhere('site_id', null);
    }

    private function openingWasSent(Incident $incident, NotificationChannel $channel): bool
    {
        return NotificationLog::withoutGlobalScopes()
            ->where('incident_id', $incident->id)
            ->where('notification_channel_id', $channel->id)
            ->where('event', NotificationEvent::IncidentOpened)
            ->where('status', NotificationStatus::Sent)
            ->exists();
    }

    private function createLog(Incident $incident, NotificationChannel $channel, NotificationEvent $event): ?NotificationLog
    {
        try {
            $log = new NotificationLog([
                'site_id' => $incident->site_id,
                'incident_id' => $incident->id,
                'notification_channel_id' => $channel->id,
                'channel_type' => $channel->type,
                'recipient' => $channel->destination,
                'event' => $event,
                'status' => NotificationStatus::Queued,
            ]);
            $log->agency_id = $incident->agency_id;
            $log->save();

            return $log;
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }
}
