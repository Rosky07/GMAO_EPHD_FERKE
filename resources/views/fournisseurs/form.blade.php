@extends('layouts.app')

@section('title', $fournisseur->exists ? 'Modifier un fournisseur' : 'Nouveau fournisseur')
@section('page-heading', 'Fournisseurs')

@section('content')
    <div class="mb-7"><a href="{{ route('fournisseurs.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-amber-700 transition hover:text-orange-800">← Retour aux fournisseurs</a><h2 class="mt-4 text-2xl font-semibold tracking-tight text-slate-950">{{ $fournisseur->exists ? 'Modifier le fournisseur' : 'Ajouter un fournisseur' }}</h2><p class="mt-2 text-sm text-slate-500">Fournisseur commercial, partenaire ou donateur de matériel.</p></div>
    @php($input = 'mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-amber-600 focus:bg-white focus:ring-4 focus:ring-amber-600/10')
    @php($error = 'mt-1 block text-xs font-medium text-rose-600')
    <form method="POST" action="{{ $fournisseur->exists ? route('fournisseurs.update', $fournisseur) : route('fournisseurs.store') }}" class="max-w-2xl rounded-3xl border border-slate-200/70 bg-white p-5 shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)] sm:p-7">
        @csrf
        @if ($fournisseur->exists) @method('PUT') @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">Nom <span class="text-rose-500">*</span><input name="nom_fournisseur" required maxlength="150" value="{{ old('nom_fournisseur', $fournisseur->nom_fournisseur) }}" class="{{ $input }}">@error('nom_fournisseur')<span class="{{ $error }}">{{ $message }}</span>@enderror</label>
            <label class="block text-sm font-semibold text-slate-700">Type <span class="text-rose-500">*</span>
                <select name="type_fournisseur" required class="{{ $input }}">
                    @foreach (\App\Models\Fournisseur::TYPES as $value => $label)
                        <option value="{{ $value }}" @selected(old('type_fournisseur', $fournisseur->type_fournisseur ?? 'fournisseur') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('type_fournisseur')<span class="{{ $error }}">{{ $message }}</span>@enderror
            </label>
            <label class="block text-sm font-semibold text-slate-700">Téléphone<input type="tel" name="telephone" maxlength="30" value="{{ old('telephone', $fournisseur->telephone) }}" class="{{ $input }}">@error('telephone')<span class="{{ $error }}">{{ $message }}</span>@enderror</label>
            <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">Email<input type="email" name="email" maxlength="150" value="{{ old('email', $fournisseur->email) }}" class="{{ $input }}">@error('email')<span class="{{ $error }}">{{ $message }}</span>@enderror</label>
            <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">Adresse<input name="adresse" maxlength="255" value="{{ old('adresse', $fournisseur->adresse) }}" class="{{ $input }}">@error('adresse')<span class="{{ $error }}">{{ $message }}</span>@enderror</label>
        </div>
        <div class="mt-7 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <a href="{{ route('fournisseurs.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">Annuler</a>
            <button class="rounded-xl bg-gradient-to-r from-amber-600 to-orange-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-orange-900/20 transition hover:from-amber-700 hover:to-orange-700">{{ $fournisseur->exists ? 'Enregistrer les changements' : 'Créer le fournisseur' }}</button>
        </div>
    </form>
@endsection
