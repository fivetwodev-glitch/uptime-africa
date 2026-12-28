@extends('layouts.app')

@section('title', 'Tarifs en FCFA · Surveillance de sites web')
@section('description', 'Tarifs d\'Uptimaafrica : offres de surveillance de sites web en FCFA pour freelances et agences web d\'Afrique francophone. Alertes email et WhatsApp, essai offert.')

@php
    $validatedPlans = $plans->filter->price_validated;
@endphp

@if ($validatedPlans->isNotEmpty())
@push('structured-data')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'SoftwareApplication',
    'name' => config('app.name'),
    'applicationCategory' => 'BusinessApplication',
    'operatingSystem' => 'Web',
    'url' => rtrim(config('app.url'), '/').'/',
    'offers' => $validatedPlans->map(fn ($plan) => [
        '@type' => 'Offer',
        'name' => $plan->name,
        'price' => (string) $plan->monthly_price_xof,
        'priceCurrency' => 'XOF',
        'url' => rtrim(config('app.url'), '/').route('pricing', absolute: false),
    ])->values()->all(),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush
@endif

@section('content')
<section class="bg-night-900">
    <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
        <h1 class="text-4xl font-extrabold tracking-tight text-white">Tarifs de la surveillance de sites web</h1>
        <p class="mt-4 max-w-2xl text-lg text-slate-300">
            Des offres en francs CFA pour les freelances et les agences web d'Afrique francophone.
            Un essai est offert à l'inscription.
        </p>
    </div>
</section>

<section class="bg-slate-50">
    <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
        @if ($plans->isEmpty())
            <p class="text-slate-600">Les offres seront publiées très prochainement.</p>
        @else
            <div class="grid gap-6 lg:grid-cols-3">
                @foreach ($plans as $plan)
                    <article class="card flex flex-col p-6">
                        <h2 class="text-xl font-bold text-night-900">{{ $plan->name }}</h2>
                        @if ($plan->audience)<p class="text-sm text-slate-500">{{ $plan->audience }}</p>@endif
                        <p class="mt-4">
                            @if ($plan->price_validated)
                                <span class="text-3xl font-bold text-night-900">{{ \App\Support\Money::xof($plan->monthly_price_xof) }}</span> <span class="text-sm text-slate-500">/ mois</span>
                                @if ($plan->yearly_price_xof)<span class="block text-xs text-slate-500">ou {{ \App\Support\Money::xof($plan->yearly_price_xof) }} / an</span>@endif
                            @else
                                <span class="text-base font-semibold text-slate-500">Tarif bientôt disponible</span>
                            @endif
                        </p>
                        @if ($plan->tagline)<p class="mt-3 text-sm text-slate-600">{{ $plan->tagline }}</p>@endif
                        <ul class="mt-4 flex-1 space-y-2 text-sm text-slate-600">
                            <li class="flex gap-2"><x-icon name="check" class="h-4 w-4 shrink-0 text-electric-500"/>{{ $plan->max_sites }} sites surveillés</li>
                            <li class="flex gap-2"><x-icon name="check" class="h-4 w-4 shrink-0 text-electric-500"/>{{ $plan->max_clients ? $plan->max_clients.' clients' : 'Clients illimités' }}</li>
                            <li class="flex gap-2"><x-icon name="check" class="h-4 w-4 shrink-0 text-electric-500"/>{{ $plan->max_users }} utilisateur(s)</li>
                            <li class="flex gap-2"><x-icon name="check" class="h-4 w-4 shrink-0 text-electric-500"/>Contrôle toutes les {{ $plan->min_interval_minutes }} min</li>
                            <li class="flex gap-2"><x-icon name="check" class="h-4 w-4 shrink-0 text-electric-500"/>Historique {{ $plan->retention_days }} jours</li>
                            <li class="flex gap-2"><x-icon name="check" class="h-4 w-4 shrink-0 text-electric-500"/>{{ $plan->includes_whatsapp ? 'Alertes email et WhatsApp' : 'Alertes email' }}</li>
                            @foreach (\App\Enums\PlanFeature::cases() as $feature)
                                @if ($plan->hasFeature($feature))
                                    <li class="flex gap-2"><x-icon name="check" class="h-4 w-4 shrink-0 text-electric-500"/>{{ $feature->label() }}</li>
                                @endif
                            @endforeach
                        </ul>
                        <a href="{{ route('register') }}" class="btn-primary mt-6 justify-center">Commencer l'essai</a>
                    </article>
                @endforeach
            </div>
        @endif
        <p class="mt-10 text-sm text-slate-500">
            Paiement en FCFA, par mois ou par an. Une question sur les offres ?
            <a href="{{ route('home') }}#faq" class="link">Consultez la FAQ</a> ou <a href="{{ route('contact') }}" class="link">écrivez-nous</a>.
        </p>
    </div>
</section>
@endsection
