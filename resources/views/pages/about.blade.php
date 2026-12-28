@extends('layouts.app')

@section('title', 'À propos')
@section('description', 'Qui est derrière Uptimaafrica, ce que fait le service de surveillance de sites web et comment il fonctionne.')

@section('content')
<section class="bg-night-900">
    <div class="mx-auto max-w-3xl px-4 py-14 sm:px-6">
        <h1 class="text-4xl font-extrabold tracking-tight text-white">À propos</h1>
    </div>
</section>
<section class="bg-white">
    <div class="mx-auto max-w-3xl space-y-8 px-4 py-14 text-slate-600 sm:px-6">
        <div>
            <h2 class="text-xl font-bold text-night-900">Ce que nous faisons</h2>
            <p class="mt-2">Uptimaafrica est un service en ligne de surveillance de sites web, destiné aux agences web, freelances et prestataires d'Afrique francophone. Vous ajoutez les sites de vos clients, nous contrôlons leur disponibilité et vous êtes alerté quand l'un d'eux ne répond plus.</p>
        </div>
        <div>
            <h2 class="text-xl font-bold text-night-900">Comment ça marche</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li>La disponibilité de chaque site est contrôlée à intervalle régulier, au moyen du service UptimeRobot.</li>
                <li>Un incident est ouvert après deux échecs consécutifs, pour éviter les fausses alertes.</li>
                <li>Vous êtes prévenu de la panne, puis du retour en ligne.</li>
                <li>Les données de chaque agence sont isolées de celles des autres.</li>
            </ul>
        </div>
        <div>
            <h2 class="text-xl font-bold text-night-900">Ce que nous ne faisons pas</h2>
            <p class="mt-2">Nous ne demandons jamais les mots de passe ni les accès d'administration des sites surveillés : seule leur adresse publique est nécessaire. Nous ne vendons pas les données de nos utilisateurs.</p>
        </div>
        <div>
            <h2 class="text-xl font-bold text-night-900">Qui sommes-nous</h2>
            <p class="mt-2">@if (filled($publisher['name']))Uptimaafrica est édité par {{ $publisher['name'] }}. @endif
Les informations sur l'éditeur figurent dans les <a href="{{ route('legal') }}" class="link">mentions légales</a>, et vous pouvez <a href="{{ route('contact') }}" class="link">nous écrire</a> à tout moment.</p>
        </div>
    </div>
</section>
@endsection
