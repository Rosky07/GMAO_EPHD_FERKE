@extends('layouts.app')

@section('title', 'Rapports')
@section('page-heading', 'Rapports')

@section('content')
    <div class="mb-6">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">Pilotage et extraction</p>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-950">Rapports de l’application GMAO</h1>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Consultez les données du parc, les mouvements, les alertes et les maintenances. Chaque rapport peut être imprimé en PDF ou exporté en CSV.</p>
    </div>

    @php($icons = ['inventaire' => 'equipment', 'affectations' => 'assignment', 'alertes' => 'alert', 'receptions' => 'reception', 'fiabilite' => 'activity', 'maintenances' => 'wrench'])

    <section class="grid gap-4 xl:grid-cols-2" aria-label="Types de rapports">
        @foreach ($reports as $type => $report)
            <article class="flex flex-col rounded-card border border-line bg-surface shadow-card">
                <div class="flex flex-1 items-start gap-4 p-5 sm:p-6">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-control bg-brand-50 text-brand-700 ring-1 ring-inset ring-brand-100"><x-icon :name="$icons[$type] ?? 'report'" /></span>
                    <div class="min-w-0">
                        <h2 class="text-base font-semibold text-slate-950">{{ $report['title'] }}</h2>
                        <p class="mt-1 text-sm leading-6 text-slate-600">{{ $report['description'] }}</p>
                    </div>
                </div>
                <div class="flex flex-col justify-between gap-3 border-t border-line px-5 py-3 sm:flex-row sm:items-center sm:px-6">
                    <span class="text-xs text-slate-600">{{ count($report['headers']) }} champs exportés</span>
                    <x-button variant="secondary" size="sm" href="{{ route('reports.show', $type) }}">Générer le rapport <x-icon name="arrow-right" class="size-4" /></x-button>
                </div>
            </article>
        @endforeach
    </section>

    <aside class="mt-6 flex items-start gap-3 rounded-card border border-sky-200 bg-sky-50 p-4 text-sm text-sky-950 sm:p-5">
        <svg class="mt-0.5 size-5 shrink-0 text-sky-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
        <p class="leading-6"><strong>À savoir.</strong> Les rapports d’affectations, de maintenances, de fiabilité et de réceptions peuvent être filtrés par période. « Imprimer / PDF » ouvre la boîte de dialogue du navigateur : choisissez <strong>Enregistrer au format PDF</strong>.</p>
    </aside>
@endsection
