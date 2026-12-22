@extends('layouts.app')

@section('title', 'Rapports')
@section('page-heading', 'Rapports')

@section('content')
    <header class="relative mb-8 overflow-hidden rounded-3xl bg-gradient-to-br from-[#0b2e68] via-blue-800 to-indigo-800 p-6 text-white shadow-[0_25px_60px_-28px_rgba(30,64,175,0.5)] sm:p-8">
        <span class="pointer-events-none absolute -right-10 -top-20 size-64 rounded-full border-[28px] border-white/10" aria-hidden="true"></span>
        <div class="relative flex items-start gap-4">
            <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-2xl ring-1 ring-white/15" aria-hidden="true">▤</span>
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-blue-200">Pilotage et extraction</p>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">Rapports de l’application GMAO</h2>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-blue-100">Consultez les données du parc, les mouvements, les alertes et les maintenances. Chaque rapport peut être imprimé en PDF ou exporté en CSV.</p>
            </div>
        </div>
    </header>

    <section class="grid gap-5 xl:grid-cols-2" aria-label="Types de rapports">
        @foreach ($reports as $type => $report)
            @php($theme = match ($type) {
                'inventaire' => [
                    'icon' => '▦',
                    'card' => 'border-blue-200 bg-gradient-to-br from-blue-50 via-white to-blue-50/70',
                    'icon_style' => 'bg-blue-100 text-blue-800 ring-blue-200',
                    'footer' => 'border-blue-100 bg-blue-50/80',
                    'button' => 'border-blue-200 text-blue-800 hover:bg-blue-100',
                ],
                'affectations' => [
                    'icon' => '↔',
                    'card' => 'border-emerald-200 bg-gradient-to-br from-emerald-50 via-white to-emerald-50/70',
                    'icon_style' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
                    'footer' => 'border-emerald-100 bg-emerald-50/80',
                    'button' => 'border-emerald-200 text-emerald-800 hover:bg-emerald-100',
                ],
                'alertes' => [
                    'icon' => '!',
                    'card' => 'border-violet-200 bg-gradient-to-br from-violet-50 via-white to-violet-50/70',
                    'icon_style' => 'bg-violet-100 text-violet-800 ring-violet-200',
                    'footer' => 'border-violet-100 bg-violet-50/80',
                    'button' => 'border-violet-200 text-violet-800 hover:bg-violet-100',
                ],
                'receptions' => [
                    'icon' => '⇩',
                    'card' => 'border-orange-200 bg-gradient-to-br from-orange-50 via-white to-orange-50/70',
                    'icon_style' => 'bg-orange-100 text-orange-800 ring-orange-200',
                    'footer' => 'border-orange-100 bg-orange-50/80',
                    'button' => 'border-orange-200 text-orange-800 hover:bg-orange-100',
                ],
                'fiabilite' => [
                    'icon' => '◔',
                    'card' => 'border-amber-200 bg-gradient-to-br from-amber-50 via-white to-amber-50/70',
                    'icon_style' => 'bg-amber-100 text-amber-800 ring-amber-200',
                    'footer' => 'border-amber-100 bg-amber-50/80',
                    'button' => 'border-amber-200 text-amber-800 hover:bg-amber-100',
                ],
                default => [
                    'icon' => '⌁',
                    'card' => 'border-teal-200 bg-gradient-to-br from-teal-50 via-white to-teal-50/70',
                    'icon_style' => 'bg-teal-100 text-teal-800 ring-teal-200',
                    'footer' => 'border-teal-100 bg-teal-50/80',
                    'button' => 'border-teal-200 text-teal-800 hover:bg-teal-100',
                ],
            })
            <article class="group flex flex-col overflow-hidden rounded-3xl border {{ $theme['card'] }} shadow-[0_16px_45px_-35px_rgba(15,23,42,0.3)] transition duration-200 hover:-translate-y-0.5 hover:shadow-[0_22px_50px_-32px_rgba(15,23,42,0.28)]">
                <div class="flex flex-1 items-start gap-4 p-5 sm:p-6">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl text-2xl font-bold ring-1 ring-inset {{ $theme['icon_style'] }}" aria-hidden="true">{{ $theme['icon'] }}</span>
                    <div class="min-w-0">
                        <h3 class="text-lg font-semibold tracking-tight text-slate-950">{{ $report['title'] }}</h3>
                        <p class="mt-1 text-sm leading-6 text-slate-600">{{ $report['description'] }}</p>
                    </div>
                </div>
                <div class="flex flex-col justify-between gap-3 border-t {{ $theme['footer'] }} px-5 py-4 sm:flex-row sm:items-center sm:px-6">
                    <span class="text-xs font-medium text-slate-600">{{ count($report['headers']) }} champs exportés</span>
                    <a href="{{ route('reports.show', $type) }}" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border bg-white px-4 py-2 text-sm font-semibold {{ $theme['button'] }} transition focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-blue-600/10">
                        Générer le rapport <span aria-hidden="true">→</span>
                    </a>
                </div>
            </article>
        @endforeach
    </section>

    <aside class="mt-7 flex items-start gap-3 rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-950 sm:p-5">
        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-blue-800 text-sm font-bold text-white" aria-hidden="true">i</span>
        <p class="leading-6"><strong>À savoir.</strong> Les rapports d’affectations et de maintenances peuvent être filtrés par période. « Imprimer / PDF » ouvre la boîte de dialogue du navigateur : choisissez <strong>Enregistrer au format PDF</strong>.</p>
    </aside>
@endsection
