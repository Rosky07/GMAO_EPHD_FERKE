@extends('layouts.app')

@section('title', 'Réception '.$reception->numero_bon_livraison)
@section('page-heading', 'Réceptions')

@section('content')
    <header class="mb-7">
        <a href="{{ route('receptions.index') }}" class="text-sm font-semibold text-emerald-700 hover:text-teal-800">← Retour aux réceptions</a>
        <p class="mt-4 text-xs font-bold uppercase tracking-[0.18em] text-emerald-700">Bon de livraison</p>
        <h2 class="mt-1 font-mono text-2xl font-semibold tracking-tight text-slate-950">{{ $reception->numero_bon_livraison }}</h2>
    </header>

    <section class="mb-6 rounded-3xl border border-slate-200/70 border-t-4 border-t-emerald-500 bg-white p-5 shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)] sm:p-7">
        <dl class="grid gap-x-6 gap-y-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                'Fournisseur' => ($reception->fournisseur?->nom_fournisseur ?? '—').($reception->fournisseur ? ' ('.$reception->fournisseur->typeLabel().')' : ''),
                'Date de réception' => $reception->date_reception->format('d/m/Y'),
                'Quantité reçue' => $reception->quantite_recue,
                'Enregistrée par' => $reception->user?->full_name ?: '—',
            ] as $label => $value)
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-[0.14em] text-slate-500">{{ $label }}</dt>
                    <dd class="mt-1.5 text-sm font-semibold text-slate-900">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
        @if ($reception->fournisseur && ($reception->fournisseur->telephone || $reception->fournisseur->email))
            <p class="mt-5 text-xs text-slate-500">Contact : {{ collect([$reception->fournisseur->telephone, $reception->fournisseur->email])->filter()->implode(' · ') }}</p>
        @endif
    </section>

    <section class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)]">
        <div class="border-b border-slate-100 p-5 sm:px-6"><h3 class="font-semibold text-slate-900">Appareils créés par cette réception</h3><p class="mt-1 text-xs text-slate-500">{{ $reception->equipments->count() }} appareil(s)</p></div>
        <div class="table-scroll" role="region" aria-label="Appareils reçus" tabindex="0"><table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-slate-50/80 text-[10px] uppercase tracking-[0.16em] text-slate-500"><tr><th class="px-5 py-3.5 font-semibold">Code unique</th><th class="px-4 py-3.5 font-semibold">Désignation</th><th class="px-4 py-3.5 font-semibold">N° de série</th><th class="px-4 py-3.5 font-semibold">État actuel</th><th class="px-5 py-3.5 text-right font-semibold">Actions</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($reception->equipments as $equipment)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-5 py-4 font-mono text-xs text-slate-700">{{ $equipment->code_unique }}</td>
                        <td class="px-4 py-4 text-slate-800">{{ $equipment->designation }}<span class="block text-xs text-slate-500">{{ trim($equipment->marque.' '.$equipment->modele) ?: '' }}</span></td>
                        <td class="px-4 py-4 font-mono text-xs text-slate-700">{{ $equipment->numero_serie ?: '—' }}</td>
                        <td class="px-4 py-4"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ ucfirst($equipment->etat) }}</span></td>
                        <td class="px-5 py-4 text-right"><a href="{{ route('equipements.show', $equipment) }}" class="rounded-lg border border-blue-200 px-3 py-1.5 text-xs font-semibold text-blue-800 hover:bg-blue-50">Fiche</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-400">Les appareils de cette réception ont été supprimés.</td></tr>
                @endforelse
            </tbody>
        </table></div>
    </section>
@endsection
