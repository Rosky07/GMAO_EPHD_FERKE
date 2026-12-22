@extends('layouts.app')

@section('title', 'Nouvelle réception')
@section('page-heading', 'Réceptions')

@section('content')
    <div class="mb-7"><a href="{{ route('receptions.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 transition hover:text-teal-800">← Retour aux réceptions</a><h2 class="mt-4 text-2xl font-semibold tracking-tight text-slate-950">Enregistrer une réception</h2><p class="mt-2 text-sm text-slate-500">Les appareils livrés sont ajoutés au stock, chacun avec son propre code unique, et restent reliés à ce bon de livraison.</p></div>
    @php($input = 'mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-emerald-600 focus:bg-white focus:ring-4 focus:ring-emerald-600/10')
    @php($error = 'mt-1 block text-xs font-medium text-rose-600')

    @if ($fournisseurs->isEmpty())
        <div class="max-w-3xl rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">Aucun fournisseur n’est enregistré. <a href="{{ route('fournisseurs.create') }}" class="font-semibold underline">Ajoutez d’abord un fournisseur</a>.</div>
    @else
        <form method="POST" action="{{ route('receptions.store') }}" class="max-w-3xl space-y-6 rounded-3xl border border-slate-200/70 bg-white p-5 shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)] sm:p-7">
            @csrf
            <fieldset class="grid gap-5 sm:grid-cols-2">
                <legend class="mb-4 text-xs font-bold uppercase tracking-[0.16em] text-slate-500">Livraison</legend>
                <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">Fournisseur <span class="text-rose-500">*</span>
                    <select name="fournisseur_id" required class="{{ $input }}">
                        <option value="">Sélectionner</option>
                        @foreach ($fournisseurs as $fournisseur)
                            <option value="{{ $fournisseur->id }}" @selected((string) old('fournisseur_id', $selectedFournisseur) === (string) $fournisseur->id)>{{ $fournisseur->nom_fournisseur }} ({{ $fournisseur->typeLabel() }})</option>
                        @endforeach
                    </select>
                    @error('fournisseur_id')<span class="{{ $error }}">{{ $message }}</span>@enderror
                    <a href="{{ route('fournisseurs.create') }}" class="mt-1.5 inline-block text-xs font-semibold text-emerald-700 hover:underline">+ Nouveau fournisseur</a>
                </label>
                <label class="block text-sm font-semibold text-slate-700">N° du bon de livraison <span class="text-rose-500">*</span><input name="numero_bon_livraison" required maxlength="50" value="{{ old('numero_bon_livraison') }}" class="{{ $input }}" placeholder="ex. BL-2026-0042">@error('numero_bon_livraison')<span class="{{ $error }}">{{ $message }}</span>@enderror</label>
                <label class="block text-sm font-semibold text-slate-700">Date de réception <span class="text-rose-500">*</span><input type="date" name="date_reception" required max="{{ now()->toDateString() }}" value="{{ old('date_reception', now()->toDateString()) }}" class="{{ $input }}">@error('date_reception')<span class="{{ $error }}">{{ $message }}</span>@enderror</label>
            </fieldset>

            <fieldset class="grid gap-5 border-t border-slate-100 pt-6 sm:grid-cols-2">
                <legend class="mb-4 text-xs font-bold uppercase tracking-[0.16em] text-slate-500">Matériel reçu</legend>
                <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">Désignation <span class="text-rose-500">*</span><input name="designation" required maxlength="150" value="{{ old('designation') }}" class="{{ $input }}" placeholder="ex. Moniteur multiparamétrique">@error('designation')<span class="{{ $error }}">{{ $message }}</span>@enderror</label>
                <label class="block text-sm font-semibold text-slate-700">Marque<input name="marque" maxlength="100" value="{{ old('marque') }}" class="{{ $input }}">@error('marque')<span class="{{ $error }}">{{ $message }}</span>@enderror</label>
                <label class="block text-sm font-semibold text-slate-700">Modèle<input name="modele" maxlength="100" value="{{ old('modele') }}" class="{{ $input }}">@error('modele')<span class="{{ $error }}">{{ $message }}</span>@enderror</label>
                <label class="block text-sm font-semibold text-slate-700">Catégorie
                    <select name="categorie_id" class="{{ $input }}">
                        <option value="">Non classé</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('categorie_id') === (string) $category->id)>{{ $category->nom_categorie }}</option>
                        @endforeach
                    </select>
                    @error('categorie_id')<span class="{{ $error }}">{{ $message }}</span>@enderror
                </label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="block text-sm font-semibold text-slate-700">Quantité reçue <span class="text-rose-500">*</span><input type="number" name="quantite_recue" required min="1" max="500" value="{{ old('quantite_recue', 1) }}" class="{{ $input }}">@error('quantite_recue')<span class="{{ $error }}">{{ $message }}</span>@enderror</label>
                    <label class="block text-sm font-semibold text-slate-700">Seuil d’alerte <span class="text-rose-500">*</span><input type="number" name="seuil_alerte" required min="0" value="{{ old('seuil_alerte', 1) }}" class="{{ $input }}">@error('seuil_alerte')<span class="{{ $error }}">{{ $message }}</span>@enderror</label>
                </div>
                <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">Numéros de série <span class="font-normal text-slate-400">(un par ligne, autant que la quantité, ou vide)</span><textarea name="numeros_serie" rows="4" class="{{ $input }} font-mono" placeholder="SN-0001&#10;SN-0002">{{ old('numeros_serie') }}</textarea>@error('numeros_serie')<span class="{{ $error }}">{{ $message }}</span>@enderror</label>
            </fieldset>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('receptions.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">Annuler</a>
                <button class="rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-emerald-900/20 transition hover:from-emerald-700 hover:to-teal-700">Enregistrer la réception</button>
            </div>
        </form>
    @endif
@endsection
