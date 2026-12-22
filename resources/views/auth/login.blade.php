<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Connectez-vous à GMAO PRO pour gérer les équipements biomédicaux et leurs maintenances.">
    <meta name="theme-color" content="#effaf9">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Connexion · GMAO PRO">
    <meta property="og:description" content="Gestion du parc biomédical, des équipements et des maintenances.">
    <meta property="og:image" content="{{ asset('images/logo-gmao.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-gmao.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-gmao.png') }}">
    <title>Connexion · GMAO PRO</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    // Photo facultative : déposez une image libre de droits sous public/images/connexion-hopital.jpg
    // pour remplacer l'illustration.
    $heroPhoto = file_exists(public_path('images/connexion-hopital.jpg')) ? asset('images/connexion-hopital.jpg') : null;
    $pill = 'block h-12 w-full rounded-full border border-slate-200 bg-white pl-[3.75rem] pr-4 text-base text-slate-900 shadow-sm transition-colors placeholder:text-slate-500 focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/15 sm:text-sm';
@endphp
<body class="relative min-h-dvh overflow-x-hidden bg-brand-50 text-slate-900 antialiased">
    {{-- Formes décoratives d'angle --}}
    <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
        <div class="absolute -left-36 -top-36 size-64 rounded-[45%_55%_60%_40%] bg-brand-500"></div>
        <svg class="absolute left-0 top-56 w-72 text-brand-400" viewBox="0 0 300 120" fill="none"><path d="M0 20c60 10 90 70 150 60s90-60 150-40" stroke="currentColor" stroke-width="2" stroke-dasharray="3 8" stroke-linecap="round"/></svg>
        <div class="absolute -bottom-28 -right-20 size-96 rounded-[60%_40%_45%_55%] bg-brand-200"></div>
        <div class="absolute -bottom-16 -right-10 size-64 rounded-[55%_45%_50%_50%] bg-brand-400/70"></div>
        <svg class="absolute bottom-24 right-0 w-80 text-brand-500" viewBox="0 0 320 100" fill="none"><path d="M0 80c70-10 100-60 170-55s100 40 150 20" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
    </div>

    <main class="relative mx-auto grid min-h-dvh w-full max-w-6xl place-content-center items-center justify-items-center gap-8 px-4 py-8 sm:px-8 lg:grid-cols-2 lg:gap-16 lg:py-10">
        {{-- ============ Colonne visuelle ============ --}}
        <section class="flex w-full flex-col items-center text-center" aria-label="Présentation de GMAO PRO">
            <a href="{{ route('login') }}" class="flex items-center gap-3 rounded-control">
                <img src="{{ asset('images/logo-gmao.png') }}" alt="" width="56" height="56" class="size-12 rounded-2xl object-cover shadow-card sm:size-14">
                <span class="text-left">
                    <span class="block text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl">GMAO <span class="text-brand-600">PRO</span></span>
                    <span class="block text-xs font-semibold uppercase tracking-[0.16em] text-slate-600">Service biomédical · EPHD Ferké</span>
                </span>
            </a>

            <p class="mt-5 text-lg font-semibold text-slate-800 sm:text-xl">
                Du matériel fiable, <span class="relative whitespace-nowrap text-brand-700">des soins sûrs !<svg class="absolute -bottom-2 left-0 w-full text-brand-400" viewBox="0 0 200 10" fill="none" preserveAspectRatio="none" aria-hidden="true"><path d="M2 7c60-6 130-6 196-2" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg></span>
            </p>

            <div class="relative mx-auto mt-6 hidden w-full max-w-lg sm:block lg:mt-8">
                @if ($heroPhoto)
                    <img src="{{ $heroPhoto }}" alt="Service biomédical de l’hôpital et ses équipements" width="1200" height="900" class="aspect-[4/3] w-full rounded-[2.5rem] object-cover shadow-raised ring-8 ring-white">
                @else
                    <x-biomedical-illustration class="h-auto w-full drop-shadow-sm" />
                @endif

                {{-- Pastilles flottantes : ce que fait l'application --}}
                <ul class="pointer-events-none absolute inset-0 hidden text-left text-xs font-semibold text-slate-800 md:block" aria-label="Fonctions principales">
                    <li class="absolute -left-4 bottom-[22%] flex items-center gap-2 rounded-full bg-white/95 py-1.5 pl-1.5 pr-3 shadow-card ring-1 ring-line"><span class="flex size-7 items-center justify-center rounded-full bg-brand-600 text-white"><x-icon name="wrench" class="size-4" /></span>Maintenance préventive</li>
                    <li class="absolute -right-6 top-[25%] flex items-center gap-2 rounded-full bg-white/95 py-1.5 pl-1.5 pr-3 shadow-card ring-1 ring-line"><span class="flex size-7 items-center justify-center rounded-full bg-brand-600 text-white"><x-icon name="qr" class="size-4" /></span>Signalement par QR code</li>
                    <li class="absolute bottom-[6%] right-[18%] flex items-center gap-2 rounded-full bg-white/95 py-1.5 pl-1.5 pr-3 shadow-card ring-1 ring-line"><span class="flex size-7 items-center justify-center rounded-full bg-brand-600 text-white"><x-icon name="activity" class="size-4" /></span>Disponibilité du parc</li>
                </ul>
            </div>
        </section>

        {{-- ============ Carte de connexion ============ --}}
        <section class="relative mx-auto w-full max-w-md">
            <div class="absolute -right-4 -top-5 h-24 w-40 rotate-6 rounded-[2rem] bg-brand-500" aria-hidden="true"></div>
            <div class="absolute -bottom-5 -left-4 h-24 w-40 -rotate-6 rounded-[2rem] bg-brand-300" aria-hidden="true"></div>

            <div class="relative rounded-[2rem] bg-white px-6 py-8 shadow-raised ring-1 ring-line sm:px-10 sm:py-10">
                <div class="flex items-center justify-center gap-3">
                    <svg class="w-6 text-brand-500" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6l7 4M3 13h8M4 20l7-4" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">Connectez-vous</h1>
                    <svg class="w-6 -scale-x-100 text-brand-500" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6l7 4M3 13h8M4 20l7-4" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
                </div>
                <p class="mt-2 text-center text-sm leading-6 text-slate-600">Accédez à votre espace de gestion du matériel biomédical et des maintenances.</p>

                @if ($errors->any())
                    <div role="alert" class="mt-6 flex items-start gap-2 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                        <x-icon name="alert" class="mt-0.5 size-4 text-red-700" />{{ $errors->first() }}
                    </div>
                @endif

                <form class="mt-7 space-y-5" method="POST" action="{{ route('login.store') }}">
                    @csrf
                    <div>
                        <label for="email" class="mb-1.5 block pl-4 text-sm font-semibold text-slate-800">Adresse e-mail</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-1.5 top-1/2 flex size-9 -translate-y-1/2 items-center justify-center rounded-full bg-brand-600 text-white" aria-hidden="true"><x-icon name="mail" class="size-4" /></span>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" inputmode="email" required autofocus @error('email') aria-invalid="true" @enderror class="{{ $pill }}" placeholder="prenom.nom@hopital.ci">
                        </div>
                    </div>
                    <div>
                        <label for="password" class="mb-1.5 block pl-4 text-sm font-semibold text-slate-800">Mot de passe</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-1.5 top-1/2 flex size-9 -translate-y-1/2 items-center justify-center rounded-full bg-brand-600 text-white" aria-hidden="true"><x-icon name="lock" class="size-4" /></span>
                            <input id="password" name="password" type="password" autocomplete="current-password" required class="{{ $pill }} pr-14" placeholder="Votre mot de passe">
                            <button type="button" data-toggle-password="password" aria-controls="password" aria-pressed="false" aria-label="Afficher le mot de passe" class="absolute right-1 top-1/2 flex size-10 -translate-y-1/2 items-center justify-center rounded-full text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900">
                                <x-icon name="eye" class="size-5" data-when="hidden" />
                                <x-icon name="eye-off" class="hidden size-5" data-when="shown" />
                            </button>
                        </div>
                    </div>
                    <label class="flex min-h-11 items-center gap-3 pl-4 text-sm text-slate-700">
                        <input type="checkbox" name="remember" value="1" class="size-4 rounded border-slate-300 accent-brand-700">
                        Garder ma session ouverte
                    </label>
                    <button type="submit" data-loading-text="Connexion en cours…" class="flex min-h-12 w-full items-center justify-center gap-2 rounded-full bg-brand-700 px-6 text-base font-semibold text-white shadow-card transition-colors hover:bg-brand-800 disabled:opacity-60 sm:text-sm">
                        Ouvrir ma session <x-icon name="arrow-right" class="size-4" />
                    </button>
                </form>

                <div class="mt-8 flex items-center gap-3 text-brand-500" aria-hidden="true">
                    <span class="h-px flex-1 bg-slate-200"></span>
                    <x-icon name="heart-pulse" class="size-5" />
                    <span class="h-px flex-1 bg-slate-200"></span>
                </div>
                <p class="mt-4 text-center text-xs leading-5 text-slate-600">Espace réservé aux agents autorisés.<br>En cas de difficulté, contactez l’administrateur du service biomédical.</p>
            </div>
        </section>
    </main>
</body>
</html>
