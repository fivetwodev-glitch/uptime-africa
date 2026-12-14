<?php

namespace App\Services\Billing\Gateways;

use RuntimeException;

/** Notification de prestataire refusée : signature ou horodatage invalide. */
class InvalidWebhookSignature extends RuntimeException {}
