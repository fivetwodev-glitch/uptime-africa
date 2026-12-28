@extends('layouts.app')

@section('title', 'Politique de confidentialité')
@section('description', 'Quelles données Uptimaafrica collecte, pourquoi, avec qui elles sont partagées et comment exercer vos droits.')

@section('content')
<section class="bg-night-900">
    <div class="mx-auto max-w-3xl px-4 py-14 sm:px-6">
        <h1 class="text-4xl font-extrabold tracking-tight text-white">Politique de confidentialité</h1>
    </div>
</section>
<section class="bg-white">
    <div class="mx-auto max-w-3xl space-y-8 px-4 py-14 text-slate-600 sm:px-6">
        <div>
            <h2 class="text-xl font-bold text-night-900">Données collectées</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li>Compte : nom, adresse email, nom de l'agence et mot de passe, enregistré sous forme chiffrée irréversible.</li>
                <li>Données que vous saisissez : clients, adresses des sites surveillés, emails et numéros WhatsApp destinataires des alertes.</li>
                <li>Abonnement : offre choisie, montants, dates et statut des paiements.</li>
                <li>Sécurité : adresse IP, navigateur et journal des actions sensibles.</li>
            </ul>
        </div>
        <div>
            <h2 class="text-xl font-bold text-night-900">Utilisation</h2>
            <p class="mt-2">Ces données servent à fournir la surveillance, envoyer les alertes, gérer votre abonnement et protéger les comptes. Elles ne sont ni vendues ni utilisées pour de la publicité.</p>
        </div>
        <div>
            <h2 class="text-xl font-bold text-night-900">Prestataires</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li>Hostinger : hébergement du site, de la base de données et des emails.</li>
                <li>UptimeRobot : contrôle des adresses des sites surveillés.</li>
                <li>Meta (WhatsApp) : envoi des alertes WhatsApp, si vous activez ce canal.</li>
                <li>SasPay : traitement des paiements en ligne. Uptimaafrica ne reçoit pas vos codes de paiement.</li>
            </ul><p class="mt-2">Certains de ces prestataires peuvent traiter des données hors de votre pays.</p>
        </div>
        <div>
            <h2 class="text-xl font-bold text-night-900">Cookies</h2>
            <p class="mt-2">Le site utilise uniquement les cookies nécessaires à la connexion et à la sécurité des formulaires. Aucun cookie publicitaire ni de mesure d'audience.</p>
        </div>
        <div>
            <h2 class="text-xl font-bold text-night-900">Durée de conservation</h2>
            <p class="mt-2">Les données du compte sont conservées tant que l'agence utilise le service. L'historique des contrôles accessible dépend de l'offre choisie. Vous pouvez demander la suppression de votre compte à tout moment.</p>
        </div>
        <div>
            <h2 class="text-xl font-bold text-night-900">Vos droits</h2>
            <p class="mt-2">Vous pouvez demander l'accès à vos données, leur correction ou leur suppression{{ filled($contactEmail) ? ' en écrivant à' : '' }}
            @if (filled($contactEmail))<a href="mailto:{{ $contactEmail }}" class="link">{{ $contactEmail }}</a>@endif</p>
        </div>
    </div>
</section>
@endsection
