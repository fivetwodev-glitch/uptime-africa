<?php

namespace Tests\Feature\Notifications;

use App\Enums\NotificationEvent;
use App\Enums\NotificationStatus;
use App\Models\Agency;
use App\Models\NotificationChannel;
use App\Models\NotificationLog;
use App\Models\Site;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Interface\InterfaceTestCase;

class WhatsAppAlertsTest extends InterfaceTestCase
{
    private const UR = 'https://api.uptimerobot.com/v3';

    private const WA = 'https://graph.facebook.com/v27.0/1234567890/messages';

    private const TOKEN = 'jeton-meta-factice-0000';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config([
            'uptime.uptimerobot.api_key' => 'cle-factice-de-test-0000',
            'uptime.whatsapp.enabled' => true,
            'uptime.whatsapp.api_version' => 'v27.0',
            'uptime.whatsapp.phone_number_id' => '1234567890',
            'uptime.whatsapp.access_token' => self::TOKEN,
        ]);
        Http::preventStrayRequests();
    }

    private function setUpAgency(): Site
    {
        $agency = Agency::factory()->create();
        NotificationChannel::forceCreate(['agency_id' => $agency->id, 'type' => 'whatsapp', 'destination' => '+2250701020304']);
        $site = $this->siteFor($agency, ['name' => 'Abundek', 'url' => 'https://abundek.shop', 'monitoring_provider' => 'uptime_robot', 'external_monitor_id' => '7']);
        $site->forceFill(['external_managed' => true, 'status' => 'up', 'sync_status' => 'synced'])->saveQuietly();

        return $site;
    }

    private function sync(string ...$statuses): void
    {
        $sequence = Http::fakeSequence(self::UR.'/monitors*');
        foreach ($statuses as $status) {
            $sequence->push(['nextLink' => null, 'data' => [[
                'id' => 7, 'friendlyName' => 'Abundek', 'url' => 'https://abundek.shop', 'type' => 'HTTP', 'status' => $status,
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

    public function test_outage_and_recovery_are_sent_as_approved_templates_with_bearer_token(): void
    {
        Http::fake([self::WA => Http::sequence()
            ->push(['messaging_product' => 'whatsapp', 'messages' => [['id' => 'wamid.OUVERT']]])
            ->push(['messaging_product' => 'whatsapp', 'messages' => [['id' => 'wamid.RETABLI']]])]);
        $this->setUpAgency();

        $this->sync('DOWN', 'DOWN', 'UP');

        Http::assertSent(fn (Request $r) => $r->url() === self::WA
            && $r->hasHeader('Authorization', 'Bearer '.self::TOKEN)
            && $r['to'] === '+2250701020304'
            && $r['type'] === 'template'
            && $r['template']['name'] === 'ua_site_hors_ligne'
            && $r['template']['language']['code'] === 'fr'
            && collect($r['template']['components'][0]['parameters'])->pluck('text', 'parameter_name')->only(['site', 'url'])->all() === ['site' => 'Abundek', 'url' => 'https://abundek.shop']
            && str_contains(collect($r['template']['components'][0]['parameters'])->firstWhere('parameter_name', 'cause')['text'], 'Connection Timeout'));
        Http::assertSent(fn (Request $r) => $r->url() === self::WA && $r['template']['name'] === 'ua_site_retabli'
            && collect($r['template']['components'][0]['parameters'])->pluck('parameter_name')->all() === ['site', 'url', 'duree']);

        $logs = $this->logs();
        $this->assertSame([NotificationEvent::IncidentOpened, NotificationEvent::IncidentResolved], $logs->pluck('event')->all());
        $this->assertSame(['wamid.OUVERT', 'wamid.RETABLI'], $logs->pluck('provider_message_id')->all());
        $this->assertTrue($logs->every(fn ($l) => $l->status === NotificationStatus::Sent));
    }

    public function test_template_error_fails_once_in_french_without_retry(): void
    {
        Http::fake([self::WA => Http::response(['error' => ['message' => '(#132001) Template name does not exist in the translation', 'code' => 132001]], 404)]);
        $this->setUpAgency();

        $this->sync('DOWN', 'DOWN');

        $log = $this->logs()->sole();
        $this->assertSame(NotificationStatus::Failed, $log->status);
        $this->assertSame(1, $log->attempts);
        $this->assertStringContainsString('Modèle WhatsApp introuvable', $log->error_message);
        Http::assertSentCount(3); // 2 synchronisations + 1 seul envoi WhatsApp
    }

    public function test_whatsapp_is_ignored_while_not_configured(): void
    {
        config(['uptime.whatsapp.access_token' => null]);
        $this->setUpAgency();

        $this->sync('DOWN', 'DOWN');

        $this->assertCount(0, $this->logs());
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'graph.facebook.com'));
    }

    public function test_token_never_reaches_logs_or_database(): void
    {
        Http::fake([self::WA => Http::response(['error' => ['message' => 'Invalid OAuth access token', 'code' => 190]], 401)]);
        $this->setUpAgency();
        $logFile = storage_path('logs/whatsapp-test.log');
        @unlink($logFile);
        config(['logging.default' => 'single', 'logging.channels.single.path' => $logFile]);

        $this->sync('DOWN', 'DOWN');

        $log = $this->logs()->sole();
        $this->assertStringContainsString('Jeton WhatsApp invalide', $log->error_message);
        $this->assertStringNotContainsString(self::TOKEN, json_encode(NotificationLog::withoutGlobalScopes()->get()->toArray()));
        $this->assertStringNotContainsString(self::TOKEN, (string) @file_get_contents($logFile));
        @unlink($logFile);
    }
}
