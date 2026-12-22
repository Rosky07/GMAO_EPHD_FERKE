@extends('layouts.app')

@section('title', $maintenance->exists ? 'Modifier une maintenance' : 'Planifier une maintenance')
@section('page-heading', 'Maintenances')

@section('content')
    <div class="mb-7"><a href="{{ route('maintenances.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-violet-700 transition hover:text-indigo-800">← Retour aux maintenances</a><h1 class="mt-4 text-2xl font-semibold tracking-tight text-slate-950">{{ $maintenance->exists ? 'Mettre à jour l’intervention' : 'Planifier une intervention' }}</h1><p class="mt-2 text-sm text-slate-500">Définissez le matériel concerné, le technicien et le calendrier.</p></div>
    @php($input = 'form-control')
    <form method="POST" action="{{ $maintenance->exists ? route('maintenances.update', $maintenance) : route('maintenances.store') }}" class="max-w-3xl rounded-3xl border border-slate-200/70 bg-white p-5 shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)] sm:p-7">
        @csrf
        @if ($maintenance->exists) @method('PUT') @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <label class="text-sm font-semibold text-slate-700 sm:col-span-2">Équipement <span class="text-rose-500">*</span>
                @if ($maintenance->exists)
                    <div class="{{ $input }} bg-slate-50">{{ $maintenance->equipment?->code_unique }} · {{ $maintenance->equipment?->designation }}</div>
                    @if ($maintenance->equipment)
                        <a href="{{ route('equipements.show', $maintenance->equipment) }}" target="_blank" rel="noopener" class="mt-2 inline-flex rounded-lg border border-blue-200 px-3 py-1.5 text-xs font-semibold text-blue-800 hover:bg-blue-50">Voir les détails du matériel</a>
                    @endif
                @else
                    <select id="maintenance-equipment" name="equipement_id" @error('equipement_id') aria-invalid="true" @enderror required class="{{ $input }}"><option value="">Sélectionner un équipement</option>@foreach ($equipments as $equipment)@php($activeAffectation = $equipment->affectations->first())<option value="{{ $equipment->id }}" data-service="{{ $activeAffectation?->service?->nom_service ?? '' }}" data-details-url="{{ route('equipements.show', $equipment) }}" @selected(old('equipement_id') == $equipment->id)>{{ $equipment->code_unique }} · {{ $equipment->designation }}</option>@endforeach</select>
                    <a id="maintenance-equipment-details" href="#" target="_blank" rel="noopener" hidden class="mt-2 inline-flex rounded-lg border border-blue-200 px-3 py-1.5 text-xs font-semibold text-blue-800 hover:bg-blue-50">Voir les détails du matériel sélectionné</a>
                @endif
            @error('equipement_id')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            <label class="text-sm font-semibold text-slate-700">Type d’intervention <span class="text-rose-500">*</span><select name="type_maintenance" @error('type_maintenance') aria-invalid="true" @enderror required class="{{ $input }}">@foreach (['Préventive', 'Corrective', 'Inspection', 'Réparation'] as $type)<option value="{{ $type }}" @selected(old('type_maintenance', $maintenance->type_maintenance) === $type)>{{ $type }}</option>@endforeach</select>@error('type_maintenance')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            <label class="text-sm font-semibold text-slate-700">Technicien
                <select name="technicien_id" @error('technicien_id') aria-invalid="true" @enderror class="{{ $input }}">
                    <option value="">Non assigné</option>
                    @foreach ($techniciens as $technicien)
                        <option value="{{ $technicien->id }}" @selected((string) old('technicien_id', $maintenance->technicien_id) === (string) $technicien->id)>{{ $technicien->full_name }}</option>
                    @endforeach
                </select>
            @error('technicien_id')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            @if (! $maintenance->exists)
                <label class="text-sm font-semibold text-slate-700">Date prévue <span class="text-rose-500">*</span><input type="date" name="date_prevue" @error('date_prevue') aria-invalid="true" @enderror required value="{{ old('date_prevue') }}" class="{{ $input }}">@error('date_prevue')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            @else
                <label class="text-sm font-semibold text-slate-700">Date prévue <div class="{{ $input }} bg-slate-50">{{ $maintenance->date_prevue?->format('d/m/Y') ?? '—' }}</div></label>
            @endif
            @php($serviceAffecte = $maintenance->equipment?->affectations()->whereIn('type_mouvement', ['affectation', 'transfert'])->latest('date_affectation')->latest('id')->first()?->service?->nom_service)
            <label class="text-sm font-semibold text-slate-700">Service lié
                <input id="maintenance-service" value="{{ $serviceAffecte }}" class="{{ $input }} bg-slate-50" readonly placeholder="Service lié à l’équipement affecté">
            </label>
            <label class="text-sm font-semibold text-slate-700">Date d’exécution<input type="date" name="date_execution" @error('date_execution') aria-invalid="true" @enderror value="{{ old('date_execution', $maintenance->date_execution?->format('Y-m-d')) }}" class="{{ $input }}">@error('date_execution')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            <label class="text-sm font-semibold text-slate-700">Statut{{ $maintenance->exists ? '' : ' initial' }}<select name="statut" @error('statut') aria-invalid="true" @enderror required class="{{ $input }}">@foreach (['planifiée', 'en cours', 'terminée', 'annulée'] as $status)<option value="{{ $status }}" @selected(old('statut', $maintenance->statut ?? 'planifiée') === $status)>{{ ucfirst($status) }}</option>@endforeach</select>@error('statut')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            @php($periodicity = (string) old('periodicite_mois', $maintenance->periodicite_mois))
            @php($periodicityOptions = collect([1, 2, 3, 6, 12, 24])->when($periodicity !== '' && ! in_array((int) $periodicity, [1, 2, 3, 6, 12, 24], true), fn ($options) => $options->push((int) $periodicity)->sort()))
            <label class="text-sm font-semibold text-slate-700">Périodicité
                <select name="periodicite_mois" @error('periodicite_mois') aria-invalid="true" @enderror class="{{ $input }}">
                    <option value="">Ponctuelle (pas de répétition)</option>
                    @foreach ($periodicityOptions as $months)
                        <option value="{{ $months }}" @selected($periodicity === (string) $months)>Tous les {{ $months }} mois</option>
                    @endforeach
                </select>
                <span class="mt-1 block text-xs font-normal text-slate-500">À la clôture, la prochaine intervention est planifiée automatiquement.</span>
            @error('periodicite_mois')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            <div class="grid grid-cols-2 gap-3">
                <label class="text-sm font-semibold text-slate-700">Durée d’intervention (h)<input type="number" name="duree_intervention_heures" @error('duree_intervention_heures') aria-invalid="true" @enderror min="0" max="9999.99" step="0.25" value="{{ old('duree_intervention_heures', $maintenance->duree_intervention_heures) }}" class="{{ $input }}" placeholder="ex. 2,5">@error('duree_intervention_heures')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
                <label class="text-sm font-semibold text-slate-700">Temps d’arrêt (h)<input type="number" name="temps_arret_heures" @error('temps_arret_heures') aria-invalid="true" @enderror min="0" max="999999.99" step="0.25" value="{{ old('temps_arret_heures', $maintenance->temps_arret_heures) }}" class="{{ $input }}" placeholder="ex. 36">@error('temps_arret_heures')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
            </div>
            @if ($maintenance->origine)
                <p class="rounded-xl bg-violet-50 px-3.5 py-2.5 text-xs text-violet-800 sm:col-span-2">Intervention planifiée automatiquement après l’intervention du {{ $maintenance->origine->date_execution?->format('d/m/Y') ?? '—' }}.</p>
            @endif
            <label class="text-sm font-semibold text-slate-700 sm:col-span-2">Description<textarea name="description" @error('description') aria-invalid="true" @enderror rows="4" maxlength="5000" class="{{ $input }}">{{ old('description', $maintenance->description) }}</textarea>@error('description')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
        </div>
        <div class="mt-7 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end"><a href="{{ route('maintenances.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Annuler</a><button class="rounded-xl bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-violet-900/20 transition hover:bg-brand-800 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-violet-600/20">Enregistrer l’intervention</button></div>
    </form>
    @if (! $maintenance->exists)
        <script>
            const equipmentSelect = document.querySelector('#maintenance-equipment');
            const serviceInput = document.querySelector('#maintenance-service');
            const detailsLink = document.querySelector('#maintenance-equipment-details');
            const updateMaintenanceService = () => {
                const selectedEquipment = equipmentSelect.selectedOptions[0];
                serviceInput.value = selectedEquipment?.dataset.service ?? '';
                detailsLink.href = selectedEquipment?.dataset.detailsUrl ?? '#';
                detailsLink.hidden = !selectedEquipment?.value;
            };
            equipmentSelect?.addEventListener('change', updateMaintenanceService);
            updateMaintenanceService();
        </script>
    @endif
@endsection
