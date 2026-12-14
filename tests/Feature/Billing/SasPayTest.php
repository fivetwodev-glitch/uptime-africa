<?php

namespace Tests\Feature\Billing;

use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Agency;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\Gateways\SasPayGateway;
use App\Services\Billing\PlanLimits;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Interface\InterfaceTestCase;

class SasPayTest extends InterfaceTestCase
{
    private const BASE = 'https://api.saspay.test/api/v1';

    private const SECRET = 'whsec_test_secret';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'billing.default_gateway' => 'saspay',
            'billing.saspay.base_url' => self::BASE,
            'billing.saspay.api_key' => 'sk_test_123',
            'billing.saspay.webhook_secret' => self::SECRET,
        ]);
    }

    /** Agence en essai Starter, Pro au tarif validé ; renvoie [admin, paiement en attente]. */
    private function pendingProPayment(): array
    {
        $agency = Agency::factory()->create(['country_code' => 'bj', 'contact_phone' => '+229 97 50 50 50']);
        Subscription::withoutGlobalScopes()->where('agency_id', $agency->id)
            ->update(['plan_id' => Plan::where('code', 'starter')->value('id'), 'status' => SubscriptionStatus::Trialing->value]);
        app(PlanLimits::class)->forget($agency);
        $pro = Plan::where('code', 'pro')->firstOrFail();
        $pro->forceFill(['monthly_price_xof' => 15000, 'price_validated' => true])->save();
        $admin = $this->userFor($agency);

        Http::fake([self::BASE.'/checkout-sessions/' => Http::response(['success' => true, 'code' => 201, 'data' => [
            'id' => 'cs_1', 'slug' => 'abc', 'checkout_url' => 'https://pay.saspay.me/c/abc',
        ]])]);

        $this->actingAs($admin)->post(route('subscription.request'), ['plan_id' => $pro->id, 'billing_period' => 'monthly'])
            ->assertRedirect('https://pay.saspay.me/c/abc');

        return [$admin, Payment::withoutGlobalScopes()->sole()];
    }

    private function signedWebhook(array $payload, ?int $timestamp = null, ?string $secret = null)
    {
        $body = json_encode($payload);
        $ts = (string) ($timestamp ?? time());
        $sig = hash_hmac('sha256', $ts.'.'.$body, $secret ?? self::SECRET);

        return $this->call('POST', route('webhooks.saspay'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_TIMESTAMP' => $ts,
            'HTTP_X_WEBHOOK_SIGNATURE' => $sig,
            'HTTP_X_WEBHOOK_EVENT' => $payload['event'] ?? '',
        ], $body);
    }

    private function verifyResponse(string $status, string $amount = '15000.00'): array
    {
        return ['success' => true, 'code' => 200, 'data' => ['id' => 'pay_9', 'status' => $status, 'amount' => $amount, 'net_amount' => $amount, 'currency' => 'XOF', 'network' => 'mtn_bj']];
    }

    public function test_request_opens_a_saspay_checkout_with_decimal_amount_and_server_side_key(): void
    {
        [, $payment] = $this->pendingProPayment();

        $this->assertSame('saspay', $payment->provider);
        $this->assertSame('cs_1', $payment->metadata['saspay_session_id']);
        Http::assertSent(function (HttpRequest $request) use ($payment) {
            return $request->url() === self::BASE.'/checkout-sessions/'
                && $request->hasHeader('Authorization', 'Bearer sk_test_123')
                && $request->hasHeader('Idempotency-Key', 'uptime-checkout-'.$payment->id)
                && $request['amount'] === '15000.00'
                && $request['currency'] === 'XOF'
                && $request['country'] === 'BJ'
                && $request['customer_phone'] === '+22997505050'
                && $request['metadata']['uptime_payment_id'] === (string) $payment->id
                && str_contains($request['return_url'], '/abonnement/paiements/'.$payment->id.'/retour');
        });
    }

    public function test_country_outside_xof_zone_or_local_phone_is_left_to_the_customer(): void
    {
        $this->assertNull(SasPayGateway::xofCountry('CM'));
        $this->assertNull(SasPayGateway::xofCountry(null));
        $this->assertSame('SN', SasPayGateway::xofCountry(' sn '));
        $this->assertNull(SasPayGateway::phone('07 07 07 07'));
        $this->assertSame('+2250707070707', SasPayGateway::phone('+225 07-07-07-07-07'));
    }

    public function test_super_admin_has_nothing_to_confirm_for_an_online_payment(): void
    {
        [, $payment] = $this->pendingProPayment();

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.subscriptions'))
            ->assertOk()
            ->assertSee('activera automatiquement')
            ->assertDontSee(route('admin.payments.confirm', $payment), false);
    }

    public function test_clicking_choose_twice_reuses_the_same_request_and_payment_link(): void
    {
        [$admin, $payment] = $this->pendingProPayment();
        $pro = Plan::where('code', 'pro')->firstOrFail();

        $this->actingAs($admin)->post(route('subscription.request'), ['plan_id' => $pro->id, 'billing_period' => 'monthly'])
            ->assertRedirect('https://pay.saspay.me/c/abc');

        $this->assertSame(1, Payment::withoutGlobalScopes()->count());
        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);
        Http::assertSentCount(1);
    }

    public function test_payment_on_a_replaced_request_still_activates_the_paid_plan_automatically(): void
    {
        [$admin, $payment] = $this->pendingProPayment();
        // L'agence choisit ensuite Business : la demande Pro est remplacée…
        $business = Plan::where('code', 'business')->firstOrFail();
        $business->forceFill(['monthly_price_xof' => 40000, 'price_validated' => true])->save();
        Http::fake([self::BASE.'/checkout-sessions/' => Http::response(['success' => true, 'data' => ['id' => 'cs_2', 'slug' => 'def', 'checkout_url' => 'https://pay.saspay.me/c/def']])]);
        $this->actingAs($admin)->post(route('subscription.request'), ['plan_id' => $business->id, 'billing_period' => 'monthly']);
        $this->assertSame(PaymentStatus::Cancelled, $payment->refresh()->status);

        // … mais elle paie quand même l'ancien lien Pro : SasPay confirme.
        Http::fake([self::BASE.'/payments/pay_9/verify/' => Http::response($this->verifyResponse('SUCCESS'))]);
        $payload = ['event' => 'transaction.success', 'data' => ['id' => 'pay_9', 'metadata' => ['uptime_payment_id' => (string) $payment->id]]];
        $this->signedWebhook($payload)->assertOk();

        $this->assertSame(PaymentStatus::Paid, $payment->refresh()->status);
        $active = Subscription::withoutGlobalScopes()->where('agency_id', $payment->agency_id)->where('status', 'active')->sole();
        $this->assertSame('pro', $active->plan->code);
        $this->assertSame(0, Payment::withoutGlobalScopes()->where('status', PaymentStatus::Pending->value)->count());
    }

    public function test_verified_webhook_activates_the_plan_once(): void
    {
        [, $payment] = $this->pendingProPayment();
        Http::fake([self::BASE.'/payments/pay_9/verify/' => Http::response($this->verifyResponse('SUCCESS'))]);

        $payload = ['event' => 'transaction.success', 'data' => ['id' => 'pay_9', 'metadata' => ['uptime_payment_id' => (string) $payment->id]]];
        $this->signedWebhook($payload)->assertOk();
        $this->signedWebhook($payload)->assertOk(); // relivraison : idempotent

        $payment->refresh();
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame('pay_9', $payment->provider_reference);
        $this->assertSame('pro', Subscription::withoutGlobalScopes()->where('agency_id', $payment->agency_id)->whereNotNull('current_marker')->first()->plan->code);
        $this->assertSame(1, Subscription::withoutGlobalScopes()->where('agency_id', $payment->agency_id)->where('status', 'active')->count());
    }

    public function test_webhook_without_valid_signature_or_too_old_is_rejected(): void
    {
        [, $payment] = $this->pendingProPayment();
        $payload = ['event' => 'transaction.success', 'data' => ['id' => 'pay_9', 'metadata' => ['uptime_payment_id' => (string) $payment->id]]];

        $this->signedWebhook($payload, secret: 'mauvais')->assertStatus(401);
        $this->signedWebhook($payload, timestamp: time() - 600)->assertStatus(401);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_saspay_url_check_gets_200_without_processing_anything(): void
    {
        config(['billing.saspay.webhook_secret' => '']);
        [, $payment] = $this->pendingProPayment();

        $this->get('/webhooks/saspay')->assertOk();
        $this->postJson('/webhooks/saspay', ['event' => 'webhook.test'])->assertOk();
        $this->postJson('/webhooks/saspay', [])->assertOk();
        // Un événement de transaction reste refusé sans signature valide.
        $this->postJson('/webhooks/saspay', ['event' => 'transaction.success', 'data' => ['id' => 'pay_9', 'metadata' => ['uptime_payment_id' => (string) $payment->id]]])->assertStatus(401);

        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);
    }

    public function test_webhook_claiming_success_is_not_trusted_without_api_verification(): void
    {
        [, $payment] = $this->pendingProPayment();
        Http::fake([self::BASE.'/payments/pay_9/verify/' => Http::response($this->verifyResponse('PENDING'))]);

        $this->signedWebhook(['event' => 'transaction.success', 'data' => ['id' => 'pay_9', 'metadata' => ['uptime_payment_id' => (string) $payment->id]]])->assertOk();

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_underpaid_amount_is_not_activated(): void
    {
        [, $payment] = $this->pendingProPayment();
        Http::fake([self::BASE.'/payments/pay_9/verify/' => Http::response($this->verifyResponse('SUCCESS', '100.00'))]);

        $this->signedWebhook(['event' => 'transaction.success', 'data' => ['id' => 'pay_9', 'metadata' => ['uptime_payment_id' => (string) $payment->id]]])->assertOk();

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_failed_payment_keeps_the_request_open_for_a_new_attempt(): void
    {
        [$admin, $payment] = $this->pendingProPayment();
        Http::fake([self::BASE.'/payments/pay_9/verify/' => Http::response($this->verifyResponse('FAILED'))]);

        $this->signedWebhook(['event' => 'transaction.failed', 'data' => ['id' => 'pay_9', 'metadata' => ['uptime_payment_id' => (string) $payment->id]]])->assertOk();

        $payment->refresh();
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertArrayNotHasKey('saspay_session_id', $payment->metadata);
        $this->actingAs($admin)->get(route('subscription.show'))->assertOk()->assertSee('Payer maintenant');
    }

    public function test_return_page_verifies_with_saspay_before_activating(): void
    {
        [$admin, $payment] = $this->pendingProPayment();
        Http::fake([
            self::BASE.'/checkout-sessions/cs_1/status/' => Http::response(['success' => true, 'data' => ['status' => 'PAID', 'payment_id' => 'pay_9']]),
            self::BASE.'/payments/pay_9/verify/' => Http::response($this->verifyResponse('SUCCESS')),
        ]);

        $this->actingAs($admin)->get(route('subscription.saspay.return', $payment))
            ->assertRedirect(route('subscription.show'))
            ->assertSessionHas('status', fn ($m) => str_contains($m, 'confirmé'));

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
    }

    public function test_reconcile_command_confirms_pending_payments(): void
    {
        [, $payment] = $this->pendingProPayment();
        Http::fake([
            self::BASE.'/checkout-sessions/cs_1/status/' => Http::response(['success' => true, 'data' => ['payment_id' => 'pay_9']]),
            self::BASE.'/payments/pay_9/verify/' => Http::response($this->verifyResponse('SUCCESS')),
        ]);

        $this->artisan('billing:saspay-reconcile')->assertSuccessful();

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
    }

    public function test_another_agency_cannot_open_or_check_a_payment(): void
    {
        $intruder = $this->userFor(Agency::factory()->create());
        [, $payment] = $this->pendingProPayment();

        $this->actingAs($intruder)->post(route('subscription.saspay.pay', $payment))->assertNotFound();
        $this->actingAs($intruder)->get(route('subscription.saspay.return', $payment))->assertNotFound();
    }

    public function test_without_api_key_the_manual_flow_is_used(): void
    {
        config(['billing.saspay.api_key' => '']);
        $agency = Agency::factory()->create();
        Plan::where('code', 'pro')->firstOrFail()->forceFill(['monthly_price_xof' => 15000, 'price_validated' => true])->save();
        Http::fake();

        $this->actingAs($this->userFor($agency))->post(route('subscription.request'), ['plan_id' => Plan::where('code', 'pro')->value('id'), 'billing_period' => 'monthly'])
            ->assertSessionHas('status');

        $this->assertSame('manual', Payment::withoutGlobalScopes()->sole()->provider);
        Http::assertNothingSent();
    }
}
