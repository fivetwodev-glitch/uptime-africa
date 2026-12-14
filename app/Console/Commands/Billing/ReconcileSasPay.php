<?php

namespace App\Console\Commands\Billing;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\Billing\Gateways\SasPayGateway;
use App\Services\Billing\SubscriptionManager;
use Illuminate\Console\Command;
use Throwable;

/**
 * Filet de sécurité si un webhook SasPay se perd : re-vérifie les paiements SasPay
 * en attente dont une session a été ouverte (48 h maximum), via l'API SasPay.
 */
class ReconcileSasPay extends Command
{
    protected $signature = 'billing:saspay-reconcile {--limit=20}';

    protected $description = 'Vérifie auprès de SasPay les paiements en ligne encore en attente';

    public function handle(SasPayGateway $gateway, SubscriptionManager $manager): int
    {
        if (! $gateway->isConfigured()) {
            $this->components->info('SasPay non configuré : rien à vérifier.');

            return self::SUCCESS;
        }

        $checked = 0;
        $paid = 0;
        Payment::withoutGlobalScopes()
            ->where('provider', $gateway->code())
            ->whereNotNull('metadata->saspay_session_id')
            // Demandes en attente, et demandes remplacées récemment dont l'ancien lien
            // (valable 1 h chez SasPay) a pu être payé quand même.
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('status', PaymentStatus::Pending)->where('created_at', '>=', now()->subHours(48)))
                ->orWhere(fn ($q) => $q->where('status', PaymentStatus::Cancelled)->where('created_at', '>=', now()->subHours(2))))
            ->orderBy('id')
            ->limit((int) $this->option('limit'))
            ->get()
            ->each(function (Payment $payment) use ($gateway, $manager, &$checked, &$paid) {
                $checked++;
                try {
                    if ($result = $gateway->reconcile($payment)) {
                        $paid += $manager->applyGatewayResult($result)?->status === PaymentStatus::Paid ? 1 : 0;
                    }
                } catch (Throwable $e) {
                    report($e);
                }
            });

        $this->components->info("Paiements SasPay vérifiés : {$checked}, confirmés : {$paid}.");

        return self::SUCCESS;
    }
}
