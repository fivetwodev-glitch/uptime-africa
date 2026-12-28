@extends('layouts.app')

@section('title', 'Surveillance de sites web pour les agences en Afrique')
@section('description', 'Uptimaafrica surveille les sites web de vos clients 24 h/24 : disponibilité, temps de réponse, incidents et alertes email et WhatsApp. Pour les agences web de Côte d\'Ivoire, du Sénégal et d\'Afrique francophone, en FCFA.')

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
    $trialDays = (int) config('billing.trial_days');
    // Exemples fictifs du panneau d'accueil : [client, adresse, temps de réponse].
    $exampleSites = [
        ['Cabinet dentaire', 'cabinet.example', '312 ms'],
        ['École privée', 'ecole.example', '458 ms'],
        ['Boutique en ligne', 'boutique.example', null],
        ['Restaurant', 'restaurant.example', '287 ms'],
        ['Hôtel', 'hotel.example', '534 ms'],
    ];
@endphp

@section('header-class', 'bg-electric-600')

@push('structured-data')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'Organization',
            '@id' => rtrim(config('app.url'), '/').'/#organisation',
            'name' => config('app.name'),
            'url' => rtrim(config('app.url'), '/').'/',
            'areaServed' => 'Afrique francophone',
        ],
        [
            '@type' => 'WebSite',
            'name' => config('app.name'),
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
<section class="bg-electric-600 text-white">
    <div class="mx-auto grid max-w-6xl items-center gap-14 px-4 pt-10 pb-20 sm:px-6 sm:pt-16 lg:grid-cols-[1.05fr_1fr] lg:gap-12 lg:pb-28">
        <div>
            <h1 class="display text-[2.6rem] sm:text-6xl">Le site de votre client tombe. Vous le savez avant lui.</h1>
            <p class="mt-6 max-w-xl text-lg leading-relaxed text-white/90">
                Uptimaafrica surveille les sites web de vos clients 24 h/24 et vous alerte par email et WhatsApp
                dès qu'une panne est confirmée. Pour les agences web et freelances d'Afrique francophone.
            </p>
            <div class="mt-9 flex flex-wrap gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-light px-6 py-3.5 text-base">Ouvrir mon tableau de bord</a>
                @else
                    <a href="{{ route('register') }}" class="btn-light px-6 py-3.5 text-base">Créer mon agence</a>
                    <a href="{{ route('pricing') }}" class="btn-outline-light px-6 py-3.5 text-base">Voir les tarifs</a>
                @endauth
            </div>
            @guest
                <p class="mt-5 text-sm text-white/90">{{ $trialDays > 0 ? "Essai de {$trialDays} jours offert" : 'Essai offert' }}, sans carte bancaire. Abonnement en FCFA.</p>
            @endguest
        </div>

        <figure>
            <div class="rounded-2xl bg-white p-2 text-night-900 shadow-2xl shadow-night-950/30">
                <ul>
                    @foreach ($exampleSites as [$name, $address, $ms])
                        <li class="grid grid-cols-[1fr_auto] items-center gap-x-4 gap-y-2 rounded-xl px-4 py-3 sm:grid-cols-[9.5rem_1fr_5.5rem] {{ $ms ? '' : 'outage-row bg-rose-50' }}">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold">{{ $name }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $address }}</p>
                            </div>
                            <div class="checks order-last col-span-2 sm:order-none sm:col-span-1" aria-hidden="true">
                                @for ($i = 0; $i < 24; $i++)<i @class(['is-down outage-check' => ! $ms && $i > 21])></i>@endfor
                            </div>
                            <p class="grid text-right text-sm font-semibold tabular-nums">
                                @if ($ms)
                                    <span class="text-emerald-700">{{ $ms }}</span>
                                @else
                                    <span class="outage-before col-start-1 row-start-1 text-emerald-700 opacity-0" aria-hidden="true">391 ms</span>
                                    <span class="outage-after col-start-1 row-start-1 text-rose-700">Hors ligne</span>
                                @endif
                            </p>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="outage-alert relative -mt-2 mr-3 ml-6 rounded-2xl rounded-bl-sm bg-[#e3fbd5] p-4 text-sm text-night-900 shadow-xl shadow-night-950/30 sm:mr-0 sm:-ml-6 sm:max-w-sm">
                <p class="font-semibold">Alerte Uptimaafrica</p>
                <p class="mt-1">Le site Boutique en ligne est hors ligne depuis 14:05. Cause : erreur 503.</p>
                <p class="mt-1 text-right text-xs text-slate-600">14:10</p>
            </div>
            <figcaption class="mt-4 text-xs text-white/80">Exemple d'alerte, avec des sites fictifs.</figcaption>
        </figure>
    </div>
</section>

<section class="bg-white">
    <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-28">
        <h2 class="display max-w-2xl text-3xl text-night-900 sm:text-[2.75rem]">Une panne de 30 minutes, vue par Uptimaafrica</h2>
        <p class="mt-5 max-w-2xl text-lg text-slate-600">Une seule vérification ratée ne suffit pas à vous déranger. L'alerte part quand la deuxième confirme la panne. Exemple avec un contrôle toutes les 5 minutes.</p>

        <div class="mt-12 hidden h-16 gap-1.5 lg:flex" aria-hidden="true">
            @for ($i = 0; $i < 9; $i++)
                <span class="flex-1 rounded-sm {{ $i >= 1 && $i < 7 ? 'bg-rose-600' : 'bg-emerald-500' }}"></span>
            @endfor
        </div>
        {{-- Colonnes calées sur la bande : un contrôle toutes les 5 minutes de 14:00 à 14:40. --}}
        <ol class="mt-10 border-l-4 border-slate-200 lg:mt-0 lg:grid lg:grid-cols-[1fr_1fr_5fr_2fr] lg:border-0">
            @foreach ([
                ['14:00', 'Le site répond', 'Son temps de réponse est enregistré.', 'border-emerald-500'],
                ['14:05', 'Premier échec', 'Le contrôle suivant va trancher.', 'border-rose-600'],
                ['14:10', 'Panne confirmée', 'Deuxième échec d\'affilée : un incident s\'ouvre et vous recevez l\'alerte par email et WhatsApp.', 'border-rose-600'],
                ['14:35', 'Retour en ligne', 'L\'incident se ferme et vous recevez la durée de la panne, prête à transmettre à votre client.', 'border-emerald-500'],
            ] as [$time, $title, $text, $border])
                <li class="-ml-1 border-l-4 pb-8 pl-5 last:pb-0 lg:ml-0 lg:border-l-2 lg:pt-6 lg:pr-2 lg:pb-0 lg:pl-3 {{ $border }}">
                    <p class="text-2xl font-bold tabular-nums text-night-900">{{ $time }}</p>
                    <h3 class="mt-1 font-semibold text-night-900">{{ $title }}</h3>
                    <p class="mt-1.5 max-w-sm text-slate-600 lg:text-sm lg:leading-relaxed">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

<section id="fonctionnalites" class="scroll-mt-4 bg-electric-50">
    <div class="mx-auto grid max-w-6xl gap-12 px-4 py-20 sm:px-6 sm:py-28 lg:grid-cols-[1fr_1.15fr] lg:gap-20">
        <div>
            <h2 class="display text-3xl text-night-900 sm:text-[2.75rem]">Ce que vous suivez pour chaque site</h2>
            <p class="mt-5 text-lg text-slate-600">Un tableau de bord unique pour tout votre parc, que vous gériez trois sites ou cent.</p>
            <figure class="mt-10">
                <svg viewBox="0 0 440 170" class="w-full" role="img" aria-label="Exemple de courbe de temps de réponse sur 24 heures, avec un ralentissement en fin de journée">
                    <path d="M0 40H440M0 90H440M0 140H440" stroke="#b9d0ff" stroke-width="1"/>
                    <path d="M0 118 30 112 60 120 90 108 120 114 150 104 180 110 210 98 240 104 270 88 300 56 330 34 360 62 390 96 420 108 440 104V140H0Z" fill="#2f6bff" fill-opacity=".14"/>
                    <path d="M0 118 30 112 60 120 90 108 120 114 150 104 180 110 210 98 240 104 270 88 300 56 330 34 360 62 390 96 420 108 440 104" fill="none" stroke="#1a55f0" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"/>
                    <g fill="#475569" font-size="12"><text x="0" y="162">0 h</text><text x="220" y="162" text-anchor="middle">12 h</text><text x="440" y="162" text-anchor="end">24 h</text></g>
                </svg>
                <figcaption class="mt-2 text-sm text-slate-600">Exemple : un site qui ralentit en fin de journée se voit avant de tomber.</figcaption>
            </figure>
        </div>
        <dl class="divide-y divide-electric-200 border-y border-electric-200">
            @foreach ([
                ['globe', 'Disponibilité', 'Le pourcentage de contrôles réussis, site par site.'],
                ['clock', 'Temps de réponse', 'L\'historique des mesures et le code HTTP renvoyé à chaque contrôle.'],
                ['alert', 'Incidents', 'Le début, la cause, la fin et la durée de chaque panne.'],
                ['bell', 'Alertes email et WhatsApp', 'Vous choisissez qui est prévenu, à la panne comme au retour en ligne.'],
                ['users', 'Clients', 'Chaque site est rangé sous le client à qui il appartient.'],
            ] as [$icon, $title, $text])
                <div class="flex gap-5 py-6">
                    <x-icon :name="$icon" class="mt-0.5 h-6 w-6 shrink-0 text-electric-600"/>
                    <div>
                        <dt class="text-lg font-semibold text-night-900">{{ $title }}</dt>
                        <dd class="mt-1 text-slate-600">{{ $text }}</dd>
                    </div>
                </div>
            @endforeach
        </dl>
    </div>
</section>

<section id="agences" class="scroll-mt-4 bg-night-900 text-white">
    <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-28">
        <h2 class="display text-4xl sm:text-6xl">Abidjan, Dakar, Douala, Cotonou, Lomé, Ouagadougou, Bamako</h2>
        <p class="mt-7 max-w-2xl text-lg leading-relaxed text-slate-300">
            Uptimaafrica est conçu pour les agences web africaines : en français, payable en francs CFA,
            avec des alertes sur WhatsApp. Les données de chaque agence sont strictement isolées des autres.
        </p>
        <ol class="mt-14 grid gap-10 md:grid-cols-3">
            @foreach ([
                ['Créez votre agence', 'L\'inscription prend quelques minutes et ne demande pas de carte bancaire.'],
                ['Ajoutez vos sites', 'Rangez-les par client et choisissez la fréquence des contrôles.'],
                ['Choisissez qui prévenir', 'Ajoutez les emails et les numéros WhatsApp qui recevront les alertes.'],
            ] as $i => [$step, $text])
                <li class="flex gap-4">
                    <span class="display text-4xl text-electric-400" aria-hidden="true">{{ $i + 1 }}</span>
                    <div>
                        <h3 class="text-lg font-semibold">{{ $step }}</h3>
                        <p class="mt-1.5 text-slate-300">{{ $text }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</section>

@if ($plans->isNotEmpty())
<section id="offres" class="scroll-mt-4 bg-white">
    <div class="mx-auto max-w-6xl px-4 pt-20 sm:px-6 sm:pt-28">
        <h2 class="display text-3xl text-night-900 sm:text-[2.75rem]">Une offre selon la taille de votre parc</h2>
        <ul class="mt-10 divide-y divide-slate-200 border-y border-slate-200">
            @foreach ($plans as $plan)
                <li class="grid gap-x-8 gap-y-2 py-7 md:grid-cols-[1.1fr_1.6fr_1fr] md:items-center">
                    <div>
                        <h3 class="text-2xl font-bold text-night-900">{{ $plan->name }}</h3>
                        @if ($plan->audience)<p class="text-slate-600">{{ $plan->audience }}</p>@endif
                    </div>
                    <p class="text-slate-700">
                        {{ $plan->max_sites ? $plan->max_sites.' sites surveillés' : 'Sites illimités' }}, un contrôle {{ $plan->min_interval_minutes > 1 ? 'toutes les '.$plan->min_interval_minutes.' minutes' : 'chaque minute' }}, {{ $plan->includes_whatsapp ? 'alertes email et WhatsApp' : 'alertes email' }}.
                    </p>
                    <p class="md:text-right">
                        @if ($plan->price_validated)
                            <span class="text-2xl font-bold text-night-900">{{ \App\Support\Money::xof($plan->monthly_price_xof) }}</span> <span class="text-slate-600">par mois</span>
                        @endif
                    </p>
                </li>
            @endforeach
        </ul>
        <p class="mt-6"><a href="{{ route('pricing') }}" class="link">Comparer les offres en détail</a></p>
    </div>
</section>
@endif

<section id="faq" class="scroll-mt-4 bg-white">
    <div class="mx-auto grid max-w-6xl gap-10 px-4 py-20 sm:px-6 sm:py-28 lg:grid-cols-[1fr_1.6fr] lg:gap-16">
        <div>
            <h2 class="display text-3xl text-night-900 sm:text-[2.75rem]">Questions fréquentes</h2>
            <p class="mt-5 text-slate-600">Une autre question ? <a href="{{ route('contact') }}" class="link">Écrivez-nous</a>.</p>
        </div>
        <div class="divide-y divide-slate-200 border-y border-slate-200">
            @foreach ($faq as [$question, $answer])
                <details class="group" @if ($loop->first) open @endif>
                    <summary class="flex cursor-pointer list-none items-start justify-between gap-6 rounded-sm py-5 text-lg font-semibold text-night-900 hover:text-electric-600 focus-visible:outline-2 focus-visible:outline-electric-500 [&::-webkit-details-marker]:hidden">
                        {{ $question }}
                        <x-icon name="plus" class="mt-1 h-5 w-5 shrink-0 text-electric-600 transition-transform group-open:rotate-45 motion-reduce:transition-none"/>
                    </summary>
                    <p class="max-w-2xl pb-6 leading-relaxed text-slate-600">{{ $answer }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>

@guest
<section class="bg-electric-600 text-white">
    <div class="mx-auto flex max-w-6xl flex-col gap-8 px-4 py-16 sm:px-6 sm:py-20 md:flex-row md:items-center md:justify-between">
        <h2 class="display max-w-2xl text-3xl sm:text-[2.75rem]">Mettez vos premiers sites sous surveillance</h2>
        <a href="{{ route('register') }}" class="btn-light shrink-0 self-start px-6 py-3.5 text-base md:self-auto">Créer mon agence</a>
    </div>
</section>
@endguest
@endsection
