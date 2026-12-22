@extends('layouts.app')

@section('title', 'Affectations')
@section('page-heading', 'Affectations')

@section('content')
    <header class="mb-7 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">Suivi des mouvements</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">Affectations</h1>
            <p class="mt-2 text-sm text-slate-600">Gardez une trace des équipements confiés aux services.</p>
        </div>
        <a href="{{ route('affectations.create') }}"
           class="inline-flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-xl bg-brand-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:bg-brand-800">
            <span class="text-lg">+</span> Nouvelle affectation
        </a>
    </header>

    <section class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)]">
        <div class="border-b border-slate-100 bg-white p-5 sm:px-6">
            <h3 class="font-semibold text-slate-950">Historique des mouvements</h3>
            <p class="mt-1 text-xs text-slate-600">{{ $affectations->total() }} résultat(s)</p>
        </div>
        <div class="table-scroll" role="region" aria-label="Historique des affectations" tabindex="0">
            <table class="table-sticky-first w-full min-w-[760px] text-left text-sm">
                <thead class="bg-slate-50/80 text-[10px] uppercase tracking-[0.16em] text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold">Équipement</th>
                        <th class="px-4 py-3 font-semibold">Service</th>
                        <th class="px-4 py-3 font-semibold">Quantité</th>
                        <th class="px-4 py-3 font-semibold">Date</th>
                        <th class="px-4 py-3 font-semibold">Mouvement</th>
                        <th class="px-5 py-3.5 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($affectations as $affectation)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                @if ($affectation->equipment)<a href="{{ route('equipements.show', $affectation->equipment) }}" class="block font-semibold text-slate-900 hover:text-brand-800 hover:underline">{{ $affectation->equipment->designation }}</a>@else<span class="block font-semibold text-slate-700">Équipement supprimé</span>@endif
                                <span class="mt-1 font-mono text-xs text-slate-500">{{ $affectation->equipment?->code_unique ?? '—' }}</span>
                            </td>
                            <td class="px-4 py-4 text-slate-700">{{ $affectation->service?->nom_service ?: '—' }}</td>
                            <td class="px-4 py-4 text-slate-700">{{ $affectation->quantite }}</td>
                            <td class="px-4 py-4 text-slate-700">{{ $affectation->date_affectation?->format('d/m/Y') ?? '—' }}</td>
                            <td class="px-4 py-4">
                                <span @class([
                                    'rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-amber-50 text-amber-800' => $affectation->type_mouvement === 'affectation',
                                    'bg-emerald-50 text-emerald-800' => $affectation->type_mouvement === 'retour',
                                    'bg-blue-50 text-blue-800' => $affectation->type_mouvement === 'transfert',
                                    'bg-rose-50 text-rose-800' => $affectation->type_mouvement === 'perte',
                                ])>{{ ucfirst($affectation->type_mouvement) }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('affectations.edit', $affectation) }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Modifier</a>
                                    @can('delete-records')
                                        <form method="POST" action="{{ route('affectations.destroy', $affectation) }}" onsubmit="return confirm('Supprimer cette affectation ?');">@csrf @method('DELETE')<button class="rounded-lg border border-rose-100 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Supprimer</button></form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-14 text-center text-sm text-slate-500">Aucune affectation enregistrée.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4">{{ $affectations->links() }}</div>
    </section>
@endsection
