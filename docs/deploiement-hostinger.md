# Déploiement sur Hostinger Business Web Hosting

Uptime Africa est une application Laravel (PHP 8.3, MySQL). Sur l'offre Business Web Hosting,
elle tourne en PHP classique : pas besoin de l'option « application Node.js ».
Le serveur suit la branche `production`, que GitHub Actions remplit à chaque push sur `main`
avec le code et les assets compilés (`public/build`).

Chemins utilisés ci-dessous (à adapter) : utilisateur `u123456789`, domaine `domaine.com`.

## 1. hPanel (une fois)

1. **Domaine** : l'ajouter à l'offre (ou le faire pointer vers les serveurs DNS de Hostinger).
2. **PHP** : Avancé → Configuration PHP → **8.3** pour ce domaine. Extensions requises : `pdo_mysql`, `mbstring`, `intl`, `curl`, `openssl`, `fileinfo`.
3. **SSH** : Avancé → Accès SSH → activer ; noter hôte, port (souvent 65002) et utilisateur.
4. **Base MySQL** : Bases de données → créer base + utilisateur ; noter les trois valeurs (préfixées `u123456789_`).
5. **Boîte e-mail** : Emails → créer `alertes@domaine.com` (expéditeur des alertes, SMTP `smtp.hostinger.com:465`).
6. **SSL** : Sécurité → SSL → certificat gratuit, puis forcer HTTPS.

## 2. Installation en SSH (une fois)

```bash
ssh -p 65002 u123456789@IP_DU_SERVEUR
cd ~/domains/domaine.com
git clone --branch production https://github.com/fivetwodev-glitch/uptime-africa.git uptime-africa
cd uptime-africa
cp .env.production.example .env
nano .env            # APP_URL, DB_*, MAIL_*, ZITE_UPTIMEROBOT_API_KEY, SUPER_ADMIN_EMAIL…
composer install --no-dev --optimize-autoloader --no-interaction
php artisan key:generate
bash deploy/hostinger/deploy.sh
php artisan db:seed --force   # crée l'administrateur général (SUPER_ADMIN_EMAIL)
```

Si `php -v` n'affiche pas 8.3 en SSH, utiliser le binaire indiqué dans hPanel :
`PHP_BIN=/opt/alt/php83/usr/bin/php bash deploy/hostinger/deploy.sh`.
Si `composer` n'existe pas : `curl -sS https://getcomposer.org/installer | php` puis `COMPOSER_BIN="php composer.phar"`.

Dépôt privé : créer une clé de déploiement (`ssh-keygen`), l'ajouter dans GitHub → Settings → Deploy keys
(lecture seule) et cloner avec `git@github.com:fivetwodev-glitch/uptime-africa.git`.

## 3. Faire servir le dossier `public`

Le code reste hors du web ; seul `public/` est exposé :

```bash
cd ~/domains/domaine.com
mv public_html public_html.ancien    # sauvegarde du contenu par défaut
ln -s uptime-africa/public public_html
```

Vérifier ensuite que `https://domaine.com/.env` renvoie une erreur 404 : le fichier `.env` ne doit jamais être accessible.
Si le lien symbolique n'est pas suivi par le serveur, ne pas copier le projet dans `public_html` : demander au support Hostinger de faire pointer la racine du domaine vers `uptime-africa/public`.

## 4. Cron (une fois)

hPanel → Avancé → Tâches Cron → « Personnalisé », chaque minute (voir `deploy/hostinger/cron.txt`) :

```text
cd /home/u123456789/domains/domaine.com/uptime-africa && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

Il lance la synchronisation UptimeRobot (toutes les 5 min), vide la file d'envoi des alertes et le heartbeat.

## 5. Vérifications après la mise en ligne

- [ ] `https://domaine.com` s'ouvre en HTTPS, page de connexion en français.
- [ ] Connexion avec l'administrateur général, puis `/admin/uptimerobot` → « Tester la connexion » réussit.
- [ ] `php artisan schedule:list` montre `uptimerobot:sync` et `queue:work`.
- [ ] Après 10 min, « Dernière synchronisation » est à jour dans Paramètres.
- [ ] Canal e-mail ajouté dans Notifications ; ajouter un site volontairement hors ligne : incident au 2e échec et e-mail reçu.
- [ ] `HEARTBEAT_URL` configuré vers une sonde externe (healthchecks.io) pour être prévenu si le cron s'arrête.

## Mises à jour

1. Fusionner sur `main` → l'action « Branche production » publie la branche `production` (1 à 2 min).
2. En SSH : `cd ~/domains/domaine.com/uptime-africa && bash deploy/hostinger/deploy.sh`.

Le script met le site en maintenance, récupère `production`, installe les dépendances,
applique les migrations, remet les caches et rouvre le site, même en cas d'erreur.
