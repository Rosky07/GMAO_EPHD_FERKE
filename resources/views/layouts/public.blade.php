<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#1e3a8a">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-gmao.png') }}">
    <title>@yield('title') · GMAO PRO</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-[#f7f7fb] text-slate-900">
    <header class="bg-gradient-to-br from-indigo-900 via-blue-800 to-teal-700 px-4 pb-16 pt-5 text-white sm:px-6">
        <div class="mx-auto flex max-w-lg items-center gap-3">
            <img src="{{ asset('images/logo-gmao.png') }}" alt="" class="size-10 rounded-xl object-cover">
            <span class="text-base font-bold tracking-wide">GMAO <span class="text-cyan-200">PRO</span></span>
            <span class="ml-auto text-xs text-blue-100">Service biomédical</span>
        </div>
    </header>
    <main class="mx-auto -mt-12 max-w-lg px-4 pb-10 sm:px-6">
        @yield('content')
    </main>
</body>
</html>
