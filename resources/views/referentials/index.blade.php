@extends('layouts.app')

@section('title', $config['title'])
@section('page-heading', $config['title'])

@section('content')
    <div class="mb-7 flex flex-col justify-between gap-4 sm:flex-row sm:items-end"><div><p class="text-xs font-bold uppercase tracking-[0.18em] text-teal-700">Référentiel</p><h2 class="mt-2 text-2xl font-semibold tracking-tight text-slate-950">{{ $config['title'] }}</h2><p class="mt-2 text-sm text-slate-500">{{ $config['description'] }}</p></div><a href="{{ route($config['route'].'.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-teal-700 to-blue-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-900/20 transition hover:-translate-y-0.5 hover:from-teal-800 hover:to-blue-700"><span class="text-lg">+</span> Ajouter un(e) {{ $config['singular'] }}</a></div>
    @error('referential')<div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800" role="alert">{{ $message }}</div>@enderror
    <section class="overflow-hidden rounded-3xl border border-slate-200/70 border-t-4 border-t-teal-500 bg-white shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)]">
        <div class="border-b border-slate-100 bg-gradient-to-r from-white to-teal-50/60 p-5 sm:px-6"><h3 class="font-semibold text-slate-900">Éléments enregistrés</h3><p class="mt-1 text-xs text-slate-500">{{ $items->total() }} résultat(s)</p></div>
        <div class="table-scroll" role="region" aria-label="Liste : {{ $config['title'] }}" tabindex="0"><table class="w-full min-w-[680px] text-left text-sm">
            <thead class="bg-slate-50/80 text-[10px] uppercase tracking-[0.16em] text-slate-500"><tr><th class="px-5 py-3.5 font-semibold">Nom</th><th class="px-4 py-3.5 font-semibold">Description</th><th class="px-4 py-3.5 font-semibold">Utilisation</th><th class="px-5 py-3.5 text-right font-semibold">Actions</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($items as $item)
                    <tr class="transition hover:bg-slate-50/70">
                        <td class="px-5 py-4 font-semibold text-slate-800">{{ $item->{$config['field']} }}</td>
                        <td class="px-4 py-4 text-slate-600">{{ \Illuminate\Support\Str::limit($item->description ?? '', 80) ?: '—' }}</td>
                        <td class="px-4 py-4"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $item->usage_count }} {{ $config['usage'] }}</span></td>
                        <td class="px-5 py-4"><div class="flex justify-end gap-2"><a href="{{ route($config['route'].'.edit', $item) }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Modifier</a>@if ($item->usage_count === 0)<form method="POST" action="{{ route($config['route'].'.destroy', $item) }}" onsubmit="return confirm('Supprimer cet élément ?');">@csrf @method('DELETE')<button class="rounded-lg border border-rose-100 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Supprimer</button></form>@endif</div></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-14 text-center text-sm text-slate-400">Aucun élément enregistré.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-slate-100 px-5 py-4">{{ $items->links() }}</div>
    </section>
@endsection
