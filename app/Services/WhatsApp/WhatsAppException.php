<?php

namespace App\Services\WhatsApp;

use RuntimeException;

/** Erreur d'envoi WhatsApp, avec un message en français affichable dans le journal. */
class WhatsAppException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $httpStatus = null,
        public readonly ?int $apiCode = null,
        /** Faux = inutile de réessayer (numéro, modèle ou jeton à corriger). */
        public readonly bool $retryable = false,
    ) {
        parent::__construct($message);
    }
}
