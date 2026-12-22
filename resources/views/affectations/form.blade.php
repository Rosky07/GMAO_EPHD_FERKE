@extends('layouts.app')

@section('title', $affectation->exists ? 'Modifier une affectation' : 'Nouvelle affectation')
@section('page-heading', 'Affectations')

@section('content')
    <div class="mb-7"><a href="{{ route('affectations.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-blue-700 transition hover:text-indigo-800">← Retour aux affectations</a><h1 class="mt-4 text-2xl font-semibold tracking-tight text-slate-950">{{ $affectation->exists ? 'Mettre à jour l’affectation' : 'Nouvelle affectation' }}</h1><p class="mt-2 text-sm text-slate-500">Enregistrez le mouvement de matériel vers un service.</p></div>
    @php($input = 'form-control')
    <form method="POST" action="{{ $affectation->exists ? route('affectations.update', $affectation) : route('affectations.store') }}" class="max-w-3xl rounded-3xl border border-slate-200/70 bg-white p-5 shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)] sm:p-7">
        @csrf
        @if ($affectation->exists) @method('PUT') @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="text-sm font-semibold text-slate-700 sm:col-span-2">
                <span>Appareil(s) à affecter <span class="text-rose-500">*</span></span>
                @if ($affectation->exists)
                    <div class="{{ $input }} bg-slate-50">{{ $affectation->equipment?->code_unique }} · {{ $affectation->equipment?->designation }}</div>
                    <p class="mt-1 text-xs font-normal text-slate-500">Cette opération concerne exactement cet appareil.</p>
                @else
                    <div class="mt-1.5 max-h-72 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/60 p-2">
                        @forelse ($equipments as $equipment)
                            <div class="flex items-start gap-3 rounded-lg px-3 py-2.5 transition hover:bg-white">
                                <label class="flex min-w-0 flex-1 cursor-pointer items-start gap-3 font-normal">
                                    <input type="checkbox" name="equipement_ids[]" value="{{ $equipment->id }}"
                                    @checked(is_array(old('equipement_ids')) && in_array((string) $equipment->id,
                                    array_map('strval', old('equipement_ids')))) class="mt-1 size-4 rounded border-slate-300 text-blue-700 focus:ring-blue-600">
                                    <span class="min-w-0 flex-1">
                                        <span class="block font-semibold text-slate-800">{{ $equipment->designation }}</span>
                                        <span class="mt-0.5 block font-mono text-xs text-slate-500">{{ $equipment->code_unique }}@if ($equipment->numero_serie) · Série {{ $equipment->numero_serie }}@endif</span>
                                    </span>
                                </label>
                                <a href="{{ route('equipements.show', $equipment) }}" target="_blank" rel="noopener" class="shrink-0 rounded-lg border border-blue-200 px-2.5 py-1.5 text-xs font-semibold text-blue-800 hover:bg-blue-50" aria-label="Voir les détails de {{ $equipment->designation }} {{ $equipment->code_unique }}">Détails</a>
                            </div>
                        @empty
                            <p class="px-3 py-4 text-sm font-normal text-slate-500">Aucun appareil individualisé n’est actuellement disponible en stock.</p>
                        @endforelse
                    </div>
                    <p class="mt-1 text-xs font-normal text-slate-500">Chaque sélection crée une ligne d’affectation avec le code unique de l’appareil.</p>
                @endif
            </div>
            <label class="text-sm font-semibold text-slate-700">Service destinataire <span class="text-rose-500">*</span>
                <select name="service_id" @error('service_id') aria-invalid="true" @enderror required class="{{ $input }}">
                    <option value="">Sélectionner un service</option>
                    @foreach ($services as $service)
                        <option value="{{ $service->id }}" @selected((string) old('service_id', $affectation->service_id) === (string) $service->id)>{{ $service->nom_service }}</option>
                    @endforeach
                </select>
            @error('service_id')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            @if (! $affectation->exists)
                <label class="text-sm font-semibold text-slate-700">Quantité demandée
                    <input id="affectation-quantity" type="number" name="quantite" @error('quantite') aria-invalid="true" @enderror min="0" value="{{ old('quantite', is_array(old('equipement_ids')) ? count(old('equipement_ids')) : 0) }}" readonly class="{{ $input }} bg-slate-100">
                    <span class="mt-1 block text-xs font-normal text-slate-500">Le nombre est calculé d’après les appareils sélectionnés; une quantité supérieure au stock disponible est refusée.</span>
                @error('quantite')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            @else
                <div class="text-sm font-semibold text-slate-700"><span>Quantité</span><p class="{{ $input }} bg-slate-50">{{ $affectation->quantite }} appareil par ligne</p></div>
            @endif
            @if (! $affectation->exists)
                <label class="text-sm font-semibold text-slate-700">Date d’affectation <span class="text-rose-500">*</span><input type="date" name="date_affectation" @error('date_affectation') aria-invalid="true" @enderror required value="{{ old('date_affectation', now()->format('Y-m-d')) }}" class="{{ $input }}">@error('date_affectation')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
                <div><p class="text-sm font-semibold text-slate-700">Type de mouvement</p><p class="{{ $input }} bg-slate-50">Affectation</p></div>
            @else
                <label class="text-sm font-semibold text-slate-700">Date d’affectation<div class="{{ $input }} bg-slate-50">{{ $affectation->date_affectation?->format('d/m/Y') ?? '—' }}</div></label>
                <label class="text-sm font-semibold text-slate-700">Type de mouvement<select name="type_mouvement" @error('type_mouvement') aria-invalid="true" @enderror required class="{{ $input }}">@foreach (['affectation', 'retour', 'transfert', 'perte'] as $type)<option value="{{ $type }}" @selected(old('type_mouvement', $affectation->type_mouvement) === $type)>{{ ucfirst($type) }}</option>@endforeach</select>@error('type_mouvement')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            @endif
        </div>
        <div class="mt-7 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <a href="{{ route('affectations.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-semibold
             text-slate-600 transition hover:bg-slate-50">Annuler</a>
             <button class="rounded-xl bg-brand-700 px-5 py-2.5 text-sm font-semibold
              text-white shadow-md shadow-blue-900/20 transition hover:bg-brand-800
              focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-blue-600/20">Enregistrer l’affectation</button>
        </div>
    </form>
    @if (! $affectation->exists)
        <script>
            const affectationQuantity = document.querySelector('#affectation-quantity');
            const equipmentCheckboxes = document.querySelectorAll('input[name="equipement_ids[]"]');

            function updateAffectationQuantity() {
                affectationQuantity.value = document.querySelectorAll('input[name="equipement_ids[]"]:checked').length;
            }

            equipmentCheckboxes.forEach((checkbox) => {
                checkbox.addEventListener('change', updateAffectationQuantity);
            });

            updateAffectationQuantity();
        </script>
    @endif
@endsection
