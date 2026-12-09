@extends('layouts.app')

@section('title', 'Demandes d’intervention')
@section('page-heading', 'Demandes d’intervention')

@section('content')
    <div class="mb-7 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-rose-700">Signalements des services</p>
            <h2 class="mt-2 text-2xl font-semibold tracking-tight text-slate-950">Demandes d’intervention</h2>
            <p class="mt-2 text-sm text-slate-500">Pannes signalées en scannant l’étiquette QR des équipements. Acceptez une demande pour créer la maintenance corrective.</p>
        </div>
        <a href="{{ route('equipements.labels') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">Imprimer les étiquettes QR</a>
    </div>
    @error('demande')<div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800" role="alert">{{ $message }}</div>@enderror
    @error('motif_rejet')<div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800" role="alert">{{ $message }}</div>@enderror

    <section class="space-y-3" aria-label="Liste des demandes">
        @forelse ($requests as $demande)
            <article @class([
                'rounded-2xl border bg-white p-4 shadow-[0_14px_40px_-32px_rgba(15,23,42,0.3)] sm:p-5',
                'border-rose-200 border-l-4 border-l-rose-500' => $demande->isPending() && $demande->urgence === 'urgente',
                'border-slate-200 border-l-4 border-l-blue-500' => $demande->isPending() && $demande->urgence !== 'urgente',
                'border-slate-200 opacity-80' => ! $demande->isPending(),
            ])>
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($demande->urgence === 'urgente')<span class="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-700">Urgente</span>@else<span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Normale</span>@endif
                            <span @class(['rounded-full px-2.5 py-1 text-xs font-semibold',
                                'bg-blue-50 text-blue-700' => $demande->statut === 'nouvelle',
                                'bg-emerald-50 text-emerald-700' => $demande->statut === 'acceptée',
                                'bg-slate-100 text-slate-600' => $demande->statut === 'rejetée'])>{{ ucfirst($demande->statut) }}</span>
                            <span class="text-xs text-slate-500">{{ $demande->created_at->format('d/m/Y à H:i') }} · {{ $demande->created_at->diffForHumans() }}</span>
                        </div>
                        <h3 class="mt-2 font-semibold text-slate-900">
                            @if ($demande->equipment)<a href="{{ route('equipements.show', $demande->equipment) }}" class="hover:text-blue-700">{{ $demande->equipment->designation }}</a> <span class="font-mono text-xs font-normal text-slate-500">{{ $demande->equipment->code_unique }}</span>@else Équipement supprimé @endif
                        </h3>
                        <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $demande->description }}</p>
                        <p class="mt-2 text-xs text-slate-500">Signalé par <span class="font-semibold text-slate-700">{{ $demande->nom_demandeur }}</span>@if ($demande->service) · {{ $demande->service->nom_service }}@endif @if ($demande->telephone) · <a href="tel:{{ $demande->telephone }}" class="text-blue-700 hover:underline">{{ $demande->telephone }}</a>@endif</p>
                        @if (! $demande->isPending())
                            <p class="mt-2 text-xs text-slate-500">{{ $demande->statut === 'acceptée' ? 'Acceptée' : 'Rejetée' }} par {{ $demande->processor?->full_name ?? '—' }} le {{ $demande->traitee_le?->format('d/m/Y à H:i') }}@if ($demande->motif_rejet) · Motif : {{ $demande->motif_rejet }}@endif @if ($demande->maintenance) · <a href="{{ route('maintenances.edit', $demande->maintenance) }}" class="font-semibold text-blue-700 hover:underline">Voir la maintenance</a>@endif</p>
                        @endif
                    </div>
                    @if ($demande->isPending())
                        <div class="flex shrink-0 flex-col gap-2 sm:flex-row lg:flex-col xl:flex-row">
                            <form method="POST" action="{{ route('interventions.accept', $demande) }}">@csrf<button class="w-full rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-emerald-700 hover:to-teal-700">Accepter et planifier</button></form>
                            <details class="group">
                                <summary class="cursor-pointer list-none rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50">Rejeter</summary>
                                <form method="POST" action="{{ route('interventions.reject', $demande) }}" class="mt-2 space-y-2">
                                    @csrf
                                    <textarea name="motif_rejet" rows="2" required maxlength="1000" placeholder="Motif du rejet" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-rose-500 focus:bg-white"></textarea>
                                    <button class="w-full rounded-xl border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Confirmer le rejet</button>
                                </form>
                            </details>
                        </div>
                    @endif
                </div>
            </article>
        @empty
            <p class="rounded-2xl border border-slate-200 bg-white px-5 py-14 text-center text-sm text-slate-400">Aucune demande d’intervention pour le moment.</p>
        @endforelse
    </section>
    <div class="mt-5">{{ $requests->links() }}</div>
@endsection
