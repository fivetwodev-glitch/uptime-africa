@extends('layouts.app')

@section('title', 'Contact')
@section('description', 'Contacter l\'équipe d\'Uptimaafrica : question sur le service, l\'abonnement, un paiement ou vos données.')

@section('content')
<section class="bg-night-900">
    <div class="mx-auto max-w-3xl px-4 py-14 sm:px-6">
        <h1 class="text-4xl font-extrabold tracking-tight text-white">Contact</h1>
    </div>
</section>
<section class="bg-white">
    <div class="mx-auto max-w-3xl space-y-8 px-4 py-14 text-slate-600 sm:px-6">
        <div>
            <h2 class="text-xl font-bold text-night-900">Nous écrire</h2>
            <p class="mt-2">Une question sur le service, un abonnement, un paiement ou vos données ?</p>
            @if (filled($contactEmail))<p class="mt-2">Email : <a href="mailto:{{ $contactEmail }}" class="link">{{ $contactEmail }}</a></p>@endif
            @if (filled($publisher['phone']))<p class="mt-2">Téléphone : {{ $publisher['phone'] }}</p>@endif
            @if (filled($publisher['address']))<p class="mt-2">Adresse : {{ $publisher['address'] }}</p>@endif
        </div>
        <div>
            <h2 class="text-xl font-bold text-night-900">Signaler un problème</h2>
            <p class="mt-2">Si vous recevez un message suspect qui se présente comme venant d'Uptimaafrica, transférez-le à cette même adresse. Nous ne demandons jamais votre mot de passe, ni par email, ni par WhatsApp.</p>
        </div>
    </div>
</section>
@endsection
