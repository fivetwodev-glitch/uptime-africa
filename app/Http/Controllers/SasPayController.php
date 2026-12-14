<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\Billing\Gateways\InvalidWebhookSignature;
use App\Services\Billing\Gateways\SasPayGateway;
use App\Services\Billing\SubscriptionManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/** Paiement en ligne SasPay : lancement, retour du client et notification serveur à serveur. */
class SasPayController extends Controller
{
    public function __construct(private readonly SasPayGateway $gateway, private readonly SubscriptionManager $manager) {}

    /** Ouvre (ou rouvre) la page de paiement SasPay d'une demande en attente de l'agence. */
    public function pay(Payment $payment): RedirectResponse
    {
        $this->authorize('subscriptions.manage');
        abort_unless($payment->provider === $this->gateway->code() && $payment->status === PaymentStatus::Pending, 404);

        try {
            return redirect()->away($this->gateway->checkoutUrl($payment));
        } catch (RuntimeException $e) {
            return redirect()->route('subscription.show')->withErrors(['subscription' => 'Paiement en ligne indisponible : '.$e->getMessage()]);
        }
    }

    /** Retour du client : la redirection ne prouve rien, on vérifie auprès de SasPay. */
    public function return(Payment $payment): RedirectResponse
    {
        $this->authorize('subscriptions.view');
        abort_unless($payment->provider === $this->gateway->code(), 404);

        try {
            if ($result = $this->gateway->reconcile($payment)) {
                $this->manager->applyGatewayResult($result);
            }
        } catch (Throwable $e) {
            report($e);
        }

        return match ($payment->fresh()->status) {
            PaymentStatus::Paid => redirect()->route('subscription.show')->with('status', 'Paiement confirmé par SasPay : votre formule est active.'),
            default => redirect()->route('subscription.show')->with('status', 'Paiement en cours de vérification. La formule s\'active dès que SasPay confirme le paiement (quelques minutes au plus).'),
        };
    }

    /** Webhook SasPay : signature vérifiée, puis statut re-vérifié par l'API avant toute activation. */
    public function webhook(Request $request): Response
    {
        try {
            if ($result = $this->gateway->handleWebhook($request)) {
                $this->manager->applyGatewayResult($result);
            }
        } catch (InvalidWebhookSignature) {
            return response('', 401);
        } catch (Throwable $e) {
            // 5xx : SasPay relivrera l'événement ; le traitement est idempotent.
            Log::channel('monitoring')->error('Webhook SasPay : traitement en échec.', ['error' => $e->getMessage()]);

            return response('', 503);
        }

        return response('', 200);
    }
}
