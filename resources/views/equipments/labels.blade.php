@extends('layouts.app')

@section('title', 'Étiquettes QR')
@section('page-heading', 'Étiquettes QR')

@section('content')
    <style>
        .qr-label svg { width: 100%; height: auto; display: block; }
        @media print {
            @page { size: A4 portrait; margin: 10mm; }
            body { background: #fff !important; }
            aside, #sidebar-overlay, header.sticky, .no-print { display: none !important; }
            main { margin: 0 !important; overflow: visible !important; }
            main > div { max-width: none !important; padding: 0 !important; }
            .qr-grid { gap: 6mm !important; }
            .qr-label { break-inside: avoid; box-shadow: none !important; border: 1px dashed #94a3b8 !important; }
        }
    </style>

    @php($host = parse_url($labels[0]['url'] ?? url('/'), PHP_URL_HOST))
    <header class="no-print mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <a href="{{ $single ? route('equipements.show', $single) : route('equipements.index') }}" class="text-sm font-semibold text-blue-700 hover:text-indigo-800">← Retour</a>
            <h2 class="mt-3 text-2xl font-semibold tracking-tight text-slate-950">Étiquettes QR</h2>
            <p class="mt-2 text-sm text-slate-500">Collez l’étiquette sur l’appareil : le personnel la scanne pour signaler une panne, sans compte.</p>
        </div>
        <div class="flex flex-wrap items-end gap-2">
            @unless ($single)
                <form method="GET" action="{{ route('equipements.labels') }}" class="flex items-end gap-2">
                    <label class="text-xs font-semibold text-slate-600">Catégorie
                        <select name="categorie_id" onchange="this.form.submit()" class="mt-1 block rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm">
                            <option value="">Toutes</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected($selectedCategory === $category->id)>{{ $category->nom_categorie }}</option>
                            @endforeach
                        </select>
                    </label>
                </form>
            @endunless
            <button type="button" onclick="window.print()" class="rounded-xl bg-gradient-to-r from-indigo-700 to-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:from-indigo-800 hover:to-blue-700">Imprimer ({{ count($labels) }})</button>
        </div>
    </header>

    @if (in_array($host, ['localhost', '127.0.0.1', '::1'], true))
        <div class="no-print mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="alert">
            <p class="font-semibold">Les QR codes pointent vers « {{ $host }} » : un téléphone ne pourra pas l’atteindre.</p>
            <p class="mt-1">Ouvrez cette page avec l’adresse réseau fixe du serveur (par ex. http://192.168.x.x/…) avant d’imprimer : l’adresse affichée dans le navigateur est celle inscrite dans les QR codes.</p>
        </div>
    @endif

    <section class="qr-grid grid grid-cols-2 gap-4 sm:grid-cols-3" aria-label="Étiquettes">
        @forelse ($labels as $label)
            <article class="qr-label rounded-2xl border border-slate-200 bg-white p-4 text-center shadow-sm">
                <div class="mx-auto w-full max-w-[160px]" role="img" aria-label="QR code de signalement pour {{ $label['equipment']->code_unique }}">{!! $label['svg'] !!}</div>
                <p class="mt-2 text-sm font-semibold leading-tight text-slate-900">{{ $label['equipment']->designation }}</p>
                <p class="mt-0.5 font-mono text-xs text-slate-600">{{ $label['equipment']->code_unique }}</p>
                <p class="mt-2 rounded-lg bg-slate-900 px-2 py-1 text-[11px] font-semibold text-white">Scannez pour signaler une panne</p>
            </article>
        @empty
            <p class="col-span-full rounded-2xl border border-slate-200 bg-white px-5 py-14 text-center text-sm text-slate-400">Aucun équipement en service.</p>
        @endforelse
    </section>
@endsection
