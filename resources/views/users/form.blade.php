@extends('layouts.app')

@section('title', $user->exists ? 'Modifier un utilisateur' : 'Nouvel utilisateur')
@section('page-heading', 'Utilisateurs')

@section('content')
    <div class="mb-7"><a href="{{ route('utilisateurs.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-fuchsia-700 transition hover:text-violet-800">← Retour aux utilisateurs</a><h2 class="mt-4 text-2xl font-semibold tracking-tight text-slate-950">{{ $user->exists ? 'Modifier le compte' : 'Créer un compte' }}</h2><p class="mt-2 text-sm text-slate-500">Attribuez un email et un rôle adapté aux responsabilités.</p></div>
    @php($input = 'mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-fuchsia-600 focus:bg-white focus:ring-4 focus:ring-fuchsia-600/10')
    <form method="POST" action="{{ $user->exists ? route('utilisateurs.update', $user) : route('utilisateurs.store') }}" class="max-w-2xl rounded-3xl border border-slate-200/70 bg-white p-5 shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)] sm:p-7">
        @csrf
        @if ($user->exists) @method('PUT') @endif
        <div class="space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <label class="block text-sm font-semibold text-slate-700">Nom <span class="text-rose-500">*</span><input name="nom" required maxlength="100" value="{{ old('nom', $user->nom) }}" class="{{ $input }}"></label>
                <label class="block text-sm font-semibold text-slate-700">Prénom <span class="text-rose-500">*</span><input name="prenom" required maxlength="100" value="{{ old('prenom', $user->prenom) }}" class="{{ $input }}"></label>
            </div>
            <label class="block text-sm font-semibold text-slate-700">Email <span class="text-rose-500">*</span><input type="email" name="email" required maxlength="255" value="{{ old('email', $user->email) }}" class="{{ $input }}"></label>
            <label class="block text-sm font-semibold text-slate-700">Rôle <span class="text-rose-500">*</span><select name="role" required class="{{ $input }}"><option value="technicien" @selected(old('role', $user->role ?: 'technicien') === 'technicien')>Technicien</option><option value="admin" @selected(old('role', $user->role) === 'admin')>Administrateur</option></select></label>
            <label class="block text-sm font-semibold text-slate-700">Mot de passe @if (! $user->exists)<span class="text-rose-500">*</span>@else<span class="font-normal text-slate-400">(laisser vide pour ne pas le modifier)</span>@endif<input type="password" name="password" @required(! $user->exists) minlength="6" autocomplete="new-password" class="{{ $input }}"></label>
            <label class="block text-sm font-semibold text-slate-700">Confirmer le mot de passe<input type="password" name="password_confirmation" @required(! $user->exists) minlength="6" autocomplete="new-password" class="{{ $input }}"></label>
        </div>
        <div class="mt-7 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <a href="{{ route('utilisateurs.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">Annuler</a>
            <button class="rounded-xl bg-gradient-to-r from-fuchsia-700 to-violet-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-violet-900/20 transition hover:from-fuchsia-800 hover:to-violet-700">{{ $user->exists ? 'Enregistrer les changements' : 'Créer l’utilisateur' }}</button></div>
    </form>
@endsection
