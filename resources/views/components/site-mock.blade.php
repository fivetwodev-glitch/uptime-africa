@props(['name', 'image', 'headline', 'accent', 'ms', 'layout' => 'cover', 'down' => false])
{{-- Aperçu d'un site web fictif et de son état. Décoratif : le texte utile est à côté. --}}
<div {{ $attributes->merge(['class' => 'w-72 shrink-0 sm:w-80']) }}>
    <div class="overflow-hidden rounded-xl bg-white shadow-lg shadow-night-900/10 ring-1 ring-night-900/10">
        <div class="flex items-center gap-1.5 bg-slate-100 px-3 py-2">
            <i class="h-2 w-2 rounded-full bg-slate-300"></i><i class="h-2 w-2 rounded-full bg-slate-300"></i><i class="h-2 w-2 rounded-full bg-slate-300"></i>
        </div>
        <div class="relative aspect-4/3 overflow-hidden">
            @if ($layout === 'cover')
                <img src="{{ asset("images/accueil/{$image}-560.webp") }}" alt="" width="560" height="420" loading="lazy" class="h-full w-full object-cover">
                <div class="absolute inset-0 bg-linear-to-t from-black/75 via-black/10 to-black/40"></div>
                <div class="absolute inset-x-4 top-3 flex items-center justify-between text-xs text-white">
                    <b>{{ $name }}</b><span class="flex gap-1"><i class="h-0.5 w-4 bg-white/80"></i><i class="h-0.5 w-4 bg-white/80"></i></span>
                </div>
                <div class="absolute inset-x-4 bottom-4 text-white">
                    <p class="text-xl leading-tight font-bold">{{ $headline }}</p>
                    <span class="mt-2.5 block h-5 w-20 rounded" style="background: {{ $accent }}"></span>
                </div>
            @else
                <div class="flex h-full flex-col">
                    <div class="flex items-center justify-between px-4 py-2.5 text-xs text-white" style="background: {{ $accent }}">
                        <b>{{ $name }}</b><span class="flex gap-1.5"><i class="h-1 w-6 rounded bg-white/60"></i><i class="h-1 w-6 rounded bg-white/60"></i><i class="h-1 w-6 rounded bg-white/60"></i></span>
                    </div>
                    <div class="grid min-h-0 flex-1 grid-cols-2">
                        <div class="flex flex-col justify-center gap-2 p-4 text-night-900">
                            <p class="text-lg leading-tight font-bold">{{ $headline }}</p>
                            <i class="h-1.5 w-full rounded bg-slate-200"></i><i class="h-1.5 w-3/4 rounded bg-slate-200"></i>
                            <span class="mt-1 h-5 w-16 rounded" style="background: {{ $accent }}"></span>
                        </div>
                        <img src="{{ asset("images/accueil/{$image}-560.webp") }}" alt="" width="560" height="420" loading="lazy" class="h-full min-h-0 w-full object-cover">
                    </div>
                </div>
            @endif
            @if ($down)
                <div class="cycle-down absolute inset-0 flex flex-col items-center justify-center bg-slate-50 text-center">
                    <p class="text-4xl font-bold text-slate-400">503</p>
                    <p class="mt-1 text-sm text-slate-500">Service indisponible</p>
                </div>
            @endif
        </div>
    </div>
    <div class="mt-4 grid grid-cols-[1fr_5.5rem] items-center gap-4 px-1">
        <div class="checks">
            @for ($i = 0; $i < 24; $i++)<i @class(['cycle-check' => $down && $i > 21])></i>@endfor
        </div>
        <p class="grid text-right text-sm font-semibold tabular-nums">
            <span class="col-start-1 row-start-1 text-emerald-700 {{ $down ? 'cycle-up opacity-0' : '' }}">{{ $ms }} ms</span>
            @if ($down)<span class="cycle-down col-start-1 row-start-1 text-rose-700">Hors ligne</span>@endif
        </p>
    </div>
</div>
