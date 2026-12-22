@extends('layouts.app')

@section('title', 'Équipements')
@section('page-heading', 'Équipements')

@section('content')
    <div class="mb-7 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div><p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">Gestion du parc</p><h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-950">Équipements</h1><p class="mt-2 text-sm text-slate-500">Inventoriez le matériel et suivez son état en temps réel.</p></div>
        <a href="{{ route('equipements.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-700 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-brand-800"><span class="text-lg">+</span> Nouvel équipement</a>
    </div>

    <section class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)]">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div><h3 class="font-semibold text-slate-900">Tous les équipements</h3><p class="mt-1 text-xs text-slate-500">{{ $equipments->total() }} résultat(s)</p></div>
            <form method="GET" action="{{ route('equipements.index') }}" class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row">
                <input name="search" value="{{ request('search') }}" placeholder="Code, désignation, marque…" class="w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-brand-600 focus:bg-white focus:ring-4 focus:ring-brand-600/15 sm:w-56">
                <input type="date" name="date_acquisition" value="{{ request('date_acquisition') }}" class="rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-brand-600 focus:bg-white focus:ring-4 focus:ring-brand-600/15">
                <select name="categorie_id" class="rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-brand-600 focus:bg-white focus:ring-4 focus:ring-brand-600/15">
                    <option value="">Toute catégorie</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) request('categorie_id') === (string) $category->id)>{{ $category->nom_categorie }}</option>
                    @endforeach
                </select>
                <select name="etat" class="rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5 text-sm outline-none transition focus:border-brand-600 focus:bg-white focus:ring-4 focus:ring-brand-600/15">
                    <option value="">Tous les états</option>
                    @foreach (['en stock', 'distribué', 'en maintenance', 'en panne', 'retiré'] as $etat)
                        <option value="{{ $etat }}" @selected(request('etat') === $etat)>{{ ucfirst($etat) }}</option>
                    @endforeach
                </select>
                <button class="rounded-xl border border-blue-200 bg-white px-4 py-2.5 text-sm font-semibold text-blue-800 shadow-sm transition hover:bg-blue-50">Filtrer</button>
            </form>
        </div>
        <div class="table-scroll" role="region" aria-label="Liste des équipements, défilement horizontal possible" tabindex="0">
            <table class="table-sticky-first w-full min-w-[760px] text-left text-sm">
                <thead class="bg-slate-50/80 text-[10px] uppercase tracking-[0.16em] text-slate-500"><tr><th class="px-5 py-3.5 font-semibold">Équipement</th><th class="px-4 py-3.5 font-semibold">Code unique</th><th class="px-4 py-3.5 font-semibold">Catégorie</th><th class="hidden px-4 py-3.5 font-semibold xl:table-cell">Unités identifiées</th><th class="hidden px-4 py-3.5 font-semibold xl:table-cell">Seuil d’alerte</th><th class="px-4 py-3.5 font-semibold">Date d’acquisition</th><th class="hidden px-4 py-3.5 font-semibold xl:table-cell">Source de financement</th><th class="px-4 py-3.5 font-semibold">État</th><th class="px-5 py-3.5 text-right font-semibold">Actions</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($equipments as $equipment)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-5 py-4"><span class="block font-semibold text-slate-800">{{ $equipment->designation }}</span><span class="mt-1 block text-xs text-slate-500">{{ collect([$equipment->marque, $equipment->modele])->filter()->implode(' · ') ?: ($equipment->numero_serie ?: 'N° de série non renseigné') }}</span></td>
                            <td class="px-4 py-4 font-mono text-xs text-slate-600">{{ $equipment->code_unique }}</td>
                            <td class="px-4 py-4 text-slate-600">{{ $equipment->category?->nom_categorie ?: '—' }}</td>
                            <td class="hidden px-4 py-4 text-slate-600 xl:table-cell">{{ $equipment->quantite }}</td>
                            <td class="hidden px-4 py-4 text-slate-600 xl:table-cell">{{ $equipment->seuil_alerte }}</td>
                            <td class="px-4 py-4 text-slate-600">{{ $equipment->date_acquisition?->format('d/m/Y') ?? '—' }}</td>
                            <td class="hidden px-4 py-4 text-slate-600 xl:table-cell">{{ $equipment->source_financement ?: '—' }}</td>
                            <td class="px-4 py-4"><x-badge :status="$equipment->etat" /></td>
                            <td class="px-5 py-4"><div class="flex justify-end gap-2"><a href="{{ route('equipements.show', $equipment) }}" class="rounded-lg border border-blue-200 px-3 py-1.5 text-xs font-semibold text-blue-800 hover:bg-blue-50">Détails</a><a href="{{ route('equipements.edit', $equipment) }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Modifier</a>@can('delete-records')<form method="POST" action="{{ route('equipements.destroy', $equipment) }}" onsubmit="return confirm('Supprimer cet équipement ? Cette action est irréversible.');">@csrf @method('DELETE')<button class="rounded-lg border border-rose-100 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Supprimer</button></form>@endcan</div></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-5 py-14 text-center"><span class="text-sm font-medium text-slate-600">Aucun équipement trouvé</span><p class="mt-1 text-xs text-slate-500">Ajoutez du matériel ou modifiez votre recherche.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4">{{ $equipments->links() }}</div>
    </section>
@endsection
