<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name') }}</title>
    @include('partials.seo')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-white font-public text-slate-800 antialiased">
<div class="flex min-h-full flex-col">
    <header class="@yield('header-class', 'bg-night-900')">
        <nav class="relative mx-auto flex max-w-6xl items-center justify-between px-4 py-4 sm:px-6" aria-label="Navigation principale">
            <a href="{{ route('home') }}"><x-logo dark :mono="request()->routeIs('home')"/></a>

            <button type="button" class="rounded-md p-2 text-white hover:bg-white/10 lg:hidden"
                    data-menu-toggle aria-expanded="false" aria-controls="menu-principal">
                <span class="sr-only">Ouvrir le menu</span>
                <x-icon name="menu" class="h-6 w-6"/>
            </button>

            <ul id="menu-principal" data-menu
                class="absolute inset-x-0 top-full z-20 hidden flex-col gap-1 bg-night-900 px-4 pt-2 pb-5 lg:static lg:flex lg:flex-row lg:items-center lg:gap-6 lg:bg-transparent lg:p-0">
                <li><a href="{{ route('home') }}#fonctionnalites" class="block py-2 text-sm font-medium text-white/85 hover:text-white">Fonctionnalités</a></li>
                <li><a href="{{ route('home') }}#agences" class="block py-2 text-sm font-medium text-white/85 hover:text-white">Pour les agences</a></li>
                <li><a href="{{ route('pricing') }}" class="block py-2 text-sm font-medium text-white/85 hover:text-white">Tarifs</a></li>
                @auth
                    <li><a href="{{ route('dashboard') }}" class="btn-light mt-2 lg:mt-0">Mon tableau de bord</a></li>
                @else
                    <li><a href="{{ route('login') }}" class="block py-2 text-sm font-semibold text-white">Connexion</a></li>
                    <li><a href="{{ route('register') }}" class="btn-light mt-2 lg:mt-0">Créer mon agence</a></li>
                @endauth
            </ul>
        </nav>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="bg-night-900 text-sm text-slate-300">
        <div class="mx-auto flex max-w-6xl flex-col gap-8 px-4 py-12 sm:px-6 md:flex-row md:justify-between">
            <div>
                <x-logo dark/>
                <p class="mt-4 max-w-xs">Surveillance de sites web pour les agences d'Afrique francophone.</p>
            </div>
            <ul class="grid grid-cols-2 gap-x-10 gap-y-3 sm:grid-cols-3">
                <li><a href="{{ route('pricing') }}" class="hover:text-white hover:underline">Tarifs</a></li>
                <li><a href="{{ route('home') }}#faq" class="hover:text-white hover:underline">Questions fréquentes</a></li>
                <li><a href="{{ route('about') }}" class="hover:text-white hover:underline">À propos</a></li>
                <li><a href="{{ route('contact') }}" class="hover:text-white hover:underline">Contact</a></li>
                <li><a href="{{ route('legal') }}" class="hover:text-white hover:underline">Mentions légales</a></li>
                <li><a href="{{ route('privacy') }}" class="hover:text-white hover:underline">Confidentialité</a></li>
            </ul>
        </div>
        <p class="mx-auto max-w-6xl px-4 pb-8 text-slate-400 sm:px-6">© {{ date('Y') }} Uptimaafrica{{ filled(config('uptime.publisher.name')) ? ', un service de '.config('uptime.publisher.name') : '' }}@hasSection('footer-note')<br>@yield('footer-note')@endif</p>
    </footer>
</div>
</body>
</html>
