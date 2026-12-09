@extends('layouts.app')

@section('title', 'Vue d’ensemble')
@section('page-heading', 'Vue d’ensemble')

@section('content')
    {{-- ============ En-tête ============ --}}
    <header class="relative mb-8 flex flex-col justify-between gap-5 overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-800 via-blue-700 to-teal-600 p-5 text-white shadow-[0_25px_60px_-28px_rgba(49,46,129,0.55)] sm:flex-row sm:items-end sm:p-8">
        <span class="pointer-events-none absolute -right-12 -top-24 size-72 rounded-full border-[30px] border-white/10" aria-hidden="true"></span>
        <span class="pointer-events-none absolute -bottom-36 right-1/4 size-64 rounded-full bg-cyan-300/15 blur-3xl" aria-hidden="true"></span>
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-cyan-100">Bonjour {{ auth()->user()->prenom }},</p>
            <h2 class="mt-2 text-2xl font-semibold tracking-tight text-white sm:text-3xl">Voici l’état de votre parc.</h2>
            <p class="mt-2 text-sm text-blue-100">Les indicateurs clés de vos équipements et opérations.</p>
        </div>
        <a href="{{ route('equipements.create') }}"
           class="relative inline-flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-indigo-800 shadow-lg shadow-indigo-950/20 transition duration-200 hover:-translate-y-0.5 hover:bg-cyan-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-blue-700 motion-reduce:transition-none">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5v14"/></svg>
            Ajouter un équipement
        </a>
    </header>

    {{-- ============ Nouvelles demandes d'intervention (signalements QR) ============ --}}
    @if ($newRequests > 0)
        <a href="{{ route('interventions.index') }}" role="alert" data-new-requests="{{ $newRequests }}" class="mb-4 flex items-center gap-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-amber-950 transition hover:border-amber-300 hover:bg-amber-100/70 sm:px-5">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-lg text-amber-800" aria-hidden="true">✆</span>
            <span class="min-w-0 flex-1">
                <span class="block text-sm font-semibold">{{ $newRequests }} nouvelle(s) demande(s) d’intervention</span>
                <span class="mt-0.5 block text-xs text-amber-800">Pannes signalées par les services. Cliquez pour les accepter ou les rejeter.</span>
            </span>
            <span class="shrink-0 text-sm font-semibold" aria-hidden="true">→</span>
        </a>
    @endif

    {{-- ============ Alerte maintenances en retard ============ --}}
    @if ($overdueMaintenances > 0)
        <a href="{{ route('maintenances.index', ['retard' => 1]) }}" role="alert" class="mb-6 flex items-center gap-4 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-rose-900 transition hover:border-rose-300 hover:bg-rose-100/70 sm:px-5">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700" aria-hidden="true">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-sm font-semibold">En retard : {{ $overdueMaintenances }} maintenance(s) planifiée(s) non réalisée(s)</span>
                <span class="mt-0.5 block text-xs text-rose-700">Leur date prévue est dépassée. Cliquez pour les traiter.</span>
            </span>
            <span class="shrink-0 text-sm font-semibold" aria-hidden="true">→</span>
        </a>
    @endif

    {{-- ============ Indicateurs clés ============ --}}
    <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5" aria-label="Indicateurs clés">
        @foreach ([
            ['Parc total', $equipmentCount, 'Appareils identifiés individuellement', 'M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7-4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16ZM3.3 7 12 12l8.7-5M12 22V12', 'bg-blue-50 text-blue-800 ring-blue-100', 'bg-blue-600'],
            ['En stock', $availableStockCount, 'Unités réellement disponibles', 'M22 11.08V12a10 10 0 1 1-5.93-9.14M22 4 12 14.01l-3-3', 'bg-emerald-50 text-emerald-700 ring-emerald-100', 'bg-emerald-500'],
            ['En circulation', $activeAffectations, 'Affectations en cours', 'M8 3 4 7l4 4M4 7h16M16 21l4-4-4-4M20 17H4', 'bg-amber-50 text-amber-700 ring-amber-100', 'bg-amber-500'],
            ['À suivre', $plannedMaintenances, 'Maintenances ouvertes', 'M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z', 'bg-violet-50 text-violet-700 ring-violet-100', 'bg-violet-500'],
            ['Stock bas', $lowStockCount, 'Sous le seuil d’alerte', 'm21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3ZM12 9v4M12 17h.01', 'bg-rose-50 text-rose-700 ring-rose-100', 'bg-rose-500'],
        ] as [$label, $value, $description, $iconPath, $color, $accent])
            <article class="group relative overflow-hidden rounded-3xl border border-slate-200/70 bg-white p-5 shadow-[0_14px_40px_-32px_rgba(15,23,42,0.3)] transition duration-200 hover:-translate-y-0.5 hover:shadow-[0_20px_45px_-30px_rgba(15,23,42,0.26)] motion-reduce:transition-none">
                <span class="absolute inset-x-5 top-0 h-1 rounded-b-full {{ $accent }}" aria-hidden="true"></span>
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-600">{{ $label }}</p>
                        <p class="mt-3 text-3xl font-semibold tabular-nums tracking-tight text-slate-950">{{ $value }}</p>
                    </div>
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl ring-1 ring-inset {{ $color }}" aria-hidden="true">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $iconPath }}"/></svg>
                    </span>
                </div>
                <p class="mt-4 text-xs text-slate-500">{{ $description }}</p>
            </article>
        @endforeach
    </section>

    <section class="mt-7 overflow-hidden rounded-3xl border border-rose-200/80 bg-white shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)]" aria-labelledby="stock-alerts-heading">
        <div class="flex flex-col justify-between gap-3 border-b border-rose-100 bg-gradient-to-r from-rose-50/80 to-white p-5 sm:flex-row sm:items-center sm:px-6">
            <div>
                <h3 id="stock-alerts-heading" class="font-semibold text-slate-950">Alertes de stock</h3>
                <p class="mt-1 text-sm text-slate-600">Appareils disponibles au seuil d’alerte ou en dessous.</p>
            </div>
            <a href="{{ route('equipements.index') }}" class="inline-flex min-h-11 items-center gap-1.5 self-start rounded-lg px-2 text-sm font-semibold text-rose-800 transition hover:text-rose-950 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-600 sm:self-auto">
                Voir le parc <span aria-hidden="true">→</span>
            </a>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse ($lowStockItems as $item)
                <article class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-slate-900">{{ $item->designation }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $item->category_name ?: 'Sans catégorie' }}@if ($item->marque) · {{ $item->marque }}@endif @if ($item->modele) · {{ $item->modele }}@endif</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        <p class="text-sm tabular-nums text-slate-700"><span class="font-semibold text-rose-700">{{ $item->available_units }}</span> disponible(s) / {{ $item->total_units }} · seuil {{ $item->seuil_alerte }}</p>
                        <span class="rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-800 ring-1 ring-inset ring-rose-200">À réapprovisionner</span>
                    </div>
                </article>
            @empty
                <p class="px-5 py-5 text-sm text-emerald-800 sm:px-6">Aucun article n’est actuellement au seuil d’alerte.</p>
            @endforelse
        </div>
    </section>

    {{-- ============ Équipements récents + Maintenances ============ --}}
    <section class="mt-7 grid gap-6 xl:grid-cols-[1.15fr_0.85fr]">
        {{-- Équipements récents --}}
        <article class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)] sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="font-semibold tracking-tight text-slate-950">Équipements récents</h3>
                    <p class="mt-1 text-sm text-slate-600">Les dernières entrées dans votre parc.</p>
                </div>
                <a href="{{ route('equipements.index') }}"
                   class="inline-flex min-h-11 shrink-0 cursor-pointer items-center gap-1.5 rounded-lg px-2 text-sm font-semibold text-teal-800 transition-colors duration-200 hover:text-teal-950 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 motion-reduce:transition-none">
                    Tout voir
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-7-7 7 7-7 7"/></svg>
                </a>
            </div>

            <div class="table-scroll mt-4 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600" role="region" aria-label="Équipements récents, défilement horizontal possible" tabindex="0">
                <table class="w-full min-w-[560px] text-left text-sm">
                    <thead class="bg-slate-50/80 text-[10px] uppercase tracking-[0.16em] text-slate-500">
                        <tr>
                            <th scope="col" class="rounded-l-lg px-3 py-3 font-semibold">Équipement</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Code</th>
                            <th scope="col" class="rounded-r-lg px-3 py-3 font-semibold">Statut</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentEquipment as $equipment)
                            <tr class="transition-colors duration-150 hover:bg-slate-50/70 motion-reduce:transition-none">
                                <td class="px-3 py-3.5">
                                    <span class="block font-semibold text-slate-900">{{ $equipment->designation }}</span>
                                    <span class="text-xs text-slate-500">{{ $equipment->category?->nom_categorie ?: 'Sans catégorie' }}</span>
                                </td>
                                <td class="px-3 py-3.5 font-mono text-xs text-slate-600">{{ $equipment->code_unique }}</td>
                                <td class="px-3 py-3.5">
                                    <span @class([
                                        'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-emerald-50 text-emerald-800' => $equipment->etat === 'en stock',
                                        'bg-amber-50 text-amber-800' => $equipment->etat === 'distribué',
                                        'bg-violet-50 text-violet-800' => $equipment->etat === 'en maintenance',
                                        'bg-rose-50 text-rose-800' => $equipment->etat === 'en panne',
                                        'bg-slate-100 text-slate-700' => $equipment->etat === 'retiré',
                                    ])>
                                        <span @class([
                                            'size-1.5 rounded-full',
                                            'bg-emerald-500' => $equipment->etat === 'en stock',
                                            'bg-amber-500' => $equipment->etat === 'distribué',
                                            'bg-violet-500' => $equipment->etat === 'en maintenance',
                                            'bg-rose-500' => $equipment->etat === 'en panne',
                                            'bg-slate-400' => $equipment->etat === 'retiré',
                                        ]) aria-hidden="true"></span>
                                        {{ ucfirst($equipment->etat) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-3 py-12 text-center">
                                    <span class="mx-auto flex size-11 items-center justify-center rounded-xl bg-slate-100 text-slate-400" aria-hidden="true">
                                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16ZM3.3 7 12 12l8.7-5M12 22V12"/></svg>
                                    </span>
                                    <p class="mt-3 text-sm text-slate-500">Aucun équipement pour le moment.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>

        {{-- Prochaines maintenances --}}
        <article class="flex flex-col rounded-3xl border border-slate-200/70 bg-white p-5 shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)] sm:p-6">
            <div>
                <h3 class="font-semibold text-slate-950">Prochaines maintenances</h3>
                <p class="mt-1 text-sm text-slate-600">Interventions planifiées ou en cours.</p>
            </div>

            <ul class="mt-5 flex-1 space-y-3">
                @forelse ($upcomingMaintenances as $maintenance)
                    <li class="flex items-start gap-3 rounded-xl border border-slate-100 bg-slate-50 p-3.5 transition-colors duration-200 hover:border-violet-200 hover:bg-violet-50/40 motion-reduce:transition-none">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-violet-800" aria-hidden="true">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $maintenance->equipment?->designation ?? 'Équipement supprimé' }}</p>
                            @if ($maintenance->equipment)<p class="mt-0.5 font-mono text-[11px] text-slate-500">{{ $maintenance->equipment->code_unique }}</p>@endif
                            <p class="mt-1 flex flex-wrap items-center gap-x-1.5 text-xs text-slate-600">
                                <span>{{ $maintenance->type_maintenance }}</span>
                                <span aria-hidden="true">·</span>
                                <svg class="size-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                                <span>{{ $maintenance->date_prevue?->format('d/m/Y') ?? 'Date à définir' }}</span>
                            </p>
                        </div>
                        @if ($maintenance->isOverdue())
                            <span class="shrink-0 rounded-full border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700">En retard</span>
                        @else
                            <span class="shrink-0 rounded-full border border-violet-200 bg-white px-2.5 py-1 text-xs font-semibold text-violet-800">{{ ucfirst($maintenance->statut) }}</span>
                        @endif
                    </li>
                @empty
                    <li class="flex flex-col items-center rounded-xl bg-slate-50 px-4 py-10 text-center">
                        <span class="flex size-11 items-center justify-center rounded-xl bg-white text-slate-400 ring-1 ring-slate-200" aria-hidden="true">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                        </span>
                        <p class="mt-3 text-sm text-slate-500">Aucune maintenance à venir.</p>
                    </li>
                @endforelse
            </ul>

            <a href="{{ route('maintenances.index') }}"
               class="mt-4 inline-flex min-h-11 cursor-pointer items-center gap-1.5 self-start rounded-lg px-2 text-sm font-semibold text-teal-800 transition-colors duration-200 hover:text-teal-950 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 motion-reduce:transition-none">
                Consulter les maintenances
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-7-7 7 7-7 7"/></svg>
            </a>
        </article>
    </section>

    {{-- ============ Activité (administrateurs) ============ --}}
    @can('manage-users')
        <section class="mt-7 rounded-3xl border border-slate-200/70 bg-white p-5 shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)] sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="font-semibold text-slate-950">Activité des 7 derniers jours</h3>
                    <p class="mt-1 text-sm text-slate-600">Nombre d’actions enregistrées par jour.</p>
                </div>
                <a href="{{ route('logs.index') }}"
                   class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-lg px-2 text-sm font-semibold text-teal-800 transition-colors duration-200 hover:text-teal-950 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 motion-reduce:transition-none">
                    Gérer l’historique
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-7-7 7 7-7 7"/></svg>
                </a>
            </div>

            <div class="relative mt-5 h-40 sm:h-48">
                {{-- Lignes de repère --}}
                <div class="pointer-events-none absolute inset-x-0 top-6 bottom-7 flex flex-col justify-between" aria-hidden="true">
                    <span class="border-t border-dashed border-slate-200"></span>
                    <span class="border-t border-dashed border-slate-200"></span>
                    <span class="border-t border-slate-200"></span>
                </div>

                <ul class="relative grid h-full grid-cols-7 items-end gap-2 sm:gap-4" aria-label="Nombre d’actions enregistrées chaque jour au cours des sept derniers jours">
                    @foreach ($activityChart as $day)
                        <li class="group flex h-full min-w-0 flex-col items-center justify-end gap-2" aria-label="{{ $day['label'] }} : {{ $day['count'] }} action(s)">
                            <span class="text-xs font-semibold tabular-nums text-slate-700">{{ $day['count'] }}</span>
                            <div class="flex h-full w-full items-end">
                                <div class="w-full rounded-t-lg bg-gradient-to-t from-teal-800 to-teal-500 transition-opacity duration-200 group-hover:opacity-80 motion-reduce:transition-none"
                                     style="height: {{ $day['height'] }}%; min-height: 4px"
                                     title="{{ $day['count'] }} action(s) le {{ $day['label'] }}"></div>
                            </div>
                            <span class="text-xs text-slate-600">{{ $day['label'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endcan
@endsection
