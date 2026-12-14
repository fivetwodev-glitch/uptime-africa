<x-mail::message>
@if ($opened)
# {{ $siteName }} est hors ligne

Uptime Africa a détecté une panne sur **{{ $siteName }}** ({{ $siteUrl }}).

- Début : {{ $startedAt }}
- Cause : {{ $cause ?: 'non précisée' }}

Vous recevrez un autre message dès que le site sera de nouveau en ligne.
@else
# {{ $siteName }} est de nouveau en ligne

Le site **{{ $siteName }}** ({{ $siteUrl }}) répond à nouveau.

- Début de la panne : {{ $startedAt }}
- Retour en ligne : {{ $resolvedAt }}
- Durée : {{ $duration }}
@endif

<x-mail::button :url="$incidentUrl">
Voir l'incident
</x-mail::button>

L'équipe Uptime Africa
</x-mail::message>
