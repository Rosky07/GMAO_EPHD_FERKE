<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="GMAO PRO : gestion du parc technique, des équipements, des affectations et des maintenances.">
    <meta name="theme-color" content="#020617">
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', 'Tableau de bord') · GMAO PRO">
    <meta property="og:description" content="Gestion du parc technique, des équipements et des maintenances.">
    <meta property="og:image" content="{{ asset('images/logo-gmao.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-gmao.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-gmao.png') }}">
    <title>@yield('title', 'Tableau de bord') · GMAO PRO</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f7f7fb] text-slate-900 antialiased">
    <div class="min-h-screen">
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 flex w-72 max-w-[85vw] -translate-x-full flex-col overflow-y-auto overscroll-contain bg-gradient-to-b from-[#18213f] via-[#151e38] to-[#102b3d] px-5 py-6 text-slate-300 shadow-2xl shadow-indigo-950/20 transition-transform lg:max-w-none lg:translate-x-0">
            <a href="{{ route('dashboard') }}" class="mb-10 flex shrink-0 items-center gap-3 px-2">
                <img src="{{ asset('images/logo-gmao.png') }}" alt="Logo GMAO PRO" class="size-12 rounded-2xl object-cover shadow-lg shadow-black/20 ring-1 ring-white/10">
                <span>
                    <span class="block text-base font-bold tracking-wide text-white">GMAO <span class="text-cyan-300">PRO</span></span>
                    <span class="mt-0.5 block text-xs text-slate-400">Gestion du parc technique</span>
                </span>
            </a>

            <p class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[0.2em] text-slate-500">Espace de travail</p>
            <nav class="space-y-1.5">
                @php
                    $navigation = [
                        ['dashboard', 'Vue d’ensemble', '◫'],
                        ['equipements.index', 'Équipements', '▦'],
                        ['receptions.index', 'Réceptions', '⇩'],
                        ['fournisseurs.index', 'Fournisseurs', '⛟'],
                        ['affectations.index', 'Affectations', '↗'],
                        ['maintenances.index', 'Maintenances', '⌁'],
                        ['interventions.index', 'Demandes', '✆'],
                        ['reports.index', 'Rapports', '▤'],
                    ];
                    $pendingRequestCount = \App\Models\InterventionRequest::pending()->count();
                @endphp
                @foreach ($navigation as [$routeName, $label, $icon])
                    <a href="{{ route($routeName) }}" @class([
                        'group flex items-center gap-3 rounded-xl border px-3 py-3 text-sm font-medium transition duration-200',
                        'border-cyan-300/20 bg-gradient-to-r from-blue-500/20 to-teal-400/10 text-white shadow-sm shadow-black/10' => request()->routeIs($routeName) || $routeName === 'reports.index' && request()->routeIs('reports.*'),
                        'border-transparent text-slate-400 hover:border-white/5 hover:bg-white/[0.04] hover:text-white' => ! (request()->routeIs($routeName) || $routeName === 'reports.index' && request()->routeIs('reports.*')),
                    ])>
                        <span class="w-5 text-center text-lg text-cyan-300" aria-hidden="true">{{ $icon }}</span>
                        {{ $label }}
                        @if ($routeName === 'interventions.index' && $pendingRequestCount > 0)<span class="ml-auto rounded-full bg-rose-500 px-2 py-0.5 text-[11px] font-bold text-white" aria-label="{{ $pendingRequestCount }} nouvelle(s) demande(s)">{{ $pendingRequestCount }}</span>@endif
                        @if (request()->routeIs($routeName) || $routeName === 'reports.index' && request()->routeIs('reports.*'))<span class="ml-auto size-1.5 rounded-full bg-cyan-300 shadow-[0_0_12px_rgba(103,232,249,0.8)]" aria-hidden="true"></span>@endif
                    </a>
                @endforeach
            </nav>

            @can('manage-users')
                <p class="mb-3 mt-9 px-3 text-[10px] font-bold uppercase tracking-[0.2em] text-slate-500">Administration</p>
                <nav class="space-y-1.5">
                    <a href="{{ route('utilisateurs.index') }}" @class([
                        'group flex items-center gap-3 rounded-xl border px-3 py-3 text-sm font-medium transition duration-200',
                        'border-cyan-300/20 bg-gradient-to-r from-blue-500/20 to-teal-400/10 text-white shadow-sm shadow-black/10' => request()->routeIs('utilisateurs.*'),
                        'border-transparent text-slate-400 hover:border-white/5 hover:bg-white/[0.04] hover:text-white' => ! request()->routeIs('utilisateurs.*'),
                    ])><span class="w-5 text-center text-lg text-cyan-300" aria-hidden="true">♙</span>Utilisateurs @if (request()->routeIs('utilisateurs.*'))<span class="ml-auto size-1.5 rounded-full bg-cyan-300 shadow-[0_0_12px_rgba(103,232,249,0.8)]" aria-hidden="true"></span>@endif</a>
                    <a href="{{ route('logs.index') }}" @class([
                        'group flex items-center gap-3 rounded-xl border px-3 py-3 text-sm font-medium transition duration-200',
                        'border-cyan-300/20 bg-gradient-to-r from-blue-500/20 to-teal-400/10 text-white shadow-sm shadow-black/10' => request()->routeIs('logs.*'),
                        'border-transparent text-slate-400 hover:border-white/5 hover:bg-white/[0.04] hover:text-white' => ! request()->routeIs('logs.*'),
                    ])>
                    <span class="w-5 text-center text-lg text-cyan-300" aria-hidden="true">≡</span>Historique @if (request()->routeIs('logs.*'))<span class="ml-auto size-1.5 rounded-full bg-cyan-300 shadow-[0_0_12px_rgba(103,232,249,0.8)]" aria-hidden="true"></span>@endif</a>
                    @can('manage-referentials')
                        @foreach ([['categories', 'Catégories', '◇'], ['services', 'Services', '⌂']] as [$prefix, $label, $icon])
                            <a href="{{ route($prefix.'.index') }}" @class([
                                'group flex items-center gap-3 rounded-xl border px-3 py-3 text-sm font-medium transition duration-200',
                                'border-cyan-300/20 bg-gradient-to-r from-blue-500/20 to-teal-400/10 text-white shadow-sm shadow-black/10' => request()->routeIs($prefix.'.*'),
                                'border-transparent text-slate-400 hover:border-white/5 hover:bg-white/[0.04] hover:text-white' => ! request()->routeIs($prefix.'.*'),
                            ])><span class="w-5 text-center text-lg text-cyan-300" aria-hidden="true">{{ $icon }}</span>{{ $label }} @if (request()->routeIs($prefix.'.*'))<span class="ml-auto size-1.5 rounded-full bg-cyan-300 shadow-[0_0_12px_rgba(103,232,249,0.8)]" aria-hidden="true"></span>@endif</a>
                        @endforeach
                    @endcan
                </nav>
            @endcan

            <div class="mt-auto rounded-2xl border border-white/10 bg-gradient-to-br from-white/[0.07] to-white/[0.02] p-4">
                <span class="mb-3 flex size-8 items-center justify-center rounded-lg bg-gradient-to-br from-cyan-300/20 to-violet-300/20 text-cyan-200" aria-hidden="true">✦</span>
                <p class="text-xs font-semibold text-white">Votre parc, en un coup d’œil</p>
                <p class="mt-1 text-xs leading-5 text-slate-400">Suivez les équipements, les affectations et les interventions depuis un seul espace.</p>
            </div>
        </aside>

        <div id="sidebar-overlay" class="fixed inset-0 z-30 hidden bg-slate-950/60 backdrop-blur-sm lg:hidden"></div>

        <main class="min-w-0 overflow-x-clip lg:ml-72">
            <header class="sticky top-0 z-20 border-b border-slate-200/70 bg-white/85 shadow-[0_4px_20px_-18px_rgba(15,23,42,0.35)] backdrop-blur-xl">
                <div class="flex min-h-[78px] items-center justify-between gap-2 px-3 sm:px-8">
                    <div class="flex min-w-0 items-center gap-2 sm:gap-3">
                        <button id="menu-toggle" type="button" class="shrink-0 rounded-xl border border-slate-200 bg-white p-2 text-slate-600 shadow-sm transition hover:border-teal-200 hover:text-teal-800 lg:hidden" aria-label="Ouvrir le menu" aria-controls="sidebar" aria-expanded="false">☰</button>
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-blue-700">Espace de gestion</p>
                            <h1 class="mt-0.5 truncate text-sm font-semibold text-slate-900">@yield('page-heading', 'Vue d’ensemble')</h1>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-1 sm:gap-3">
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 rounded-xl px-1 py-1.5 transition hover:bg-slate-50 sm:gap-3 sm:px-2">
                            <span class="hidden text-right sm:block">
                                <span class="block text-sm font-semibold text-slate-800">{{ auth()->user()->full_name }}</span>
                                <span class="block text-xs capitalize text-slate-500">{{ auth()->user()->role }}</span>
                            </span>
                            @if (auth()->user()->profilePhotoDataUri())
                                <img class="size-10 rounded-full object-cover ring-2 ring-teal-100" src="{{ auth()->user()->profilePhotoDataUri() }}" alt="Photo de profil">
                            @else
                                <span class="flex size-10 items-center justify-center rounded-full bg-teal-100 text-sm font-bold text-teal-800 ring-2 ring-white">{{ mb_strtoupper(mb_substr(auth()->user()->prenom ?: auth()->user()->email, 0, 1)) }}</span>
                            @endif
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-xs font-semibold text-slate-600 shadow-sm transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 sm:px-3 sm:text-sm">Déconnexion</button>
                        </form>
                    </div>
                </div>
            </header>

            <div class="mx-auto w-full max-w-[1600px] px-3 py-5 sm:px-6 sm:py-7 lg:px-9 lg:py-9">
                @if (session('success'))
                    <div role="status" class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-200/80 bg-emerald-50 px-4 py-3.5 text-sm text-emerald-800 shadow-sm">
                        <span class="font-bold">✓</span><span>{{ session('success') }}</span>
                    </div>
                @endif
                @if ($errors->any())
                    <div role="alert" class="mb-6 rounded-2xl border border-rose-200/80 bg-rose-50 px-4 py-3.5 text-sm text-rose-800 shadow-sm">
                        <p class="font-semibold">Certaines informations doivent être vérifiées.</p>
                        <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif
                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
