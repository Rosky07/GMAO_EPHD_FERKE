<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Connectez-vous à GMAO PRO pour gérer les équipements et les maintenances.">
    <meta name="theme-color" content="#020617">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Connexion · GMAO PRO">
    <meta property="og:description" content="Gestion du parc technique, des équipements et des maintenances.">
    <meta property="og:image" content="{{ asset('images/logo-gmao.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-gmao.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-gmao.png') }}">
    <title>Connexion · GMAO PRO</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#18213f] text-slate-900">
    <main class="grid min-h-screen lg:grid-cols-[1.05fr_0.95fr]">
        <section class="relative hidden overflow-hidden bg-gradient-to-br from-indigo-950 via-blue-900 to-teal-800 px-8 py-10 text-white lg:flex lg:flex-col lg:justify-between xl:px-16 xl:py-14 2xl:px-20">
            <div class="absolute -right-28 -top-28 size-96 rounded-full border border-cyan-200/15"></div>
            <div class="absolute -right-8 -top-8 size-56 rounded-full border border-cyan-200/15"></div>
            <div class="absolute -bottom-32 -left-28 size-80 rounded-full bg-fuchsia-400/10 blur-3xl"></div>
            <a href="{{ route('login') }}" class="relative flex items-center gap-3">
                <img src="{{ asset('images/logo-gmao.png') }}" alt="Logo GMAO PRO" class="size-12 rounded-2xl object-cover">
                <span class="text-lg font-bold tracking-wide">GMAO <span class="text-cyan-200">PRO</span></span>
            </a>
            <div class="relative max-w-xl">
                <p class="mb-5 text-xs font-semibold uppercase tracking-[0.24em] text-cyan-200">Maintenance maîtrisée</p>
                <h1 class="text-4xl font-semibold leading-[1.12] tracking-tight xl:text-5xl 2xl:text-6xl">Tout votre parc technique, <span class="text-cyan-200">en un seul endroit.</span></h1>
                <p class="mt-6 max-w-lg text-base leading-7 text-slate-400">Pilotez vos équipements, suivez les affectations et anticipez les interventions avec clarté.</p>
            </div>
            <p class="relative text-xs text-slate-500">© {{ date('Y') }} GMAO PRO · Gestion de maintenance assistée par ordinateur</p>
        </section>

        <section class="flex min-w-0 items-center justify-center bg-[#f7f7fb] px-4 py-8 sm:px-10 sm:py-12">
            <div class="w-full max-w-md rounded-3xl border border-slate-200/70 bg-white p-6 shadow-[0_28px_80px_-35px_rgba(15,23,42,0.32)] sm:p-10">
                <a href="{{ route('login') }}" class="mb-12 flex items-center gap-3 lg:hidden">
                    <img src="{{ asset('images/logo-gmao.png') }}" alt="Logo GMAO PRO" class="size-11 rounded-2xl object-cover">
                    <span class="text-base font-bold tracking-wide text-slate-900">GMAO <span class="text-blue-700">PRO</span></span>
                </a>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-blue-700">Bienvenue</p>
                <h2 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Connectez-vous</h2>
                <p class="mt-2 text-sm leading-6 text-slate-500">Accédez à votre espace de gestion du matériel et de la maintenance.</p>

                @if ($errors->any())
                    <div role="alert" class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div>
                @endif

                <form class="mt-8 space-y-5" method="POST" action="{{ route('login.store') }}">
                    @csrf
                    <div>
                        <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-blue-600 focus:bg-white focus:ring-4 focus:ring-blue-600/10" placeholder="votre.email@exemple.com">
                    </div>
                    <div>
                        <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Mot de passe</label>
                        <input id="password" name="password" type="password" autocomplete="current-password" required class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-blue-600 focus:bg-white focus:ring-4 focus:ring-blue-600/10" placeholder="Votre mot de passe">
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remember" value="1" class="size-4 rounded border-slate-300 text-blue-700 focus:ring-blue-600">
                        Garder ma session ouverte
                    </label>
                    <button class="w-full rounded-xl bg-gradient-to-r from-indigo-700 via-blue-700 to-teal-600 px-4 py-3.5 text-sm font-semibold text-white shadow-lg shadow-blue-900/20 transition hover:brightness-110 focus:outline-none focus:ring-4 focus:ring-blue-700/20">Ouvrir ma session <span aria-hidden="true">→</span></button>
                </form>

                <p class="mt-8 text-center text-xs leading-5 text-slate-400">Votre espace est réservé aux utilisateurs autorisés.<br>En cas de difficulté, contactez l’administrateur de votre organisation.</p>
            </div>
        </section>
    </main>
</body>
</html>
