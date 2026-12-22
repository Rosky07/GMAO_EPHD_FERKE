@extends('layouts.app')

@section('title', 'Détail équipement')
@section('page-heading', 'Détail équipement')

@section('content')
    <header class="mb-7 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <a href="{{ route('equipements.index') }}" class="text-sm font-semibold text-blue-700 transition hover:text-indigo-800">← Retour aux équipements</a>
            <p class="mt-4 text-xs font-bold uppercase tracking-[0.18em] text-blue-700">Fiche matériel</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">{{ $equipment->designation }}</h2>
            <p class="mt-2 font-mono text-sm text-slate-500">{{ $equipment->code_unique }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-700">{{ ucfirst($equipment->etat) }}</span>
            <a href="{{ route('equipements.label', $equipment) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">Étiquette QR</a>
            <a href="{{ route('equipements.edit', $equipment) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-gradient-to-r from-indigo-700 to-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-indigo-800 hover:to-blue-700">Modifier la fiche</a>
        </div>
    </header>

    @php($formatHours = fn (?float $value): string => $value === null ? '—' : number_format($value, 1, ',', ' ').' h')
    <section class="mb-6 rounded-3xl border border-slate-200/70 border-t-4 border-t-amber-500 bg-white p-5 shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)] sm:p-7" aria-labelledby="reliability-title">
        <div class="flex flex-col justify-between gap-1 sm:flex-row sm:items-end">
            <h3 id="reliability-title" class="font-semibold text-slate-950">Fiabilité</h3>
            <p class="text-xs text-slate-500">Calculée sur {{ $reliability['interventions'] }} intervention(s) terminée(s) depuis la mise en service · pannes = correctives et réparations</p>
        </div>
        <dl class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ([
                ['Pannes', (string) $reliability['failures'], 'Interventions correctives terminées'],
                ['Temps d’arrêt', $formatHours($reliability['downtime_hours']), 'Cumul des immobilisations'],
                ['MTTR', $formatHours($reliability['mttr_hours']), 'Temps moyen de réparation'],
                ['MTBF', $formatHours($reliability['mtbf_hours']), 'Temps moyen entre deux pannes'],
                ['Disponibilité', $reliability['availability_percent'] === null ? '—' : number_format($reliability['availability_percent'], 1, ',', ' ').' %', 'Part du temps en état de marche'],
            ] as [$label, $value, $hint])
                <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-[0.14em] text-slate-500">{{ $label }}</dt>
                    <dd class="mt-2 text-2xl font-semibold tabular-nums tracking-tight text-slate-950">{{ $value }}</dd>
                    <dd class="mt-1 text-xs text-slate-500">{{ $hint }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section class="grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
        <article class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)] sm:p-7">
            <h3 class="font-semibold text-slate-950">Identification et stock</h3>
            <dl class="mt-5 grid gap-x-6 gap-y-5 sm:grid-cols-2">
                @foreach ([
                    'Désignation' => $equipment->designation,
                    'Code unique' => $equipment->code_unique,
                    'Numéro de série' => $equipment->numero_serie ?: 'Non renseigné',
                    'Catégorie' => $equipment->category?->nom_categorie ?: 'Non classé',
                    'Marque' => $equipment->marque ?: '—',
                    'Modèle' => $equipment->modele ?: '—',
                    'Quantité identifiée' => $equipment->quantite,
                    'Seuil d’alerte' => $equipment->seuil_alerte,
                    'Date d’acquisition' => $equipment->date_acquisition?->format('d/m/Y') ?: '—',
                    'Financement' => $equipment->source_financement ?: '—',
                    'Réception' => $equipment->reception
                        ? ($equipment->reception->fournisseur?->nom_fournisseur ?? '—').' · BL '.$equipment->reception->numero_bon_livraison.' du '.$equipment->reception->date_reception->format('d/m/Y')
                        : 'Saisie manuelle',
                    'Enregistré par' => $equipment->user?->full_name ?: '—',
                ] as $label => $value)
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                        <dd class="mt-1 text-sm font-medium text-slate-900">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </article>

        <article class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)] sm:p-7">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h3 class="font-semibold text-slate-950">Affectations</h3>
                    <p class="mt-1 text-xs text-slate-500">{{ $equipment->affectations->count() }} mouvement(s) enregistré(s)</p>
                </div>
                <a href="{{ route('affectations.index') }}" class="text-xs font-semibold text-blue-700 hover:text-indigo-800">Historique</a>
            </div>
            <ul class="mt-4 divide-y divide-slate-100">
                @forelse ($equipment->affectations as $affectation)
                    <li class="py-3 first:pt-0 last:pb-0">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-slate-900">{{ $affectation->service?->nom_service ?: 'Service supprimé' }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $affectation->date_affectation?->format('d/m/Y') ?? '—' }} · {{ $affectation->quantite }} unité(s)</p>
                            </div>
                            <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-800">{{ ucfirst($affectation->type_mouvement) }}</span>
                        </div>
                    </li>
                @empty
                    <li class="py-3 text-sm text-slate-500">Aucun mouvement enregistré.</li>
                @endforelse
            </ul>
        </article>
    </section>

    <section class="mt-6 rounded-3xl border border-slate-200/70 bg-white p-5 shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)] sm:p-7">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h3 class="font-semibold text-slate-950">Historique de maintenance</h3>
                <p class="mt-1 text-xs text-slate-500">{{ $equipment->maintenances->count() }} intervention(s) enregistrée(s)</p>
            </div>
            <a href="{{ route('maintenances.index') }}" class="text-xs font-semibold text-violet-700 hover:text-indigo-800">Toutes les maintenances</a>
        </div>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[620px] text-left text-sm">
                <thead class="text-[10px] uppercase tracking-[0.16em] text-slate-500">
                    <tr>
                        <th class="py-3 pr-4 font-semibold">Intervention</th>
                        <th class="px-4 py-3 font-semibold">Date prévue</th>
                        <th class="px-4 py-3 font-semibold">Date réalisée</th>
                        <th class="px-4 py-3 font-semibold">Technicien</th>
                        <th class="py-3 pl-4 font-semibold">Statut</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($equipment->maintenances as $maintenance)
                        <tr>
                            <td class="py-3 pr-4 font-medium text-slate-900">{{ $maintenance->type_maintenance }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $maintenance->date_prevue?->format('d/m/Y') ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $maintenance->date_execution?->format('d/m/Y') ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $maintenance->technicien?->full_name ?: '—' }}</td>
                            <td class="py-3 pl-4 text-slate-600">{{ ucfirst($maintenance->statut) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-sm text-slate-500">Aucune intervention enregistrée pour cet appareil.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
