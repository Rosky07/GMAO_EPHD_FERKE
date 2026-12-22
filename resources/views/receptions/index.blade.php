@extends('layouts.app')

@section('title', 'Réceptions')
@section('page-heading', 'Réceptions')

@section('content')
    <div class="mb-7 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-700">Approvisionnement</p>
            <h2 class="mt-2 text-2xl font-semibold tracking-tight text-slate-950">Réceptions de matériel</h2>
            <p class="mt-2 text-sm text-slate-500">Chaque réception ajoute les appareils livrés au stock, avec leur bon de livraison.</p>
        </div>
        <a href="{{ route('receptions.create', $fournisseurId ? ['fournisseur_id' => $fournisseurId] : []) }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-900/20 transition hover:-translate-y-0.5 hover:from-emerald-700 hover:to-teal-700"><span class="text-lg">+</span> Enregistrer une réception</a>
    </div>

    <form method="GET" action="{{ route('receptions.index') }}" class="mb-4 flex items-end gap-2">
        <label class="text-xs font-semibold text-slate-600">Fournisseur
            <select name="fournisseur_id" onchange="this.form.submit()" class="mt-1 block rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm">
                <option value="">Tous</option>
                @foreach ($fournisseurs as $fournisseur)
                    <option value="{{ $fournisseur->id }}" @selected($fournisseurId === $fournisseur->id)>{{ $fournisseur->nom_fournisseur }}</option>
                @endforeach
            </select>
        </label>
    </form>

    <section class="overflow-hidden rounded-3xl border border-slate-200/70 border-t-4 border-t-emerald-500 bg-white shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)]">
        <div class="border-b border-slate-100 bg-gradient-to-r from-white to-emerald-50/60 p-5 sm:px-6"><h3 class="font-semibold text-slate-900">Historique des livraisons</h3><p class="mt-1 text-xs text-slate-500">{{ $receptions->total() }} réception(s)</p></div>
        <div class="table-scroll" role="region" aria-label="Liste des réceptions" tabindex="0"><table class="w-full min-w-[860px] text-left text-sm">
            <thead class="bg-slate-50/80 text-[10px] uppercase tracking-[0.16em] text-slate-500"><tr><th class="px-5 py-3.5 font-semibold">Date</th><th class="px-4 py-3.5 font-semibold">Bon de livraison</th><th class="px-4 py-3.5 font-semibold">Fournisseur</th><th class="px-4 py-3.5 font-semibold">Matériel</th><th class="px-4 py-3.5 font-semibold">Quantité</th><th class="px-4 py-3.5 font-semibold">Reçu par</th><th class="px-5 py-3.5 text-right font-semibold">Actions</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($receptions as $reception)
                    <tr class="transition hover:bg-slate-50/70">
                        <td class="px-5 py-4 text-slate-700">{{ $reception->date_reception->format('d/m/Y') }}</td>
                        <td class="px-4 py-4 font-mono text-xs font-semibold text-slate-800">{{ $reception->numero_bon_livraison }}</td>
                        <td class="px-4 py-4 text-slate-700">{{ $reception->fournisseur?->nom_fournisseur ?? '—' }}<span class="block text-xs text-slate-400">{{ $reception->fournisseur?->typeLabel() }}</span></td>
                        <td class="px-4 py-4 text-slate-700">{{ $reception->designation ?? '—' }}</td>
                        <td class="px-4 py-4 font-semibold tabular-nums text-slate-800">{{ $reception->quantite_recue }}</td>
                        <td class="px-4 py-4 text-slate-500">{{ $reception->user?->full_name ?: '—' }}</td>
                        <td class="px-5 py-4 text-right"><a href="{{ route('receptions.show', $reception) }}" class="rounded-lg border border-blue-200 px-3 py-1.5 text-xs font-semibold text-blue-800 hover:bg-blue-50">Détails</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-14 text-center text-sm text-slate-400">Aucune réception enregistrée.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-slate-100 px-5 py-4">{{ $receptions->links() }}</div>
    </section>
@endsection
