# Alertes WhatsApp (API Cloud de Meta)

Les alertes WhatsApp suivent les mêmes règles que les e-mails (préférences, délai, journal sans doublon).
Hors de la fenêtre de 24 h ouverte par un message du destinataire, WhatsApp n'accepte que des
**modèles approuvés** : chaque alerte est donc envoyée comme modèle de catégorie « Utility ».

Envoi : `POST https://graph.facebook.com/{WHATSAPP_API_VERSION}/{WHATSAPP_PHONE_NUMBER_ID}/messages`,
en-tête `Authorization: Bearer <WHATSAPP_ACCESS_TOKEN>`, paramètres nommés dans le corps du modèle.
Référence : https://developers.facebook.com/documentation/business-messaging/whatsapp/messages/send-messages

## Mise en place (une fois)

1. Créer une application Meta de type « Business » et y ajouter le produit WhatsApp (developers.facebook.com).
2. Ajouter et vérifier le numéro d'envoi dans le Gestionnaire WhatsApp ; noter son **Phone number ID**.
3. Créer un utilisateur système dans le Business Manager et générer un **jeton permanent** avec
   les droits `whatsapp_business_messaging` et `whatsapp_business_management`.
4. Créer les deux modèles ci-dessous (catégorie Utility, langue Français `fr`, format de paramètres « nommé »)
   et attendre leur approbation.
5. Dans `.env` du serveur : `WHATSAPP_ENABLED=true`, `WHATSAPP_PHONE_NUMBER_ID`, `WHATSAPP_ACCESS_TOKEN`,
   puis `php artisan config:cache`.
6. Dans Notifications → Canaux, ajouter le numéro au format international (`+2250701020304`).
   Le destinataire doit avoir accepté de recevoir ces alertes (opt-in).

## Modèles à créer

`ua_site_hors_ligne` (paramètres `site`, `url`, `debut`, `cause`) :

```text
Alerte Uptime Africa : le site {{site}} ({{url}}) est hors ligne depuis le {{debut}}.
Cause : {{cause}}.
Vous serez prévenu dès son retour en ligne.
```

`ua_site_retabli` (paramètres `site`, `url`, `duree`) :

```text
Uptime Africa : le site {{site}} ({{url}}) est de nouveau en ligne après {{duree}} d'interruption.
```

Les noms peuvent être changés avec `WHATSAPP_TEMPLATE_INCIDENT_OPENED` / `WHATSAPP_TEMPLATE_INCIDENT_RESOLVED`,
mais les noms des paramètres doivent rester identiques.

## Erreurs

| Cas | Message dans le journal | Nouvel essai |
| --- | --- | --- |
| Jeton invalide (190, 401) | « Jeton WhatsApp invalide ou expiré » | non |
| Modèle absent ou non approuvé (132001) | « Modèle WhatsApp introuvable… » | non |
| Paramètres incorrects (132000, 132012) | « Les paramètres envoyés ne correspondent pas… » | non |
| Numéro sans WhatsApp (131026) | « Message non distribuable… » | non |
| Limite de débit, 5xx, réseau | « WhatsApp est momentanément indisponible… » | oui (3 essais) |

Le jeton n'est jamais enregistré en base, ni journalisé, ni envoyé au navigateur
(test `test_token_never_reaches_logs_or_database`).
