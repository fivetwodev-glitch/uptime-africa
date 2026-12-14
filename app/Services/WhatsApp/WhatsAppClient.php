<?php

namespace App\Services\WhatsApp;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Envoi de modèles WhatsApp via l'API Cloud de Meta :
 * POST https://graph.facebook.com/{version}/{phone-number-id}/messages, jeton Bearer.
 * Hors fenêtre de 24 h, seuls les modèles approuvés peuvent être envoyés : les alertes
 * passent donc toujours par un modèle « utility » à paramètres nommés.
 * Le jeton n'est jamais journalisé ni renvoyé au navigateur.
 */
class WhatsAppClient
{
    public static function isConfigured(): bool
    {
        return (bool) config('uptime.whatsapp.enabled')
            && filled(config('uptime.whatsapp.phone_number_id'))
            && filled(config('uptime.whatsapp.access_token'));
    }

    /**
     * @param  array<string, string>  $parameters  paramètres nommés du corps du modèle
     * @return string identifiant du message (wamid)
     */
    public function sendTemplate(string $to, string $template, array $parameters): string
    {
        if (! self::isConfigured()) {
            throw new WhatsAppException('L\'envoi WhatsApp n\'est pas configuré sur ce serveur.');
        }

        $url = rtrim(config('uptime.whatsapp.base_url'), '/').'/'.config('uptime.whatsapp.api_version')
            .'/'.rawurlencode((string) config('uptime.whatsapp.phone_number_id')).'/messages';

        $body = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'template',
            'template' => [
                'name' => $template,
                'language' => ['code' => config('uptime.whatsapp.template_language')],
                'components' => [[
                    'type' => 'body',
                    'parameters' => collect($parameters)
                        ->map(fn ($value, $name) => ['type' => 'text', 'parameter_name' => $name, 'text' => mb_substr((string) $value, 0, 200)])
                        ->values()->all(),
                ]],
            ],
        ];

        try {
            $response = Http::withToken((string) config('uptime.whatsapp.access_token'))
                ->acceptJson()
                ->timeout((int) config('uptime.whatsapp.timeout_seconds'))
                ->post($url, $body);
        } catch (ConnectionException) {
            throw new WhatsAppException('Impossible de joindre WhatsApp (réseau). Nouvel essai automatique.', retryable: true);
        }

        $id = $response->json('messages.0.id');

        if ($response->successful() && is_string($id) && $id !== '') {
            return $id;
        }

        $code = is_numeric($response->json('error.code')) ? (int) $response->json('error.code') : null;
        Log::warning('Envoi WhatsApp refusé', ['http_status' => $response->status(), 'api_code' => $code, 'template' => $template]);

        throw new WhatsAppException(self::frenchMessage($response->status(), $code), $response->status(), $code, self::retryable($response->status(), $code));
    }

    private static function retryable(int $status, ?int $code): bool
    {
        return $status === 429 || $status >= 500 || in_array($code, [4, 80007, 130429, 131016], true);
    }

    private static function frenchMessage(int $status, ?int $code): string
    {
        return match (true) {
            $code === 190 || $status === 401 => 'Jeton WhatsApp invalide ou expiré : renouvelez WHATSAPP_ACCESS_TOKEN.',
            $code === 10 || $code === 200 || $status === 403 => 'Le jeton WhatsApp n\'a pas les droits d\'envoi sur ce numéro.',
            $code === 132001 => 'Modèle WhatsApp introuvable ou pas encore approuvé dans cette langue.',
            $code === 132000 || $code === 132012 => 'Les paramètres envoyés ne correspondent pas au modèle WhatsApp.',
            $code === 131026 => 'Message non distribuable : ce numéro n\'utilise pas WhatsApp ou n\'a pas accepté les messages.',
            $code === 131047 => 'Fenêtre de 24 h fermée : seul un modèle approuvé peut être envoyé.',
            $code === 100 => 'Requête WhatsApp refusée : vérifiez le numéro du destinataire.',
            self::retryable($status, $code) => 'WhatsApp est momentanément indisponible ou limite les envois. Nouvel essai automatique.',
            default => 'Envoi WhatsApp refusé (HTTP '.$status.($code ? ', code '.$code : '').').',
        };
    }
}
