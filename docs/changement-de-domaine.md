# Changer de nom de domaine

Exemple : `uptimeafrica.online` → `nouveau-domaine`. Le code est prêt ; tout se règle dans hPanel et le `.env`.
L'ancien domaine reste actif pendant toute l'opération et doit rester payé au moins un an.

1. **Domaine** : l'acheter (de préférence chez Hostinger), puis le faire répondre avec le **même** dossier `public` que l'ancien (domaine parqué/alias, ou nouveau site dont `public_html` est un lien vers `uptime-africa/public`). Activer le SSL sur le domaine et sur `www`.
2. **Email** : créer `alertes@nouveau-domaine`, vérifier SPF et DKIM. Garder l'ancienne boîte.
3. **`.env`** (sauvegarder avant) :
   - `APP_URL=https://nouveau-domaine`
   - `APP_LEGACY_HOSTS=uptimeafrica.online`
   - `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `UPTIME_SUPPORT_EMAIL`
   - `SESSION_DOMAIN` reste à `null`
   - puis `php artisan config:cache`
4. **Webhooks** : remplacer l'URL chez SasPay (`/webhooks/saspay`) et dans l'app Meta (`/webhooks/whatsapp`). Les deux anciennes adresses continuent de répondre pendant la transition.
5. **Vérifier** : une ancienne adresse redirige en 301 vers la même page du nouveau domaine ; connexion, mot de passe oublié, email de test, paiement et retour de paiement.
6. **Google Search Console** : valider le nouveau domaine et toutes les variantes de l'ancien (avec et sans `www`), lancer **Changement d'adresse** depuis l'ancien, envoyer le nouveau `sitemap.xml`.
7. **Ailleurs** : sonde externe (`/up`), réseaux sociaux, fiche Google, signatures.

Les utilisateurs devront se reconnecter une fois. Comptes, sites et abonnements ne changent pas.
Google demande de garder les redirections au moins 180 jours : https://support.google.com/webmasters/answer/9370220
