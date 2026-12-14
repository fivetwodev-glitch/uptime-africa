<?php

use App\Services\Billing\Gateways\ManualGateway;
use App\Services\Billing\Gateways\SasPayGateway;

return [

    // Essai offert à l'inscription (code d'offre, durée). 0 jour = pas d'essai.
    'trial_plan' => env('BILLING_TRIAL_PLAN', 'pro'),
    'trial_days' => (int) env('BILLING_TRIAL_DAYS', 14),

    // Après l'échéance : « paiement en retard » pendant N jours, puis « expiré ».
    'grace_days' => (int) env('BILLING_GRACE_DAYS', 7),

    // Prestataires de paiement (voir docs/abonnements.md). « saspay » n'est utilisé que si
    // SASPAY_API_KEY est défini ; sinon retour automatique au paiement hors ligne.
    'default_gateway' => env('BILLING_GATEWAY', 'manual'),
    'gateways' => [
        'manual' => ManualGateway::class,
        'saspay' => SasPayGateway::class,
    ],

    // SasPay : identifiants dans le .env du serveur uniquement (jamais en base ni dans le dépôt).
    'saspay' => [
        'base_url' => env('SASPAY_BASE_URL', 'https://api.saspay.me/api/v1'),
        'api_key' => env('SASPAY_API_KEY'),
        'webhook_secret' => env('SASPAY_WEBHOOK_SECRET'),
        'webhook_tolerance' => 300,
        // ADD_ON : le client paie les frais en plus ; DEDUCTED : frais prélevés sur le montant.
        'fee_charge_mode' => env('SASPAY_FEE_CHARGE_MODE', 'ADD_ON'),
    ],

];
