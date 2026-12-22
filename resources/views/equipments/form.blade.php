@extends('layouts.app')

@section('title', $equipment->exists ? 'Modifier un équipement' : 'Nouvel équipement')
@section('page-heading', 'Équipements')

@section('content')
    <div class="mb-7"><a href="{{ route('equipements.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-blue-700 transition hover:text-indigo-800">← Retour aux équipements</a><h1 class="mt-4 text-2xl font-semibold tracking-tight text-slate-950">{{ $equipment->exists ? 'Modifier l’équipement' : 'Ajouter un équipement' }}</h1><p class="mt-2 text-sm text-slate-500">Renseignez les informations utiles pour identifier et suivre le matériel.</p></div>
    @php($input = 'form-control')
    <form method="POST" action="{{ $equipment->exists ? route('equipements.update', $equipment) : route('equipements.store') }}" class="max-w-4xl rounded-3xl border border-slate-200/70 bg-white p-5 shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)] sm:p-7">
        @csrf
        @if ($equipment->exists) @method('PUT') @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <label class="text-sm font-semibold text-slate-700">Code unique<input value="{{ $equipment->exists ? $equipment->code_unique : 'Généré automatiquement à la création' }}" class="{{ $input }} bg-slate-50" readonly></label>
            <label class="text-sm font-semibold text-slate-700">Désignation <span class="text-rose-500">*</span><input name="designation" @error('designation') aria-invalid="true" @enderror required maxlength="150" value="{{ old('designation', $equipment->designation) }}" class="{{ $input }}" placeholder="Ex. Moniteur multiparamétrique">@error('designation')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            <label class="text-sm font-semibold text-slate-700">Catégorie
                <select name="categorie_id" @error('categorie_id') aria-invalid="true" @enderror class="{{ $input }}">
                    <option value="">Choisir une catégorie</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('categorie_id', $equipment->categorie_id) === (string) $category->id)>{{ $category->nom_categorie }}</option>
                    @endforeach
                </select>
            @error('categorie_id')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            <label class="text-sm font-semibold text-slate-700">Marque<input name="marque" @error('marque') aria-invalid="true" @enderror maxlength="100" value="{{ old('marque', $equipment->marque) }}" class="{{ $input }}">@error('marque')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            <label class="text-sm font-semibold text-slate-700">Modèle<input name="modele" @error('modele') aria-invalid="true" @enderror maxlength="100" value="{{ old('modele', $equipment->modele) }}" class="{{ $input }}">@error('modele')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            @if ($equipment->exists)
                <label class="text-sm font-semibold text-slate-700">Numéro de série<input name="numero_serie" @error('numero_serie') aria-invalid="true" @enderror maxlength="100" value="{{ old('numero_serie', $equipment->numero_serie) }}" class="{{ $input }}">@error('numero_serie')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
                <div>
                    <p class="text-sm font-semibold text-slate-700">Suivi individuel</p>
                    @if ($equipment->quantite === 1)
                        <p class="{{ $input }} bg-slate-50">1 appareil · code unique {{ $equipment->code_unique }}</p>
                    @else
                        <p class="mt-1.5 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-sm font-normal leading-6 text-amber-900">Ancienne fiche groupée : {{ $equipment->quantite }} appareils partagent cette ligne. Son historique est conservé; les affectations et maintenances individuelles nécessitent une fiche par appareil.</p>
                    @endif
                </div>
            @else
                <label class="text-sm font-semibold text-slate-700">Nombre d’appareils à créer <span class="text-rose-500">*</span><input type="number" min="1" max="1000" name="quantite" @error('quantite') aria-invalid="true" @enderror required value="{{ old('quantite', 1) }}" class="{{ $input }}"><span class="mt-1 block text-xs font-normal text-slate-500">Chaque appareil aura sa propre fiche et son propre code unique.</span>@error('quantite')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
                <label class="text-sm font-semibold text-slate-700">Numéros de série (facultatif)<textarea name="numeros_serie" @error('numeros_serie') aria-invalid="true" @enderror rows="3" maxlength="60000" class="{{ $input }}" placeholder="Un numéro de série par ligne">{{ old('numeros_serie') }}</textarea><span class="mt-1 block text-xs font-normal text-slate-500">Si renseignés, fournissez autant de numéros que d’appareils.</span>@error('numeros_serie')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            @endif
            <label class="text-sm font-semibold text-slate-700">Seuil d’alerte <span class="text-rose-500">*</span><input type="number" min="0" name="seuil_alerte" @error('seuil_alerte') aria-invalid="true" @enderror required value="{{ old('seuil_alerte', $equipment->seuil_alerte ?? 1) }}" class="{{ $input }}">@error('seuil_alerte')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            <label class="text-sm font-semibold text-slate-700">Date d’acquisition<input type="date" name="date_acquisition" @error('date_acquisition') aria-invalid="true" @enderror value="{{ old('date_acquisition', $equipment->date_acquisition?->format('Y-m-d')) }}" class="{{ $input }}">@error('date_acquisition')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            <label class="text-sm font-semibold text-slate-700">Source de financement<input name="source_financement" @error('source_financement') aria-invalid="true" @enderror maxlength="100" value="{{ old('source_financement', $equipment->source_financement) }}" class="{{ $input }}" placeholder="Ex. Don, budget, projet…">@error('source_financement')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            @if ($equipment->exists)
                <label class="text-sm font-semibold text-slate-700 sm:col-span-2">État
                    <select name="etat" @error('etat') aria-invalid="true" @enderror required class="{{ $input }}">
                        @foreach (['en stock', 'distribué', 'en maintenance', 'en panne', 'retiré'] as $status)
                            <option value="{{ $status }}" @selected(old('etat', $equipment->etat) === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                    <span class="mt-1 block text-xs font-normal text-slate-500">Les états liés aux affectations et maintenances sont actualisés par les opérations correspondantes.</span>
                @error('etat')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            @else
                <div class="sm:col-span-2"><p class="text-sm font-semibold text-slate-700">État initial</p><p class="mt-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-600">En stock</p></div>
            @endif
        </div>
        <div class="mt-7 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end"><a href="{{ route('equipements.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Annuler</a><button class="rounded-xl bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-blue-900/20 transition hover:bg-brand-800 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-blue-600/20">{{ $equipment->exists ? 'Enregistrer les changements' : 'Créer l’équipement' }}</button></div>
    </form>
@endsection
