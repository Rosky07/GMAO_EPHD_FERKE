@extends('layouts.app')

@section('title', 'Historique des actions')
@section('page-heading', 'Historique')

@section('content')
    <div class="mb-7"><p class="text-xs font-bold uppercase tracking-[0.18em] text-amber-700">Traçabilité</p><h2 class="mt-2 text-2xl font-semibold tracking-tight text-slate-950">Historique des actions</h2><p class="mt-2 text-sm text-slate-500">Journal des connexions et des actions réalisées par les utilisateurs.</p></div>
    <section class="overflow-hidden rounded-3xl border border-slate-200/70 border-t-4 border-t-amber-400 bg-white shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)]">
        <div class="border-b border-slate-100 bg-gradient-to-r from-white to-amber-50/70 p-5 sm:px-6"><h3 class="font-semibold text-slate-900">Journal d’activité</h3><p class="mt-1 text-xs text-slate-500">{{ $logs->total() }} connexion(s) enregistrée(s)</p></div>
        <div class="table-scroll" role="region" aria-label="Journal d’activité, défilement horizontal possible" tabindex="0">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="bg-slate-50/80 text-[10px] uppercase tracking-[0.16em] text-slate-500"><tr><th class="px-5 py-3.5 font-semibold">Date & heure</th><th class="px-4 py-3.5 font-semibold">Utilisateur connecté</th><th class="px-5 py-3.5 text-right font-semibold">Voir</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-4 text-slate-500">{{ $log->date_action?->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-4 font-medium text-slate-700">{{ $log->user?->full_name ?? 'Utilisateur supprimé' }}</td>
                            <td class="px-5 py-4 text-right">
                                <button type="button" class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-800 transition hover:bg-blue-100" onclick="document.getElementById('details-{{ $log->id }}').classList.toggle('hidden')">Voir</button>
                            </td>
                        </tr>
                        <tr id="details-{{ $log->id }}" class="hidden bg-slate-50/80">
                            <td colspan="3" class="px-5 py-4">
                                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                    <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Actions menées</p>
                                    @forelse ($detailsByLogin[$log->id] as $detail)
                                        <div class="mb-2 rounded-lg border border-slate-100 px-3 py-2 text-sm text-slate-600 last:mb-0">
                                            <div class="flex items-center justify-between gap-3">
                                                <span class="font-medium text-slate-700">{{ $detail->action }}</span>
                                                <span class="text-[11px] uppercase tracking-wide text-slate-400">{{ $detail->type_action ?? 'INFO' }}</span>
                                            </div>
                                            <p class="mt-1 text-xs text-slate-400">{{ $detail->date_action?->format('d/m/Y H:i') }}</p>
                                        </div>
                                    @empty
                                        <p class="text-sm text-slate-400">Aucune action détaillée pour cette connexion.</p>
                                    @endforelse
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-5 py-14 text-center text-sm text-slate-400">Aucune connexion enregistrée.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4">{{ $logs->links('pagination.centered') }}</div>
    </section>
@endsection
