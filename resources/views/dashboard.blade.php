@extends('layouts.app')

@section('title', 'Vue d’ensemble')
@section('page-heading', 'Vue d’ensemble')

@use('App\Support\StatusStyle')

@php
    $today = now();

    /** Mini-courbe SVG : 2px, remplissage à 10 %, points survolables. */
    $sparkline = function (array $series, array $weeks, string $label): string {
        $w = 120; $h = 40; $pad = 4;
        $max = max(1, max($series));
        $step = ($w - 2 * $pad) / max(1, count($series) - 1);
        $points = [];
        foreach ($series as $i => $value) {
            $points[] = [round($pad + $i * $step, 1), round($h - $pad - ($value / $max) * ($h - 2 * $pad), 1)];
        }
        $line = implode(' ', array_map(fn ($p) => $p[0].','.$p[1], $points));
        $area = 'M'.$points[0][0].','.($h - $pad).' L'.$line.' L'.end($points)[0].','.($h - $pad).' Z';
        $hits = '';
        foreach ($points as $i => $p) {
            $hits .= '<circle cx="'.$p[0].'" cy="'.$p[1].'" r="8" fill="transparent"><title>Semaine du '.e($weeks[$i]).' : '.$series[$i].'</title></circle>';
        }
        $last = end($points);

        return '<svg viewBox="0 0 '.$w.' '.$h.'" class="h-10 w-28 shrink-0 overflow-visible" role="img" aria-label="'.e($label).' par semaine : '.implode(', ', $series).'">'
            .'<path d="'.$area.'" fill="#1f7674" fill-opacity=".10"/>'
            .'<polyline points="'.$line.'" fill="none" stroke="#1f7674" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>'
            .'<circle cx="'.$last[0].'" cy="'.$last[1].'" r="4" fill="#1f7674" stroke="#fff" stroke-width="2"/>'
            .$hits.'</svg>';
    };

    $actions = array_values(array_filter([
        $urgentRequests > 0 ? ['tone' => 'danger', 'icon' => 'alert', 'href' => route('interventions.index'), 'title' => $urgentRequests.' demande(s) urgente(s) — patient impacté', 'text' => 'À prendre en charge en priorité.', 'attrs' => ''] : null,
        $overdueMaintenances > 0 ? ['tone' => 'danger', 'icon' => 'clock', 'href' => route('maintenances.index', ['retard' => 1]), 'title' => 'En retard : '.$overdueMaintenances.' maintenance(s) planifiée(s) non réalisée(s)', 'text' => 'Leur date prévue est dépassée.', 'attrs' => ''] : null,
        $brokenCount > 0 ? ['tone' => 'danger', 'icon' => 'wrench', 'href' => route('equipements.index', ['etat' => 'en panne']), 'title' => $brokenCount.' appareil(s) en panne', 'text' => 'Hors service, à réparer ou à remplacer.', 'attrs' => ''] : null,
        $newRequests > 0 ? ['tone' => 'warning', 'icon' => 'request', 'href' => route('interventions.index'), 'title' => $newRequests.' nouvelle(s) demande(s) d’intervention', 'text' => 'Pannes signalées par les services, à accepter ou rejeter.', 'attrs' => 'data-new-requests="'.$newRequests.'"'] : null,
        $lowStockCount > 0 ? ['tone' => 'warning', 'icon' => 'equipment', 'href' => '#stock', 'title' => $lowStockCount.' article(s) sous le seuil d’alerte', 'text' => 'Réapprovisionnement à prévoir.', 'attrs' => ''] : null,
    ]));
@endphp

