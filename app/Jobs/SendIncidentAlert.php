<?php

namespace App\Jobs;

use App\Enums\ChannelType;
use App\Enums\NotificationEvent;
use App\Enums\NotificationStatus;
use App\Mail\IncidentAlertMail;
use App\Models\Incident;
use App\Models\NotificationLog;
use App\Services\WhatsApp\WhatsAppClient;
use App\Services\WhatsApp\WhatsAppException;
use App\Support\Format;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Envoie une alerte e-mail déjà inscrite au journal et met la ligne à jour. */
class SendIncidentAlert implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    /** Attente entre deux essais (secondes). */
    public array $backoff = [60, 300];

    public function __construct(public int $logId) {}

    public function handle(): void
    {
        $log = NotificationLog::withoutGlobalScopes()->find($this->logId);

        if ($log === null || $log->status !== NotificationStatus::Queued) {
            return;
        }

        $incident = $log->incident_id ? Incident::withoutGlobalScopes()->with(['site' => fn ($q) => $q->withoutGlobalScopes()])->find($log->incident_id) : null;

        if ($incident === null || $incident->site === null) {
            $this->finish($log, NotificationStatus::Skipped, 'Incident ou site supprimé avant l\'envoi.');

            return;
        }

        // Délai anti-micro-coupure : la panne est finie, inutile d'alerter.
        if ($log->event === NotificationEvent::IncidentOpened && $incident->resolved_at !== null) {
            $this->finish($log, NotificationStatus::Skipped, 'Site revenu en ligne avant la fin du délai d\'alerte.');

            return;
        }

        $log->attempts++;

        if ($log->channel_type === ChannelType::WhatsApp) {
            $this->sendWhatsApp($log, $incident);

            return;
        }

        try {
            $sent = Mail::to($log->recipient)->send(new IncidentAlertMail($incident, $log->event));
            $log->provider_message_id = $sent?->getMessageId() ? mb_substr($sent->getMessageId(), 0, 191) : null;
            $log->error_message = null;
            $log->sent_at = now();
            $this->finish($log, NotificationStatus::Sent);
        } catch (Throwable $e) {
            $log->error_message = mb_substr('Envoi de l\'e-mail impossible : '.$e->getMessage(), 0, 500);
            $log->saveQuietly();
            Log::warning('Alerte e-mail non envoyée', ['notification_log_id' => $log->id, 'attempt' => $log->attempts, 'error' => class_basename($e)]);

            throw $e; // la file réessaie selon $tries / $backoff
        }
    }

    private function sendWhatsApp(NotificationLog $log, Incident $incident): void
    {
        $opened = $log->event === NotificationEvent::IncidentOpened;
        $site = $incident->site;
        $parameters = $opened
            ? ['site' => $site->name, 'url' => $site->url, 'debut' => Format::datetime($incident->started_at), 'cause' => $incident->description ?: 'non précisée']
            : ['site' => $site->name, 'url' => $site->url, 'duree' => Format::duration($incident->duration_seconds)];
        $template = (string) config('uptime.whatsapp.templates.'.($opened ? 'incident_opened' : 'incident_resolved'));

        try {
            $log->provider_message_id = mb_substr(app(WhatsAppClient::class)->sendTemplate($log->recipient, $template, $parameters), 0, 191);
            $log->error_message = null;
            $log->sent_at = now();
            $this->finish($log, NotificationStatus::Sent);
        } catch (WhatsAppException $e) {
            if (! $e->retryable) {
                $this->finish($log, NotificationStatus::Failed, $e->getMessage());

                return; // numéro, modèle ou jeton à corriger : inutile de réessayer
            }

            $log->error_message = mb_substr($e->getMessage(), 0, 500);
            $log->saveQuietly();

            throw $e;
        }
    }

    public function failed(?Throwable $e): void
    {
        $log = NotificationLog::withoutGlobalScopes()->find($this->logId);

        if ($log !== null && $log->status === NotificationStatus::Queued) {
            $this->finish($log, NotificationStatus::Failed, $log->error_message ?? 'Envoi abandonné après plusieurs essais.');
        }
    }

    private function finish(NotificationLog $log, NotificationStatus $status, ?string $error = null): void
    {
        $log->status = $status;
        if ($error !== null) {
            $log->error_message = mb_substr($error, 0, 500);
        }
        $log->saveQuietly();
    }
}
