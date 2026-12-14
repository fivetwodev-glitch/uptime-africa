# Abonnements, paiements et administration générale

## Offres

Trois offres insérées une seule fois (`config/plans.php`, `PlanCatalog::sync`). Ensuite, **l'espace Super Admin fait foi** : la configuration n'écrase jamais une offre modifiée.

| | Starter | Pro | Business |
|---|---|---|---|
| Public | indépendants | agences web | grandes agences |
| Sites | 5 | 25 | 100 |
| Clients | 3 | illimité | illimité |
| Utilisateurs | 1 | 3 | 15 |
| Intervalle minimal | 5 min | 5 min | 1 min |
| Historique consultable | 30 j | 90 j | 365 j |
| WhatsApp | non | 300 / mois | 1 500 / mois |
| Fonctionnalités | standard | plusieurs clients, notifications avancées | + équipes, rapports avancés, priorité |

Ces valeurs sont des **propositions** modifiables dans l'administration (Offres > Modifier).

**Tarifs** : aucun n'est fixé. Les prix valent 0 et `price_validated` est faux : l'offre affiche « Tarif à venir » et ne peut pas être souscrite en payant. Le Super Admin saisit les prix puis coche « Tarif validé » (action journalisée `plan.price_validated`).

## Limites appliquées

| Limite | Où |
|---|---|
| Sites, clients, utilisateurs | création refusée au-delà (`PlanLimits::ensureCanAdd`) |
| Intervalle minimal | liste des intervalles du formulaire de site |
| Historique | incidents et contrôles affichés sur la durée de l'offre (rien n'est supprimé) |
| WhatsApp | ajout d'un destinataire WhatsApp refusé ; alertes WhatsApp tracées « ignorées » si l'offre ne l'inclut plus |
| Notifications avancées | alertes de panne prolongée et résumés périodiques |
| Rapports avancés, priorité | indicateurs d'offre ; pas encore de fonctionnalité dédiée |

Sans abonnement en cours (essai, actif, paiement en retard) : aucune création possible ; **la surveillance des sites existants continue**.

## Cycle de vie

| Statut | Sens |
|---|---|
| En attente de paiement | demande de souscription / changement de plan, pas encore active |
| Période d'essai | à l'inscription : offre `BILLING_TRIAL_PLAN` (pro) pendant `BILLING_TRIAL_DAYS` (14) jours |
| Actif | payé jusqu'à la date d'expiration |
| Paiement en retard | échéance dépassée, accès maintenu `BILLING_GRACE_DAYS` (7) jours |
| Annulé / Expiré | terminé |

- Une seule souscription en cours par agence (index unique en base).
- Le prix est **figé** à la souscription : modifier une offre ne change pas le prix des abonnés.
- **Changement de plan** (agence) : crée un abonnement « en attente » + un paiement en attente. La formule actuelle reste active jusqu'à confirmation du paiement, puis la nouvelle période démarre (pas de prorata). Une descente de gamme est refusée si l'utilisation dépasse les limites de la nouvelle offre.
- **Renouvellement** : prolonge à partir de l'expiration actuelle si elle est future, sinon à partir du paiement.
- `subscriptions:check` (chaque heure) : fins d'essai → expiré ; échéance dépassée → en retard ; fin du délai de grâce → expiré.
- Super Admin : créer un abonnement (essai ou actif), changer d'offre immédiatement (échéance conservée), enregistrer un renouvellement, annuler.

## Paiements

Table `payments` : agence, abonnement, objet (souscription / renouvellement), montant FCFA, statut, prestataire, référence externe (unique par prestataire : anti-doublon), moyen, période couverte, auteur de la saisie.

Deux prestataires (`BILLING_GATEWAY`) :

- **`manual`** (par défaut) : l'agence demande, l'équipe reçoit le règlement (Mobile Money, virement…) puis clique « Confirmer le paiement reçu » en saisissant la référence de transaction. Confirmation idempotente.
- **`saspay`** : paiement en ligne (Mobile Money, carte) par la page hébergée SasPay. Utilisé seulement si `SASPAY_API_KEY` est défini ; sinon retour automatique à `manual`.

