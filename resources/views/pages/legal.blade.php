@extends('layouts.app')

@section('title', 'Mentions légales')
@section('description', 'Mentions légales d\'Uptimaafrica : éditeur du site, hébergeur et contact.')

@section('content')
<section class="bg-night-900">
    <div class="mx-auto max-w-3xl px-4 py-14 sm:px-6">
        <h1 class="text-4xl font-extrabold tracking-tight text-white">Mentions légales</h1>
    </div>
</section>
<section class="bg-white">
    <div class="mx-auto max-w-3xl space-y-8 px-4 py-14 text-slate-600 sm:px-6">
        <div>
            <h2 class="text-xl font-bold text-night-900">Éditeur du site</h2>
            <dl class="mt-3 space-y-2">
                @foreach ([
                    'Éditeur' => $publisher['name'] ?: config('app.name'),
                    'Forme juridique' => $publisher['legal_form'],
                    'Immatriculation' => $publisher['registration'],
                    'Adresse' => $publisher['address'],
                    'Téléphone' => $publisher['phone'],
                    'Email' => $contactEmail,
                    'Directeur de la publication' => $publisher['director'],
                ] as $label => $value)
                    @if (filled($value))
                        <div class="sm:flex sm:gap-4"><dt class="font-semibold text-night-900 sm:w-56">{{ $label }}</dt><dd>{{ $value }}</dd></div>
                    @endif
                @endforeach
            </dl>
        </div>
        <div>
            <h2 class="text-xl font-bold text-night-900">Hébergement</h2>
            <p class="mt-2">Le site est hébergé par Hostinger (<a href="https://www.hostinger.com" class="link" rel="noopener">hostinger.com</a>).</p>
        </div>
        <div>
            <h2 class="text-xl font-bold text-night-900">Propriété intellectuelle</h2>
            <p class="mt-2">Le nom Uptimaafrica, le logo et les textes de ce site ne peuvent être reproduits sans autorisation. Les noms et marques des sites surveillés appartiennent à leurs propriétaires.</p>
        </div>
        <div>
            <h2 class="text-xl font-bold text-night-900">Données personnelles</h2>
            <p class="mt-2">Voir la <a href="{{ route('privacy') }}" class="link">politique de confidentialité</a>.</p>
        </div>
    </div>
</section>
@endsection
