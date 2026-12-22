<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="GMAO PRO : gestion du parc technique, des équipements, des affectations et des maintenances.">
    <meta name="theme-color" content="#0b2627">
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', 'Tableau de bord') · GMAO PRO">
    <meta property="og:description" content="Gestion du parc technique, des équipements et des maintenances.">
    <meta property="og:image" content="{{ asset('images/logo-gmao.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-gmao.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-gmao.png') }}">
    <title>@yield('title', 'Tableau de bord') · GMAO PRO</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas text-slate-900 antialiased">
    <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-control focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-brand-800 focus:shadow-raised">Aller au contenu</a>

    @php
        $pendingRequestCount = \App\Models\InterventionRequest::pending()->count();
        $sections = [
            'Espace de travail' => [
                ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Vue d’ensemble', 'icon' => 'dashboard'],
                ['route' => 'equipements.index', 'match' => 'equipements.*', 'label' => 'Équipements', 'icon' => 'equipment'],
                ['route' => 'receptions.index', 'match' => 'receptions.*', 'label' => 'Réceptions', 'icon' => 'reception'],
                ['route' => 'fournisseurs.index', 'match' => 'fournisseurs.*', 'label' => 'Fournisseurs', 'icon' => 'supplier'],
                ['route' => 'affectations.index', 'match' => 'affectations.*', 'label' => 'Affectations', 'icon' => 'assignment'],
                ['route' => 'maintenances.index', 'match' => 'maintenances.*', 'label' => 'Maintenances', 'icon' => 'wrench'],
                ['route' => 'interventions.index', 'match' => 'interventions.*', 'label' => 'Demandes', 'icon' => 'request', 'badge' => $pendingRequestCount],
                ['route' => 'reports.index', 'match' => 'reports.*', 'label' => 'Rapports', 'icon' => 'report'],
            ],
        ];
        if (auth()->user()->can('manage-users')) {
            $sections['Administration'] = [
                ['route' => 'utilisateurs.index', 'match' => 'utilisateurs.*', 'label' => 'Utilisateurs', 'icon' => 'users'],
                ['route' => 'logs.index', 'match' => 'logs.*', 'label' => 'Historique', 'icon' => 'history'],
            ];
            if (auth()->user()->can('manage-referentials')) {
                $sections['Administration'][] = ['route' => 'categories.index', 'match' => 'categories.*', 'label' => 'Catégories', 'icon' => 'category'];
                $sections['Administration'][] = ['route' => 'services.index', 'match' => 'services.*', 'label' => 'Services', 'icon' => 'service'];
            }
        }
    @endphp

    <div class="min-h-screen">
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 max-w-[85vw] -translate-x-full flex-col overflow-y-auto overscroll-contain bg-brand-950 px-4 py-5 text-slate-300 transition-transform duration-200 lg:max-w-none lg:translate-x-0">
            <a href="{{ route('dashboard') }}" class="mb-8 flex shrink-0 items-center gap-3 rounded-control px-2 py-1">
                <img src="{{ asset('images/logo-gmao.png') }}" alt="" class="size-10 rounded-control object-cover ring-1 ring-white/10">
                <span>
                    <span class="block text-base font-bold tracking-wide text-white">GMAO PRO</span>
                    <span class="block text-xs text-slate-400">Service biomédical</span>
                </span>
            </a>

            @foreach ($sections as $sectionLabel => $items)
                <p @class(['mb-2 px-3 text-[11px] font-bold uppercase tracking-[0.16em] text-slate-400', 'mt-8' => ! $loop->first])>{{ $sectionLabel }}</p>
                <nav aria-label="{{ $sectionLabel }}">
                    <ul class="space-y-0.5">
                        @foreach ($items as $item)
                            @php($active = request()->routeIs($item['match']))
                            <li>
                                <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif @class([
                                    'relative flex min-h-11 items-center gap-3 rounded-control px-3 text-sm font-medium transition-colors duration-150',
                                    'bg-white/10 text-white' => $active,
                                    'text-slate-300 hover:bg-white/5 hover:text-white' => ! $active,
                                ])>
                                    @if ($active)<span class="absolute inset-y-2 left-0 w-0.5 rounded-full bg-brand-300" aria-hidden="true"></span>@endif
                                    <x-icon :name="$item['icon']" @class(['size-5', 'text-brand-300' => $active, 'text-slate-400' => ! $active]) />
                                    <span class="flex-1">{{ $item['label'] }}</span>
                                    @if (($item['badge'] ?? 0) > 0)
                                        <span class="rounded-full bg-red-600 px-2 py-0.5 text-[11px] font-bold tabular-nums text-white">{{ $item['badge'] }}<span class="sr-only"> nouvelle(s) demande(s)</span></span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endforeach

            <p class="mt-auto px-3 pt-8 text-xs text-slate-500">EPHD Ferké · GMAO PRO</p>
        </aside>

        <div id="sidebar-overlay" class="fixed inset-0 z-30 hidden bg-slate-950/60 lg:hidden"></div>

        <div class="min-w-0 overflow-x-clip lg:ml-64">
            <header class="sticky top-0 z-20 border-b border-line bg-white/95 backdrop-blur">
                <div class="flex min-h-16 items-center justify-between gap-2 px-3 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-2 sm:gap-3">
                        <button id="menu-toggle" type="button" class="inline-flex size-11 shrink-0 items-center justify-center rounded-control text-slate-700 hover:bg-slate-100 lg:hidden" aria-label="Ouvrir le menu" aria-controls="sidebar" aria-expanded="false"><x-icon name="menu" /></button>
                        <p class="truncate text-sm font-semibold text-slate-700 lg:hidden xl:block">@yield('page-heading', 'Vue d’ensemble')</p>
                    </div>
                    <form method="GET" action="{{ route('equipements.index') }}" role="search" class="hidden max-w-md flex-1 md:block">
                        <label for="recherche-globale" class="sr-only">Rechercher un équipement</label>
                        <div class="relative">
                            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-500" />
                            <input id="recherche-globale" type="search" name="search" value="{{ request()->routeIs('equipements.index') ? request('search') : '' }}" placeholder="Rechercher un équipement, un code, une marque…" class="h-10 w-full rounded-full border border-line bg-slate-50 pl-10 pr-4 text-sm text-slate-900 placeholder:text-slate-500 focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-4 focus:ring-brand-600/15">
                        </div>
                    </form>
                    <div class="flex shrink-0 items-center gap-1 sm:gap-2">
                        <a href="{{ route('interventions.index') }}" class="relative inline-flex size-11 items-center justify-center rounded-full text-slate-700 hover:bg-slate-100" aria-label="Demandes d’intervention{{ $pendingRequestCount > 0 ? ' : '.$pendingRequestCount.' en attente' : '' }}">
                            <x-icon name="request" />
                            @if ($pendingRequestCount > 0)<span class="absolute right-2.5 top-2.5 size-2.5 rounded-full bg-red-600 ring-2 ring-white" aria-hidden="true"></span>@endif
                        </a>
                        <a href="{{ route('profile.edit') }}" class="flex min-h-11 items-center gap-3 rounded-control px-2 hover:bg-slate-50">
                            <span class="hidden text-right sm:block">
                                <span class="block text-sm font-semibold text-slate-800">{{ auth()->user()->full_name }}</span>
                                <span class="block text-xs capitalize text-slate-600">{{ auth()->user()->role }}</span>
                            </span>
                            @if (auth()->user()->profilePhotoDataUri())
                                <img class="size-9 rounded-full object-cover" src="{{ auth()->user()->profilePhotoDataUri() }}" alt="">
                            @else
                                <span class="flex size-9 items-center justify-center rounded-full bg-brand-100 text-sm font-bold text-brand-800" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->prenom ?: auth()->user()->email, 0, 1)) }}</span>
                            @endif
                            <span class="sr-only sm:hidden">Mon profil</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="inline-flex min-h-11 items-center gap-2 rounded-control px-3 text-sm font-semibold text-slate-700 hover:bg-red-50 hover:text-red-700">
                                <x-icon name="logout" class="size-4" /><span class="hidden sm:inline">Déconnexion</span><span class="sr-only sm:hidden">Déconnexion</span>
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <main id="contenu" tabindex="-1" class="mx-auto w-full max-w-[1600px] px-3 py-5 focus:outline-none sm:px-6 sm:py-7 lg:px-8">
                @if (session('success'))
                    <div role="status" class="mb-6 flex items-start gap-3 rounded-card border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                        <x-icon name="check" class="mt-0.5 size-4 text-emerald-700" /><span>{{ session('success') }}</span>
                    </div>
                @endif
                @if ($errors->any())
                    <div role="alert" class="mb-6 flex items-start gap-3 rounded-card border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
                        <x-icon name="alert" class="mt-0.5 size-4 text-red-700" />
                        <div>
                            <p class="font-semibold">Certaines informations doivent être vérifiées.</p>
                            <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
