@extends('layouts.app')

@section('title', 'Surveillance de sites web pour les agences en Afrique')
@section('description', 'Uptimaafrica (Uptime Africa) surveille les sites web de vos clients 24 h/24 : disponibilité, temps de réponse, incidents et alertes email et WhatsApp. Pour les agences web de Côte d\'Ivoire, du Sénégal et d\'Afrique francophone, en FCFA.')

@php
    $faq = [
        ['Qu\'est-ce que la surveillance de sites web (monitoring) ?',
         'Uptimaafrica visite régulièrement chaque site que vous ajoutez et vérifie qu\'il répond correctement. Si un site ne répond plus ou renvoie une erreur, un incident est ouvert et vous êtes alerté immédiatement.'],
        ['Comment suis-je prévenu quand un site tombe ?',
         'Par email et par WhatsApp, à la panne puis au rétablissement. Vous savez ainsi avant votre client qu\'un site est hors ligne, et combien de temps l\'interruption a duré.'],
        ['À qui s\'adresse Uptimaafrica ?',
         'Aux agences web, freelances et prestataires qui hébergent ou maintiennent les sites de leurs clients en Côte d\'Ivoire, au Sénégal, au Cameroun, au Bénin, au Togo, au Burkina Faso, au Mali et dans toute l\'Afrique francophone.'],
        ['Combien coûte Uptimaafrica ?',
         'Les abonnements sont payables en francs CFA (FCFA), par mois ou par an, avec plusieurs offres selon le nombre de sites surveillés. Un essai est offert à l\'inscription.'],
        ['Puis-je surveiller les sites de plusieurs clients ?',
         'Oui. Vous organisez vos sites par client, et les données de chaque agence sont strictement isolées des autres.'],
    ];
@endphp

@push('structured-data')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'Organization',
            '@id' => rtrim(config('app.url'), '/').'/#organisation',
            'name' => config('app.name'),
            'alternateName' => 'Uptime Africa',
            'url' => rtrim(config('app.url'), '/').'/',
            'areaServed' => 'Afrique francophone',
        ],
        [
            '@type' => 'WebSite',
            'name' => config('app.name'),
            'alternateName' => 'Uptime Africa',
            'url' => rtrim(config('app.url'), '/').'/',
            'inLanguage' => 'fr',
        ],
        [
            '@type' => 'SoftwareApplication',
            'name' => config('app.name'),
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web',
            'url' => rtrim(config('app.url'), '/').'/',
            'description' => 'Surveillance de la disponibilité des sites web avec alertes email et WhatsApp, pour les agences web d\'Afrique francophone.',
            'inLanguage' => 'fr',
            'publisher' => ['@id' => rtrim(config('app.url'), '/').'/#organisation'],
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($q) => [
                '@type' => 'Question',
                'name' => $q[0],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]],
            ], $faq),
        ],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<section class="relative overflow-hidden bg-night-900">
    <div class="pointer-events-none absolute -top-32 right-0 h-[30rem] w-[30rem] rounded-full bg-electric-500/25 blur-3xl"></div>
    <div class="relative mx-auto max-w-6xl px-4 pt-14 pb-20 sm:px-6 sm:pt-20 sm:pb-28">
        <p class="text-sm font-semibold tracking-wide text-electric-400 uppercase">Pour les agences web, freelances et prestataires</p>
        <h1 class="mt-4 max-w-3xl text-4xl leading-tight font-extrabold tracking-tight text-white sm:text-5xl">
            Tous les sites de vos clients surveillés depuis <span class="text-electric-400">un seul tableau de bord</span>.
        </h1>
        <p class="mt-6 max-w-2xl text-lg text-slate-300">
            Uptimaafrica contrôle la disponibilité des sites web de vos clients 24 h/24, mesure leur temps de réponse
            et vous alerte par email et WhatsApp dès qu'un site tombe. Le monitoring de sites pensé pour
            les agences d'Afrique francophone, payable en FCFA.
        </p>
        <div class="mt-10 flex flex-wrap gap-3">
            @auth
                <a href="{{ route('dashboard') }}" class="btn-primary px-6 py-3 text-base">Ouvrir mon tableau de bord</a>
            @else
                <a href="{{ route('register') }}" class="btn-primary px-6 py-3 text-base">Créer mon agence</a>
                <a href="{{ route('pricing') }}" class="btn px-6 py-3 text-base text-white ring-1 ring-white/25 hover:bg-white/10">Voir les tarifs</a>
            @endauth
        </div>
    </div>
</section>

<section id="fonctionnalites" class="bg-white">
    <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
        <h2 class="text-3xl font-bold tracking-tight text-night-900">Ce que surveille Uptimaafrica</h2>
        <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                ['globe', 'Disponibilité', 'Contrôle régulier de chaque site et détection des interruptions.'],
                ['clock', 'Temps de réponse', 'Mesure et historique du temps de réponse et du code HTTP.'],
                ['alert', 'Incidents', 'Ouverture, suivi et clôture des incidents avec leur durée.'],
                ['bell', 'Alertes', 'Notifications par email et WhatsApp à chaque panne et rétablissement.'],
                ['users', 'Multi-clients', 'Organisez vos sites par client, sans mélange entre agences.'],
                ['card', 'Francs CFA', 'Abonnements en FCFA, adaptés au marché ivoirien.'],
            ] as [$icon, $title, $text])
                <article class="card p-6">
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-electric-50 text-electric-600"><x-icon :name="$icon"/></span>
                    <h3 class="mt-4 font-semibold text-night-900">{{ $title }}</h3>
                    <p class="mt-2 text-sm text-slate-600">{{ $text }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section id="agences" class="bg-slate-50">
    <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
        <h2 class="text-3xl font-bold tracking-tight text-night-900">Conçu pour les agences web africaines</h2>
        <p class="mt-4 max-w-3xl text-slate-600">
            Une agence gère plusieurs clients, chaque client plusieurs sites. Uptimaafrica vous donne une vue
            d'ensemble de tous les sites que vous maintenez, à Abidjan, Dakar, Douala, Cotonou, Lomé,
            Ouagadougou ou Bamako. Les données de chaque agence sont strictement isolées.
        </p>
        <ol class="mt-10 grid gap-6 sm:grid-cols-3">
            @foreach ([
                ['1. Créez votre agence', 'Inscription en quelques minutes, essai offert, sans carte bancaire.'],
                ['2. Ajoutez vos sites', 'Rangez les sites par client et choisissez la fréquence de contrôle.'],
                ['3. Soyez alerté', 'Email et WhatsApp à chaque panne et à chaque rétablissement.'],
            ] as [$step, $text])
                <li class="card p-6">
                    <h3 class="font-semibold text-night-900">{{ $step }}</h3>
                    <p class="mt-2 text-sm text-slate-600">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

<section id="faq" class="bg-white">
    <div class="mx-auto max-w-3xl px-4 py-20 sm:px-6">
        <h2 class="text-3xl font-bold tracking-tight text-night-900">Questions fréquentes</h2>
        <dl class="mt-8 divide-y divide-slate-200">
            @foreach ($faq as [$question, $answer])
                <div class="py-5">
                    <dt class="font-semibold text-night-900">{{ $question }}</dt>
                    <dd class="mt-2 text-slate-600">{{ $answer }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="mt-10">
            <a href="{{ route('pricing') }}" class="link font-semibold">Voir les offres et les tarifs en FCFA</a>
        </p>
    </div>
</section>
@endsection