### SasPay

Parcours :

1. L'agence choisit une formule (tarif validé) : un paiement `pending` est créé, puis `POST /checkout-sessions/` (montant en chaîne décimale `"15000.00"`, devise XOF, `metadata.uptime_payment_id`, `Idempotency-Key: uptime-checkout-<id>`). Le client est redirigé vers `checkout_url`. Le bouton « Payer maintenant » rouvre la même session.
2. Activation **uniquement** après `GET /payments/{id}/verify/` = `SUCCESS`, avec devise XOF et montant au moins égal au prix. Cette vérification est faite par :
   - le webhook `POST /webhooks/saspay` (signature `X-Webhook-Signature` = HMAC-SHA256 de `{X-Webhook-Timestamp}.{corps brut}`, 300 s maximum, sinon 401) ;
   - la page de retour `/abonnement/paiements/{id}/retour` (la redirection seule ne prouve rien) ;
   - la tâche `billing:saspay-reconcile`, toutes les 5 minutes, pour les sessions des dernières 48 h si un webhook se perd.
3. Toutes passent par `SubscriptionManager::markPaid` : même règle d'activation, idempotente (un événement relivré ne fait rien).
4. Échec (`FAILED`) : la demande reste ouverte, la session est oubliée et « Payer maintenant » en crée une nouvelle. Paiement reçu sur une demande annulée : alerte `critical` dans le journal de sécurité et action `payment.received_on_closed_request`, à traiter à la main.

Mise en service (tableau de bord `app.saspay.me`, section Développeur) :

1. Compte, KYC, marchand ; clé `sk_test_…` pour tester.
2. Webhook vers `https://<domaine>/webhooks/saspay`, événements `transaction.success`, `transaction.failed` et `transaction.cancelled`. Copier le `signing_secret` tout de suite : il n'est affiché qu'une fois.
3. Dans le `.env` du serveur : `BILLING_GATEWAY=saspay`, `SASPAY_API_KEY`, `SASPAY_WEBHOOK_SECRET`, `SASPAY_FEE_CHARGE_MODE` (`ADD_ON` : frais payés par le client), puis `php artisan config:cache`.
4. `php artisan uptime:preflight` (section Paiements), un paiement de test, et un `webhook.test` envoyé depuis le tableau de bord.
5. Passer à `sk_live_…` seulement après ces essais, avec un petit premier montant.

**Non vérifié** : la spécification OpenAPI (`https://api.saspay.me/api-reference/openapi.json`) n'a pas pu être consultée pendant le développement. Le code suit le guide d'intégration SasPay. La forme exacte de `data` dans les webhooks et la réponse de `/checkout-sessions/{id}/status/` sont lues de façon tolérante (plusieurs noms de champs), et tout est re-vérifié par `/payments/{id}/verify/`. À contrôler lors du premier paiement en `sk_test_`.

Les retraits (payouts) ne sont pas utilisés.

## Espace Super Admin (`/admin`)

Accès : permission `admin.access`, réservée au rôle super administrateur (middleware `can:admin.access` + contrôle dans chaque action). Les administrateurs d'agence et collaborateurs reçoivent une erreur 403.

| Page | Contenu |
|---|---|
| Statistiques | agences, utilisateurs, sites, incidents, abonnements par statut et par offre, revenu mensuel récurrent, encaissé du mois, paiements en attente |
| Agences | liste, offre en cours, suspension / réactivation |
| Utilisateurs | toutes agences, recherche, désactivation (sessions fermées) |
| Sites, Incidents | toutes agences, filtres |
| Offres | limites, fonctionnalités, tarifs, validation |
| Abonnements | paiements en attente, création, détail, changement d'offre, renouvellement, annulation |
| Journal | toutes les actions sensibles (auteur, agence, objet, détails, IP) |

Actions journalisées : `plan.updated`, `plan.price_validated`, `subscription.created|requested|renewal_requested|plan_changed|cancelled|trial_expired|past_due|expired`, `payment.confirmed|cancelled`, `agency.suspended|reactivated`, `user.deactivated_by_admin|reactivated_by_admin`.
