<?php

namespace Tests\Feature\Notifications;

use App\Enums\NotificationEvent;
use App\Enums\NotificationStatus;
use App\Jobs\SendIncidentAlert;
use App\Mail\IncidentAlertMail;
use App\Models\Agency;
use App\Models\Incident;
use App\Models\NotificationChannel;
use App\Models\NotificationLog;
use App\Models\NotificationPreference;
use App\Models\Site;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\Feature\Interface\InterfaceTestCase;

class IncidentAlertsTest extends InterfaceTestCase
{
    private const API = 'https://api.uptimerobot.com/v3';

    protected function setUp(): void
    {
        parent::setUp();
        config(['uptime.uptimerobot.api_key' => 'cle-factice-de-test-0000']);
        Http::preventStrayRequests();
    }

    private function linkedSite(Agency $agency, string $status = 'up'): Site
    {
        $site = $this->siteFor($agency, ['name' => 'Boutique Abidjan', 'url' => 'https://boutique.exemple.ci', 'monitoring_provider' => 'uptime_robot', 'external_monitor_id' => '7']);
        $site->forceFill(['external_managed' => true, 'status' => $status, 'sync_status' => 'synced'])->saveQuietly();

        return $site->fresh();
    }

    /** Une page de moniteurs par synchronisation, dans l'ordre donné. */
    private function syncWith(string ...$statuses): void
    {
        $sequence = Http::fakeSequence(self::API.'/monitors*');
        foreach ($statuses as $status) {
            $sequence->push(['nextLink' => null, 'data' => [[
                'id' => 7, 'friendlyName' => 'Boutique', 'url' => 'https://boutique.exemple.ci', 'type' => 'HTTP',
                'status' => $status, 'interval' => 300, 'timeout' => 10,
                'lastIncident' => $status === 'DOWN' ? ['reason' => 'Connection Timeout', 'startedAt' => now()->subMinutes(6)->toIso8601String()] : null,
            ]]]);
        }
        foreach ($statuses as $_) {
            $this->artisan('uptimerobot:sync')->assertSuccessful();
        }
    }

    private function logs(): Collection
    {
        return NotificationLog::withoutGlobalScopes()->orderBy('id')->get();
    }

    public function test_first_failure_alone_sends_nothing(): void
    {
        Mail::fake();
        $agency = Agency::factory()->create();
        $this->channelFor($agency);
        $this->linkedSite($agency);

        $this->syncWith('DOWN');

        Mail::assertNothingSent();
        $this->assertCount(0, $this->logs());
    }

    public function test_incident_after_two_failures_alerts_active_email_channels_of_the_agency_only(): void
    {
        Mail::fake();
        $agency = Agency::factory()->create();
        $this->channelFor($agency, 'ops@agence.ci');
        $this->channelFor($agency, 'inactif@agence.ci')->forceFill(['is_active' => false])->save();
        NotificationChannel::forceCreate(['agency_id' => $agency->id, 'type' => 'whatsapp', 'destination' => '+2250701020304']);
        $this->channelFor(Agency::factory()->create(), 'autre@agence.ci');
        $site = $this->linkedSite($agency);

        $this->syncWith('DOWN', 'DOWN', 'DOWN');

        $incident = Incident::withoutGlobalScopes()->where('site_id', $site->id)->sole();
        $this->assertSame(3, $incident->fresh()->confirmed_failures);
        Mail::assertSent(IncidentAlertMail::class, 1);
        Mail::assertSent(IncidentAlertMail::class, fn (IncidentAlertMail $m) => $m->hasTo('ops@agence.ci')
            && $m->event === NotificationEvent::IncidentOpened
            && str_contains($m->envelope()->subject, 'Boutique Abidjan'));

        $log = $this->logs()->sole();
        $this->assertSame(NotificationStatus::Sent, $log->status);
        $this->assertSame($agency->id, $log->agency_id);
        $this->assertSame($incident->id, $log->incident_id);
        $this->assertSame(1, $log->attempts);
        $this->assertNotNull($log->sent_at);
    }

    public function test_recovery_is_announced_once_after_an_announced_outage(): void
    {
        Mail::fake();
        $agency = Agency::factory()->create();
        $this->channelFor($agency, 'ops@agence.ci');
        $this->linkedSite($agency);

        $this->syncWith('DOWN', 'DOWN', 'UP', 'UP');

        Mail::assertSent(IncidentAlertMail::class, 2);
        Mail::assertSent(IncidentAlertMail::class, fn (IncidentAlertMail $m) => $m->event === NotificationEvent::IncidentResolved
            && str_contains($m->envelope()->subject, 'de nouveau en ligne'));
        $this->assertSame(
            [NotificationEvent::IncidentOpened, NotificationEvent::IncidentResolved],
            $this->logs()->pluck('event')->all(),
        );
    }

    public function test_preferences_can_mute_a_site_or_the_recovery_message(): void
    {
        Mail::fake();
        $agency = Agency::factory()->create();
        $muted = $this->channelFor($agency, 'muet@agence.ci');
        $noRecovery = $this->channelFor($agency, 'pannes@agence.ci');
        $site = $this->linkedSite($agency);
        NotificationPreference::forceCreate(['agency_id' => $agency->id, 'notification_channel_id' => $muted->id, 'site_id' => null, 'notify_on_down' => true]);
        NotificationPreference::forceCreate(['agency_id' => $agency->id, 'notification_channel_id' => $muted->id, 'site_id' => $site->id, 'notify_on_down' => false, 'notify_on_recovery' => false]);
        NotificationPreference::forceCreate(['agency_id' => $agency->id, 'notification_channel_id' => $noRecovery->id, 'site_id' => null, 'notify_on_recovery' => false]);

        $this->syncWith('DOWN', 'DOWN', 'UP');

        Mail::assertSent(IncidentAlertMail::class, 1);
        Mail::assertSent(IncidentAlertMail::class, fn (IncidentAlertMail $m) => $m->hasTo('pannes@agence.ci') && $m->event === NotificationEvent::IncidentOpened);
    }

    public function test_delayed_alert_is_skipped_when_the_site_recovers_first(): void
    {
        Queue::fake();
        Mail::fake();
        $agency = Agency::factory()->create();
        $channel = $this->channelFor($agency, 'ops@agence.ci');
        NotificationPreference::forceCreate(['agency_id' => $agency->id, 'notification_channel_id' => $channel->id, 'site_id' => null, 'delay_minutes' => 15]);
        $this->linkedSite($agency);

        $this->syncWith('DOWN', 'DOWN', 'UP');

        Queue::assertPushed(SendIncidentAlert::class, fn (SendIncidentAlert $job) => $job->delay !== null);
        $log = $this->logs()->sole();
        (new SendIncidentAlert($log->id))->handle();

        Mail::assertNothingSent();
        $this->assertSame(NotificationStatus::Skipped, $log->fresh()->status);
        $this->assertStringContainsString('revenu en ligne', $log->fresh()->error_message);
    }

    public function test_mail_failure_is_logged_in_french_and_never_breaks_the_sync(): void
    {
        Mail::shouldReceive('to')->andThrow(new RuntimeException('Connexion SMTP refusée'));
        $agency = Agency::factory()->create();
        $this->channelFor($agency, 'ops@agence.ci');
        $site = $this->linkedSite($agency);

        $this->syncWith('DOWN', 'DOWN');

        $this->assertSame('down', $site->fresh()->status->value);
        $log = $this->logs()->sole();
        $this->assertSame(NotificationStatus::Failed, $log->status);
        $this->assertStringContainsString('Envoi de l\'e-mail impossible', $log->error_message);
    }
}
