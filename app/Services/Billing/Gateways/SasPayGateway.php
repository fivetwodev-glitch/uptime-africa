<?php

namespace App\Services\Billing\Gateways;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * SasPay (Mobile Money et carte, Afrique de l'Ouest) : page de paiement hébergée.
 *
 * Règles du guide d'intégration SasPay (https://api.saspay.me/api/v1) appliquées ici :
 * - clé « Authorization: Bearer sk_… » lue côté serveur uniquement, jamais journalisée ;
 * - montants en chaînes décimales (« 15000.00 ») ;
 * - POST /checkout-sessions/ renvoie { id, slug, checkout_url } ; suivi par GET /checkout-sessions/{id}/status/ ;
 * - seul GET /payments/{payment_id}/verify/ avec le statut SUCCESS autorise l'activation
 *   (une redirection ou un webhook seuls ne prouvent rien) ;
 * - webhook : X-Webhook-Timestamp (300 s max) et X-Webhook-Signature = HMAC-SHA256 hex de « {timestamp}.{corps brut} ».
 *
 * La forme exacte du champ « data » des événements n'étant pas garantie, l'identifiant du
 * paiement SasPay est cherché dans plusieurs champs, puis toujours re-vérifié auprès de l'API.
 */
class SasPayGateway implements PaymentGateway
{
    public function code(): string
    {
        return 'saspay';
    }

    public function label(): string
    {
        return 'Paiement en ligne SasPay (Mobile Money, carte)';
    }

    public function isConfigured(): bool
    {
        return $this->apiKey() !== '';
    }

    public function isOnline(): bool
    {
        return true;
    }

    /** Pays de la zone XOF (UEMOA) acceptés par SasPay pour un encaissement en FCFA. */
    private const XOF_COUNTRIES = ['BJ', 'BF', 'CI', 'GW', 'ML', 'NE', 'SN', 'TG'];

    public static function xofCountry(?string $code): ?string
    {
        $code = strtoupper(trim((string) $code));

        return in_array($code, self::XOF_COUNTRIES, true) ? $code : null;
    }

    /** Numéro au format international (+225…), sinon rien : le client le saisira sur la page. */
    public static function phone(?string $phone): ?string
    {
        $digits = preg_replace('/[^\d+]/', '', (string) $phone);

        return preg_match('/^\+\d{8,15}$/', $digits) ? $digits : null;
    }

    /** Crée une session de paiement hébergée et renvoie son URL (réutilisée si déjà créée). */
    public function checkoutUrl(Payment $payment): ?string
    {
        $meta = $payment->metadata ?? [];
        if (! empty($meta['saspay_checkout_url']) && ! empty($meta['saspay_session_id'])) {
            return $meta['saspay_checkout_url'];
        }

        $payment->loadMissing('subscription.plan', 'agency');
        $user = auth()->user();
        $body = array_filter([
            'amount' => self::decimal($payment->amount_xof),
            'currency' => 'XOF',
            'description' => 'Uptime Africa · '.($payment->subscription?->plan?->name ?? 'Abonnement').' · paiement n°'.$payment->id,
            'customer_email' => $user?->email ?? $payment->agency?->contact_email,
            'customer_name' => $user?->name ?? $payment->agency?->name ?? 'Client Uptime Africa',
            // Pays de l'agence : la page SasPay propose directement ses réseaux Mobile Money
            // (sans ce champ, elle s'ouvre sur le premier pays de la liste).
            'country' => self::xofCountry($payment->agency?->country_code),
            'customer_phone' => self::phone($payment->agency?->contact_phone),
            'return_url' => route('subscription.saspay.return', $payment),
            'fee_charge_mode' => config('billing.saspay.fee_charge_mode'),
            'metadata' => ['uptime_payment_id' => (string) $payment->id],
        ], fn ($v) => $v !== null && $v !== '');

        $data = $this->call('post', '/checkout-sessions/', $body, ['Idempotency-Key' => 'uptime-checkout-'.$payment->id]);
        $url = $data['checkout_url'] ?? null;
        if (! is_string($url) || ! str_starts_with($url, 'https://') || empty($data['id'])) {
            throw new RuntimeException('Réponse SasPay inattendue : pas de lien de paiement.');
        }

        $payment->forceFill(['metadata' => $meta + [
            'saspay_session_id' => (string) $data['id'],
            'saspay_checkout_url' => $url,
        ]])->save();

        return $url;
    }

    public function handleWebhook(Request $request): ?GatewayResult
    {
        // Un événement qui ne concerne pas une transaction (test de l'URL par SasPay
        // à la création du webhook, ping…) ne déclenche aucun traitement : on répond
        // 200 sans rien lire, même avant que le secret soit connu.
        $event = (string) ($request->header('X-Webhook-Event') ?: $request->input('event'));
        if (! in_array($event, ['transaction.success', 'transaction.failed', 'transaction.cancelled'], true)) {
            return null;
        }

        if (! $this->signatureIsValid($request)) {
            Log::channel('security')->warning('Webhook SasPay : signature ou horodatage invalide.', ['ip' => $request->ip()]);

            throw new InvalidWebhookSignature;
        }

        $data = (array) $request->input('data', []);
        $payment = $this->findPayment($data);
        $saspayId = $this->firstString($data, ['payment_id', 'transaction_id', 'id']);

        if (! $payment || ! $saspayId) {
            Log::channel('monitoring')->warning('Webhook SasPay : paiement introuvable.', ['event' => $event]);

            return null;
        }

        return $this->verify($payment, $saspayId);
    }

    /**
     * Rapprochement sans webhook (retour du client, tâche planifiée) : statut de la session,
     * puis vérification du paiement SasPay associé.
     */
    public function reconcile(Payment $payment): ?GatewayResult
    {
        $sessionId = $payment->metadata['saspay_session_id'] ?? null;
        if (! $sessionId || $payment->status !== PaymentStatus::Pending) {
            return null;
        }

        $session = $this->call('get', '/checkout-sessions/'.rawurlencode($sessionId).'/status/');
        $saspayId = $this->firstString($session, ['payment_id', 'transaction_id'])
            ?? $this->firstString((array) ($session['payment'] ?? []), ['id'])
            ?? $this->firstString((array) ($session['transaction'] ?? []), ['id']);

        return $saspayId ? $this->verify($payment, $saspayId) : null;
    }

    /** GET /payments/{id}/verify/ : seule source de vérité pour activer un abonnement. */
    public function verify(Payment $payment, string $saspayId): ?GatewayResult
    {
        $data = $this->call('get', '/payments/'.rawurlencode($saspayId).'/verify/');

        $status = match (strtoupper((string) ($data['status'] ?? ''))) {
            'SUCCESS' => PaymentStatus::Paid,
            'FAILED', 'CANCELLED' => PaymentStatus::Failed,
            default => null,
        };
        if (! $status) {
            return null;
        }

        $currency = strtoupper((string) ($data['currency'] ?? 'XOF'));
        $amount = $this->amountOf($data);
        if ($status === PaymentStatus::Paid && ($currency !== 'XOF' || ($amount !== null && $amount < $payment->amount_xof))) {
            Log::channel('security')->warning('SasPay : montant ou devise incohérents, paiement non activé.', [
                'payment_id' => $payment->id, 'expected' => $payment->amount_xof, 'amount' => $amount, 'currency' => $currency,
            ]);

            return null;
        }

        return new GatewayResult(
            paymentId: $payment->id,
            status: $status,
            providerReference: $saspayId,
            method: $this->firstString($data, ['network', 'method', 'payment_method']),
            amountXof: $amount,
            metadata: array_filter(['net_amount' => $data['net_amount'] ?? null, 'charged' => $data['charged'] ?? null]),
        );
    }

    public function signatureIsValid(Request $request): bool
    {
        $secret = (string) config('billing.saspay.webhook_secret');
        $timestamp = (string) $request->header('X-Webhook-Timestamp');
        $signature = strtolower((string) $request->header('X-Webhook-Signature'));

        if ($secret === '' || ! ctype_digit($timestamp) || $signature === '') {
            return false;
        }
        if (abs(time() - (int) $timestamp) > (int) config('billing.saspay.webhook_tolerance', 300)) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);

        return hash_equals($expected, $signature);
    }

    public static function decimal(int $xof): string
    {
        return $xof.'.00';
    }

    private function findPayment(array $data): ?Payment
    {
        $metadata = (array) ($data['metadata'] ?? []);
        $id = $metadata['uptime_payment_id'] ?? null;
        if (is_scalar($id) && ctype_digit((string) $id)) {
            return Payment::withoutGlobalScopes()->where('provider', $this->code())->find((int) $id);
        }

        $session = $this->firstString($data, ['checkout_session_id', 'checkout_session', 'session_id']);

        return $session
            ? Payment::withoutGlobalScopes()->where('provider', $this->code())->where('metadata->saspay_session_id', $session)->first()
            : null;
    }

    private function amountOf(array $data): ?int
    {
        foreach (['amount', 'net_amount'] as $key) {
            if (isset($data[$key]) && is_numeric($data[$key])) {
                return (int) floor((float) $data[$key]);
            }
        }

        return null;
    }

    private function firstString(array $data, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && is_scalar($data[$key]) && (string) $data[$key] !== '') {
                return (string) $data[$key];
            }
        }

        return null;
    }

    private function apiKey(): string
    {
        return trim((string) config('billing.saspay.api_key'));
    }

    /** Appel authentifié ; renvoie « data » de l'enveloppe { success, data, code }. */
    private function call(string $method, string $path, array $body = [], array $headers = []): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('SasPay n\'est pas configuré (SASPAY_API_KEY).');
        }

        try {
            $response = $this->http()->withHeaders($headers)->send(strtoupper($method), ltrim($path, '/'), $method === 'get' ? [] : ['json' => $body]);
        } catch (ConnectionException $e) {
            throw new RuntimeException('SasPay injoignable. Réessayez dans un instant.', 0, $e);
        }

        $json = (array) $response->json();
        if ($response->failed() || ($json['success'] ?? true) === false) {
            $code = $json['error']['code'] ?? null;
            Log::channel('monitoring')->warning('Appel SasPay en échec.', ['path' => $path, 'status' => $response->status(), 'code' => $code]);

            throw new RuntimeException(match (true) {
                $response->status() === 401 => 'Clé SasPay refusée : vérifiez SASPAY_API_KEY.',
                $response->status() === 429 => 'SasPay limite les appels : réessayez dans une minute.',
                default => 'SasPay a refusé la demande'.($code ? " ($code)" : '').'.',
            });
        }

        return (array) ($json['data'] ?? $json);
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('billing.saspay.base_url'), '/').'/')
            ->withToken($this->apiKey())
            ->acceptJson()
            ->timeout(20)
            ->connectTimeout(10);
    }
}