@section('content')
    {{-- ============ En-tête ============ --}}
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-medium text-slate-600">Bonjour {{ auth()->user()->prenom }} · <span class="capitalize">{{ $today->locale('fr')->isoFormat('dddd D MMMM YYYY') }}</span></p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">Voici l’état de votre parc.</h1>
        </div>
        <x-button href="{{ route('equipements.create') }}" icon="plus">Ajouter un équipement</x-button>
    </div>

    {{-- ============ Rangée 1 : disponibilité · interventions · à traiter ============ --}}
    <div class="grid gap-4 lg:grid-cols-2 2xl:grid-cols-3">
        {{-- Disponibilité (anneau) --}}
        <x-card title="Disponibilité du parc" description="Appareils en service, hors pannes et maintenances.">
            @php
                $rate = $availabilityRate ?? 0;
                $belowTarget = $availabilityRate !== null && $availabilityRate < 90;
            @endphp
            <div class="flex flex-col items-center gap-5 sm:flex-row sm:justify-center 2xl:flex-col">
                <div class="relative size-40">
                    <svg viewBox="0 0 36 36" class="size-40 -rotate-90" role="img" aria-label="Disponibilité : {{ $availabilityRate !== null ? number_format($availabilityRate, 1, ',', ' ').' %' : 'aucune donnée' }}">
                        <circle cx="18" cy="18" r="15.915" fill="none" stroke="#e2e8f0" stroke-width="3.2"/>
                        <circle cx="18" cy="18" r="15.915" fill="none" stroke="{{ $belowTarget ? '#dc2626' : '#1f7674' }}" stroke-width="3.2" stroke-linecap="round" stroke-dasharray="{{ $rate }} {{ 100 - $rate }}"/>
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span @class(['text-3xl font-bold tabular-nums tracking-tight', 'text-red-700' => $belowTarget, 'text-slate-950' => ! $belowTarget])>{{ $availabilityRate !== null ? number_format($availabilityRate, 1, ',', ' ').' %' : '—' }}</span>
                        <span class="text-xs text-slate-600">Objectif ≥ 90 %</span>
                    </div>
                </div>
                <dl class="grid w-full grid-cols-3 divide-x divide-line rounded-2xl border border-line text-center">
                    @foreach ([['Opérationnels', $availabilityBreakdown['operational']], ['En maintenance', $availabilityBreakdown['maintenance']], ['En panne', $availabilityBreakdown['broken']]] as [$label, $value])
                        <div class="px-2 py-3">
                            <dd class="text-lg font-semibold tabular-nums text-slate-950">{{ $value }}</dd>
                            <dt class="text-xs text-slate-600">{{ $label }}</dt>
                        </div>
                    @endforeach
                </dl>
            </div>
            @if ($belowTarget)<p class="mt-3 flex items-center justify-center gap-1.5 text-xs font-medium text-red-700"><x-icon name="alert" class="size-3.5" /> Sous l’objectif de 90 %.</p>@endif
        </x-card>

        {{-- Mes interventions --}}
        <x-card :title="$interventionsAreMine ? 'Mes interventions' : 'Prochaines maintenances'" :description="$interventionsAreMine ? 'Assignées à vous, par date prévue.' : 'Interventions planifiées ou en cours.'" :padded="false">
            <x-slot:actions><x-badge tone="neutral" :dot="false">{{ $interventions->count() }}</x-badge></x-slot:actions>
            <ul class="divide-y divide-line">
                @forelse ($interventions as $maintenance)
                    @php($state = $maintenance->statut === 'terminée' ? 'terminée' : ($maintenance->isOverdue() ? 'en retard' : $maintenance->statut))
                    <li class="flex items-center gap-3 px-5 py-3 sm:px-6">
                        @if ($state === 'terminée')
                            <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white"><x-icon name="check" class="size-3.5" label="Terminée" /></span>
                        @elseif ($state === 'en retard')
                            <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-red-600 text-white"><x-icon name="alert" class="size-3.5" label="En retard" /></span>
                        @else
                            <span class="size-6 shrink-0 rounded-full border-2 border-slate-300" role="img" aria-label="{{ ucfirst($state) }}"></span>
                        @endif
                        <div class="min-w-0 flex-1">
                            @if ($maintenance->equipment)
                                <a href="{{ route('equipements.show', $maintenance->equipment) }}" @class(['block truncate text-sm font-medium hover:text-brand-800 hover:underline', 'text-slate-500 line-through' => $state === 'terminée', 'text-slate-900' => $state !== 'terminée'])>{{ $maintenance->equipment->designation }}</a>
                            @else
                                <span class="block truncate text-sm font-medium text-slate-700">Équipement supprimé</span>
                            @endif
                            <span class="block truncate text-xs text-slate-600">{{ $maintenance->type_maintenance }}@if ($maintenance->equipment) · <span class="font-mono">{{ $maintenance->equipment->code_unique }}</span>@endif</span>
                        </div>
                        <span @class(['shrink-0 text-xs tabular-nums', 'font-semibold text-red-700' => $state === 'en retard', 'text-slate-600' => $state !== 'en retard'])>{{ $maintenance->date_prevue?->format('d/m') ?? '—' }}</span>
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-slate-600 sm:px-6">Aucune maintenance à venir.</li>
                @endforelse
            </ul>
        </x-card>

        {{-- À traiter (rappels) --}}
        <x-card title="À traiter" :description="count($actions) ? count($actions).' point(s) demandent votre attention.' : null" :padded="false" class="lg:col-span-2 2xl:col-span-1">
            @if (count($actions))
                <ul class="divide-y divide-line">
                    @foreach ($actions as $action)
                        <li>
                            <a href="{{ $action['href'] }}" {!! $action['attrs'] !!} @class(['flex min-h-16 items-center gap-3 px-5 py-3 transition-colors duration-150 sm:px-6', 'hover:bg-red-50/60' => $action['tone'] === 'danger', 'hover:bg-amber-50/60' => $action['tone'] === 'warning'])>
                                <span @class(['flex size-9 shrink-0 items-center justify-center rounded-full', 'bg-red-50 text-red-700' => $action['tone'] === 'danger', 'bg-amber-50 text-amber-800' => $action['tone'] === 'warning'])><x-icon :name="$action['icon']" class="size-4" /></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-semibold text-slate-900">{{ $action['title'] }}</span>
                                    <span class="block text-xs text-slate-600">{{ $action['text'] }}</span>
                                </span>
                                <x-icon name="arrow-right" class="size-4 text-slate-500" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="flex items-center gap-3 px-5 py-6 text-sm text-emerald-900 sm:px-6"><x-icon name="check" class="text-emerald-700" /> Rien d’urgent : aucune panne, aucun retard, aucune demande en attente.</p>
            @endif
        </x-card>
    </div>

    {{-- ============ Rangée 2 : tendances (mini-courbes) ============ --}}
    <section class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 2xl:grid-cols-4" aria-label="Tendances des 4 dernières semaines">
        @foreach ($weeklyTrends as $trend)
            <a href="{{ $trend['href'] }}" class="group rounded-card border border-line bg-surface p-5 shadow-card transition-colors hover:border-brand-200">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm font-medium text-slate-700">{{ $trend['label'] }}</p>
                    <x-icon :name="$trend['icon']" class="size-4 text-slate-500 group-hover:text-brand-700" />
                </div>
                <div class="mt-2 flex items-end justify-between gap-3">
                    <div>
                        <p class="text-3xl font-semibold tabular-nums tracking-tight text-slate-950">{{ $trend['total'] }}</p>
                        <p class="mt-1 text-xs tabular-nums text-slate-600">
                            @if ($trend['delta'] === null)
                                4 dernières semaines
                            @else
                                <span aria-hidden="true">{{ $trend['delta'] > 0 ? '↑' : ($trend['delta'] < 0 ? '↓' : '→') }}</span>
                                {{ $trend['delta'] > 0 ? '+' : '' }}{{ $trend['delta'] }} % vs 4 sem. préc.
                            @endif
                        </p>
                    </div>
                    {!! $sparkline($trend['series'], $trend['weeks'], $trend['label']) !!}
                </div>
            </a>
        @endforeach
    </section>

    {{-- ============ Rangée 3 : état du parc · planning · répartition ============ --}}
    <div class="mt-4 grid gap-4 lg:grid-cols-2 2xl:grid-cols-3">
        {{-- État du parc (barres) --}}
        <x-card title="État du parc" description="Nombre d’appareils par état.">
            <x-slot:actions><x-button variant="ghost" size="sm" href="{{ route('equipements.index') }}">Voir tout <x-icon name="arrow-right" class="size-4" /></x-button></x-slot:actions>
            @php($fleetTotal = max(1, $equipmentByStatus->sum()))
            <ul class="space-y-4">
                @foreach (['en stock', 'distribué', 'en maintenance', 'en panne', 'retiré'] as $etat)
                    @php($count = (int) $equipmentByStatus->get($etat, 0))
                    <li>
                        <a href="{{ route('equipements.index', ['etat' => $etat]) }}" class="block rounded-control hover:bg-slate-50">
                            <div class="flex items-center justify-between text-sm">
                                <span class="flex items-center gap-2 font-medium text-slate-800"><span class="size-2 rounded-full {{ StatusStyle::dotClasses(StatusStyle::tone($etat)) }}" aria-hidden="true"></span>{{ ucfirst($etat) }}</span>
                                <span class="tabular-nums text-slate-700">{{ $count }} <span class="text-xs text-slate-500">· {{ round($count / $fleetTotal * 100) }} %</span></span>
                            </div>
                            <div class="mt-1.5 h-2 rounded-full bg-slate-100" aria-hidden="true">
                                <div class="h-2 rounded-full {{ StatusStyle::dotClasses(StatusStyle::tone($etat)) }}" style="width: {{ $count > 0 ? max(2, round($count / $fleetTotal * 100)) : 0 }}%"></div>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        </x-card>

        {{-- Planning de la semaine --}}
        <x-card title="Planning de la semaine" :description="'Du '.$weekPlanning[0]['date']->format('d/m').' au '.end($weekPlanning)['date']->format('d/m').'.'" :padded="false">
            <x-slot:actions><x-button variant="ghost" size="sm" href="{{ route('maintenances.create') }}" icon="plus">Planifier</x-button></x-slot:actions>
            <ol class="divide-y divide-line">
                @foreach ($weekPlanning as $day)
                    @php($isToday = $day['date']->isToday())
                    <li @class(['flex gap-4 px-5 py-3 sm:px-6', 'bg-brand-50/60' => $isToday])>
                        <div class="w-10 shrink-0 text-center">
                            <p @class(['text-xs capitalize', 'font-semibold text-brand-800' => $isToday, 'text-slate-600' => ! $isToday])>{{ rtrim($day['date']->locale('fr')->isoFormat('ddd'), '.') }}</p>
                            <p @class(['text-lg font-semibold tabular-nums', 'text-brand-800' => $isToday, 'text-slate-900' => ! $isToday])>{{ $day['date']->format('d') }}</p>
                        </div>
                        <div class="min-w-0 flex-1 space-y-2">
                            @forelse ($day['items'] as $maintenance)
                                @php($state = $maintenance->isOverdue() ? 'en retard' : $maintenance->statut)
                                <a href="{{ route('maintenances.edit', $maintenance) }}" class="block rounded-control px-3 py-2 text-xs ring-1 ring-inset {{ StatusStyle::badgeClasses(StatusStyle::tone($state)) }}">
                                    <span class="block truncate text-sm font-semibold">{{ $maintenance->equipment?->designation ?? 'Équipement supprimé' }}</span>
                                    <span class="block truncate">{{ $maintenance->type_maintenance }} · {{ ucfirst($state) }}</span>
                                </a>
                            @empty
                                <p class="py-2 text-xs text-slate-500">Aucune intervention.</p>
                            @endforelse
                        </div>
                    </li>
                @endforeach
            </ol>
        </x-card>

        {{-- Répartition par catégorie (donut) --}}
        <x-card title="Répartition par catégorie" description="Parc en service (hors retirés)." class="lg:col-span-2 2xl:col-span-1">
            @if (count($categoryBreakdown))
                @php($offset = 0)
                @php($gap = count($categoryBreakdown) > 1 ? 0.8 : 0)
                <div class="flex flex-col items-center gap-6 sm:flex-row 2xl:flex-col">
                    <div class="relative size-44 shrink-0">
                        <svg viewBox="0 0 36 36" class="size-44 -rotate-90" role="img" aria-label="Répartition du parc par catégorie : {{ collect($categoryBreakdown)->map(fn ($s) => $s['label'].' '.$s['percent'].' %')->implode(', ') }}">
                            @foreach ($categoryBreakdown as $segment)
                                @php($length = max(0, $segment['percent'] - $gap))
                                <circle cx="18" cy="18" r="15.915" fill="none" stroke="{{ $segment['color'] }}" stroke-width="5" stroke-dasharray="{{ $length }} {{ 100 - $length }}" stroke-dashoffset="{{ -$offset }}"><title>{{ $segment['label'] }} : {{ $segment['total'] }} ({{ number_format($segment['percent'], 1, ',', ' ') }} %)</title></circle>
                                @php($offset += $segment['percent'])
                            @endforeach
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <span class="text-3xl font-bold tabular-nums text-slate-950">{{ collect($categoryBreakdown)->sum('total') }}</span>
                            <span class="text-xs text-slate-600">appareils</span>
                        </div>
                    </div>
                    <table class="w-full text-sm">
                        <caption class="sr-only">Répartition du parc par catégorie</caption>
                        <tbody>
                            @foreach ($categoryBreakdown as $segment)
                                <tr>
                                    <th scope="row" class="py-1.5 text-left font-medium text-slate-800"><span class="mr-2 inline-block size-2.5 rounded-sm align-middle" style="background-color: {{ $segment['color'] }}" aria-hidden="true"></span>{{ $segment['label'] }}</th>
                                    <td class="py-1.5 text-right tabular-nums text-slate-600">{{ $segment['total'] }}</td>
                                    <td class="w-16 py-1.5 text-right font-semibold tabular-nums text-slate-900">{{ number_format($segment['percent'], 0, ',', ' ') }} %</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="py-8 text-center text-sm text-slate-600">Aucun appareil en service pour le moment.</p>
            @endif
        </x-card>
    </div>

    {{-- ============ Rangée 4 : demandes · stock · équipements récents ============ --}}
    <div class="mt-4 grid gap-4 lg:grid-cols-2 2xl:grid-cols-3">
        <x-card title="Demandes récentes" description="Signalements reçus par QR code." :padded="false">
            <x-slot:actions><x-button variant="ghost" size="sm" href="{{ route('interventions.index') }}">Voir tout <x-icon name="arrow-right" class="size-4" /></x-button></x-slot:actions>
            <ul class="divide-y divide-line">
                @forelse ($recentRequests as $demande)
                    <li class="flex items-start gap-3 px-5 py-3 sm:px-6">
                        <span @class(['flex size-9 shrink-0 items-center justify-center rounded-full', 'bg-red-600 text-white' => $demande->urgence === 'urgente', 'bg-brand-600 text-white' => $demande->urgence !== 'urgente'])><x-icon name="request" class="size-4" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $demande->equipment?->designation ?? 'Équipement supprimé' }}</p>
                            <p class="truncate text-xs text-slate-600">{{ $demande->service?->nom_service ?? 'Service non précisé' }} · {{ $demande->created_at->locale('fr')->diffForHumans() }}</p>
                        </div>
                        <x-badge :status="$demande->statut" />
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-slate-600 sm:px-6">Aucune demande reçue.</li>
                @endforelse
            </ul>
        </x-card>

        <x-card title="Alertes de stock" description="Disponibles au seuil d’alerte ou en dessous." :padded="false" id="stock">
            <div class="divide-y divide-line">
                @forelse ($lowStockItems as $item)
                    <article class="flex items-center justify-between gap-3 px-5 py-3 sm:px-6">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $item->designation }}</p>
                            <p class="truncate text-xs text-slate-600">{{ $item->category_name ?: 'Sans catégorie' }}@if ($item->marque) · {{ $item->marque }}@endif</p>
                        </div>
                        <p class="shrink-0 text-right text-xs tabular-nums text-slate-700"><span class="text-base font-semibold text-red-700">{{ $item->available_units }}</span> / {{ $item->total_units }}<span class="block text-slate-500">seuil {{ $item->seuil_alerte }}</span></p>
                    </article>
                @empty
                    <p class="flex items-center gap-3 px-5 py-6 text-sm text-emerald-900 sm:px-6"><x-icon name="check" class="text-emerald-700" /> Aucun article au seuil d’alerte.</p>
                @endforelse
            </div>
        </x-card>

        <x-card title="Équipements récents" description="Dernières entrées dans le parc." :padded="false" class="lg:col-span-2 2xl:col-span-1">
            <x-slot:actions><x-button variant="ghost" size="sm" href="{{ route('equipements.index') }}">Voir tout <x-icon name="arrow-right" class="size-4" /></x-button></x-slot:actions>
            <ul class="divide-y divide-line">
                @forelse ($recentEquipment as $equipment)
                    <li class="flex items-center gap-3 px-5 py-3 sm:px-6">
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('equipements.show', $equipment) }}" class="block truncate text-sm font-semibold text-slate-900 hover:text-brand-800 hover:underline">{{ $equipment->designation }}</a>
                            <p class="truncate font-mono text-xs text-slate-600">{{ $equipment->code_unique }}</p>
                        </div>
                        <x-badge :status="$equipment->etat" />
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-slate-600 sm:px-6">Aucun équipement pour le moment.</li>
                @endforelse
            </ul>
        </x-card>
    </div>

    {{-- ============ Activité (administrateurs) ============ --}}
    @can('manage-users')
        <x-card title="Activité des 7 derniers jours" description="Nombre d’actions enregistrées par jour." class="mt-4">
            <x-slot:actions><x-button variant="ghost" size="sm" href="{{ route('logs.index') }}">Historique <x-icon name="arrow-right" class="size-4" /></x-button></x-slot:actions>
            <div class="relative h-40 sm:h-48">
                <div class="pointer-events-none absolute inset-x-0 top-6 bottom-7 flex flex-col justify-between" aria-hidden="true">
                    <span class="border-t border-dashed border-slate-200"></span>
                    <span class="border-t border-dashed border-slate-200"></span>
                    <span class="border-t border-slate-300"></span>
                </div>
                <ul class="relative grid h-full grid-cols-7 items-end gap-2 sm:gap-4" aria-label="Nombre d’actions enregistrées chaque jour au cours des sept derniers jours">
                    @foreach ($activityChart as $day)
                        <li class="flex h-full min-w-0 flex-col items-center justify-end gap-2" aria-label="{{ $day['label'] }} : {{ $day['count'] }} action(s)">
                            <span class="text-xs font-semibold tabular-nums text-slate-700">{{ $day['count'] }}</span>
                            <div class="flex h-full w-full items-end">
                                <div class="w-full rounded-t bg-brand-600" style="height: {{ $day['height'] }}%; min-height: 4px" title="{{ $day['count'] }} action(s) le {{ $day['label'] }}"></div>
                            </div>
                            <span class="text-xs text-slate-600">{{ $day['label'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </x-card>
    @endcan
@endsection
