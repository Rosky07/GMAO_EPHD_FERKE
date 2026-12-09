@extends('layouts.app')

@section('title', 'Utilisateurs')
@section('page-heading', 'Utilisateurs')

@section('content')
    <div class="mb-7 flex flex-col justify-between gap-4 sm:flex-row sm:items-end"><div><p class="text-xs font-bold uppercase tracking-[0.18em] text-fuchsia-700">Accès & rôles</p><h2 class="mt-2 text-2xl font-semibold tracking-tight text-slate-950">Utilisateurs</h2><p class="mt-2 text-sm text-slate-500">Gérez les comptes autorisés à utiliser l’application.</p></div><a href="{{ route('utilisateurs.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-fuchsia-700 to-violet-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-violet-900/20 transition hover:-translate-y-0.5 hover:from-fuchsia-800 hover:to-violet-700"><span class="text-lg">+</span> Ajouter un utilisateur</a></div>
    <section class="overflow-hidden rounded-3xl border border-slate-200/70 border-t-4 border-t-fuchsia-500 bg-white shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)]">
        <div class="border-b border-slate-100 bg-gradient-to-r from-white to-fuchsia-50/60 p-5 sm:px-6"><h3 class="font-semibold text-slate-900">Comptes enregistrés</h3><p class="mt-1 text-xs text-slate-500">{{ $users->total() }} utilisateur(s)</p></div>
        <div class="table-scroll" role="region" aria-label="Liste des utilisateurs" tabindex="0"><table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-slate-50/80 text-[10px] uppercase tracking-[0.16em] text-slate-500"><tr><th class="px-5 py-3.5 font-semibold">Utilisateur</th><th class="px-4 py-3.5 font-semibold">Email</th><th class="px-4 py-3.5 font-semibold">Rôle</th><th class="px-4 py-3.5 font-semibold">Créé le</th><th class="px-5 py-3.5 text-right font-semibold">Actions</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($users as $user)
                    <tr class="transition hover:bg-slate-50/70"><td class="px-5 py-4"><span class="font-semibold text-slate-800">{{ $user->full_name }}</span>@if ($user->is(auth()->user()))<span class="ml-2 rounded-full bg-teal-50 px-2 py-0.5 text-[10px] font-semibold text-teal-800">Vous</span>@endif</td><td class="px-4 py-4 text-slate-600">{{ $user->email }}</td><td class="px-4 py-4"><span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-violet-50 text-violet-700' => $user->role === 'admin', 'bg-slate-100 text-slate-600' => $user->role !== 'admin'])>{{ $user->role === 'admin' ? 'Administrateur' : 'Technicien' }}</span></td><td class="px-4 py-4 text-slate-500">{{ $user->created_at?->format('d/m/Y') ?? '—' }}</td><td class="px-5 py-4"><div class="flex justify-end gap-2"><a href="{{ route('utilisateurs.edit', $user) }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Modifier</a>@unless ($user->is(auth()->user()))<form method="POST" action="{{ route('utilisateurs.destroy', $user) }}" onsubmit="return confirm('Supprimer ce compte utilisateur ?');">@csrf @method('DELETE')<button class="rounded-lg border border-rose-100 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Supprimer</button></form>@endunless</div></td></tr>
                @endforeach
            </tbody>
        </table></div>
        <div class="border-t border-slate-100 px-5 py-4">{{ $users->links() }}</div>
    </section>
@endsection
