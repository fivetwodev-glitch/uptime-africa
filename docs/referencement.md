# Référencement (SEO)

## Ce que fait l'application

- Chaque page publique a un titre, une meta description, une URL canonique et des balises Open Graph (`resources/views/partials/seo.blade.php`).
- Pages publiques indexables : accueil `/`, tarifs `/tarifs`, inscription `/inscription`, `/a-propos`, `/contact`, `/mentions-legales`, `/confidentialite`.
- Connexion, mot de passe oublié, réinitialisation et tout l'espace connecté sont en `noindex`.
- `/sitemap.xml` liste les pages publiques ; il est déclaré dans `/robots.txt`.
- Données structurées schema.org (JSON-LD) : Organization, WebSite, SoftwareApplication et FAQPage sur l'accueil ; offres en XOF sur `/tarifs` dès qu'un tarif est validé.
- En production, `www.uptimeafrica.online` redirige en 301 vers `uptimeafrica.online` (middleware `CanonicalHost`).

**Prérequis :** `APP_URL=https://uptimeafrica.online` dans le `.env` de production (sans `www`, sans `/` final). Les URL canoniques et le sitemap en dépendent.

`/robots.txt` est généré par l'application : l'adresse du sitemap suit `APP_URL`.

## Google Search Console (à faire une fois)

1. Ouvrir https://search.google.com/search-console avec le compte Google de l'entreprise.
2. Ajouter une propriété de type **Domaine** : `uptimeafrica.online`.
3. Google affiche un enregistrement **TXT** (`google-site-verification=…`). Dans hPanel Hostinger : Domaines → uptimeafrica.online → DNS / Nameservers → ajouter un enregistrement TXT, nom `@`, valeur copiée. Revenir dans Search Console et cliquer sur **Valider** (la propagation peut prendre de quelques minutes à quelques heures).
4. Menu **Sitemaps** : saisir `sitemap.xml` et envoyer.
5. Menu **Inspection de l'URL** : coller `https://uptimeafrica.online/` puis **Demander une indexation**. Recommencer avec `https://uptimeafrica.online/tarifs`.
6. Revenir après quelques jours dans **Pages** (indexation) et **Performances**.

Faire de même sur Bing Webmaster Tools (https://www.bing.com/webmasters), qui peut importer la propriété depuis Search Console en un clic.

## Changer de nom de domaine

Voir `docs/changement-de-domaine.md`.

## Au-delà du code

- Créer une fiche **Google Business Profile** (entreprise de services, zone desservie).
- Obtenir des liens depuis des sites reconnus : annuaires de startups et du numérique ivoiriens, partenaires, articles invités, profils LinkedIn / Facebook de la marque pointant vers le site.
- Utiliser partout le même nom de marque. La marque est « Uptimaafrica ». Ne plus écrire « Uptime Africa » : ce nom est celui d'une autre société (UPTIME SARL, Conakry) et Google confond les deux.
