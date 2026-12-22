@extends('layouts.app')

@section('title', 'Fournisseurs')
@section('page-heading', 'Fournisseurs')

@section('content')
    <div class="mb-7 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-amber-700">Approvisionnement</p>
            <h2 class="mt-2 text-2xl font-semibold tracking-tight text-slate-950">Fournisseurs, partenaires et donateurs</h2>
            <p class="mt-2 text-sm text-slate-500">Les organismes qui livrent ou donnent du matériel au service.</p>
        </div>
        <a href="{{ route('fournisseurs.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-amber-600 to-orange-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-orange-900/20 transition hover:-translate-y-0.5 hover:from-amber-700 hover:to-orange-700"><span class="text-lg">+</span> Ajouter un fournisseur</a>
    </div>
    @error('fournisseur')<div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800" role="alert">{{ $message }}</div>@enderror

    <nav class="mb-4 flex flex-wrap gap-2" aria-label="Filtrer par type">
        @foreach (['' => 'Tous'] + \App\Models\Fournisseur::TYPES as $value => $label)
            <a href="{{ route('fournisseurs.index', $value === '' ? [] : ['type' => $value]) }}" @class([
                'rounded-full border px-3.5 py-1.5 text-xs font-semibold transition',
                'border-amber-600 bg-amber-600 text-white' => ($type ?? '') === $value,
                'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' => ($type ?? '') !== $value,
            ])>{{ $label }}</a>
        @endforeach
    </nav>

    <section class="overflow-hidden rounded-3xl border border-slate-200/70 border-t-4 border-t-amber-500 bg-white shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)]">
        <div class="border-b border-slate-100 bg-gradient-to-r from-white to-amber-50/60 p-5 sm:px-6"><h3 class="font-semibold text-slate-900">Répertoire</h3><p class="mt-1 text-xs text-slate-500">{{ $fournisseurs->total() }} résultat(s)</p></div>
        <div class="table-scroll" role="region" aria-label="Liste des fournisseurs" tabindex="0"><table class="w-full min-w-[860px] text-left text-sm">
            <thead class="bg-slate-50/80 text-[10px] uppercase tracking-[0.16em] text-slate-500"><tr><th class="px-5 py-3.5 font-semibold">Nom</th><th class="px-4 py-3.5 font-semibold">Type</th><th class="px-4 py-3.5 font-semibold">Contact</th><th class="px-4 py-3.5 font-semibold">Réceptions</th><th class="px-5 py-3.5 text-right font-semibold">Actions</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($fournisseurs as $fournisseur)
                    <tr class="transition hover:bg-slate-50/70">
                        <td class="px-5 py-4"><span class="block font-semibold text-slate-800">{{ $fournisseur->nom_fournisseur }}</span>@if ($fournisseur->adresse)<span class="mt-0.5 block text-xs text-slate-500">{{ $fournisseur->adresse }}</span>@endif</td>
                        <td class="px-4 py-4"><span @class(['rounded-full px-2.5 py-1 text-xs font-semibold',
                            'bg-amber-50 text-amber-800' => $fournisseur->type_fournisseur === 'fournisseur',
                            'bg-blue-50 text-blue-800' => $fournisseur->type_fournisseur === 'partenaire',
                            'bg-emerald-50 text-emerald-800' => $fournisseur->type_fournisseur === 'donateur'])>{{ $fournisseur->typeLabel() }}</span></td>
                        <td class="px-4 py-4 text-slate-600">
                            @if ($fournisseur->telephone)<a href="tel:{{ $fournisseur->telephone }}" class="block hover:text-blue-700">{{ $fournisseur->telephone }}</a>@endif
                            @if ($fournisseur->email)<a href="mailto:{{ $fournisseur->email }}" class="block text-xs hover:text-blue-700">{{ $fournisseur->email }}</a>@endif
                            @if (! $fournisseur->telephone && ! $fournisseur->email)—@endif
                        </td>
                        <td class="px-4 py-4">@if ($fournisseur->receptions_count > 0)<a href="{{ route('receptions.index', ['fournisseur_id' => $fournisseur->id]) }}" class="font-semibold text-blue-700 hover:underline">{{ $fournisseur->receptions_count }}</a>@else<span class="text-slate-400">0</span>@endif</td>
                        <td class="px-5 py-4"><div class="flex justify-end gap-2">
                            <a href="{{ route('receptions.create', ['fournisseur_id' => $fournisseur->id]) }}" class="rounded-lg border border-emerald-200 px-3 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-50">Réceptionner</a>
                            <a href="{{ route('fournisseurs.edit', $fournisseur) }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Modifier</a>
                            @can('delete-records')@if ($fournisseur->receptions_count === 0)<form method="POST" action="{{ route('fournisseurs.destroy', $fournisseur) }}" onsubmit="return confirm('Supprimer ce fournisseur ?');">@csrf @method('DELETE')<button class="rounded-lg border border-rose-100 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Supprimer</button></form>@endif @endcan
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-14 text-center text-sm text-slate-400">Aucun fournisseur enregistré.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-slate-100 px-5 py-4">{{ $fournisseurs->links() }}</div>
    </section>
@endsection
