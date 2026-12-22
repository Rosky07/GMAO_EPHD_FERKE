@extends('layouts.public')

@section('title', 'Signaler une panne')

@section('content')
    <section class="rounded-card border border-line bg-surface p-5 shadow-raised sm:p-7">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">Signaler une panne</p>
        <h1 class="mt-2 text-xl font-semibold tracking-tight text-slate-950">{{ $equipment->designation }}</h1>
        <p class="mt-1 font-mono text-sm text-slate-500">{{ $equipment->code_unique }}@if ($equipment->marque || $equipment->modele) · {{ trim($equipment->marque.' '.$equipment->modele) }}@endif</p>

        @if ($equipment->etat === 'retiré')
            <p class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700" role="status">Cet équipement est retiré du service. Contactez directement le service biomédical.</p>
        @else
            @php($input = 'form-control')
            @if ($errors->any())
                <div class="mt-5 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
                    <p class="font-semibold">Merci de corriger les champs suivants :</p>
                    <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            <form method="POST" action="{{ \Illuminate\Support\Facades\URL::signedRoute('interventions.public.store', $equipment, absolute: false) }}" class="mt-6 space-y-5">
                @csrf
                <label class="block text-sm font-semibold text-slate-700">Que se passe-t-il ? <span class="text-red-700">*</span>
                    <textarea name="description" @error('description') aria-invalid="true" @enderror rows="4" required maxlength="2000" class="{{ $input }}" placeholder="Ex. : l’appareil ne s’allume plus, alarme permanente…">{{ old('description') }}</textarea>
                @error('description')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
                <fieldset>
                    <legend class="text-sm font-semibold text-slate-700">Urgence <span class="text-red-700">*</span></legend>
                    <div class="mt-2 grid gap-3 sm:grid-cols-2">
                        @foreach (['normale' => 'Normale', 'urgente' => 'Urgente (patient impacté)'] as $value => $label)
                            <label @class(['flex min-h-12 items-center gap-3 rounded-control border border-slate-300 px-3.5 py-3 text-base has-[:checked]:font-semibold sm:text-sm', 'has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:checked]:text-brand-900' => $value === 'normale', 'has-[:checked]:border-red-600 has-[:checked]:bg-red-50 has-[:checked]:text-red-900' => $value === 'urgente'])>
                                <input type="radio" name="urgence" value="{{ $value }}" @checked(old('urgence', 'normale') === $value) @class(['size-4', 'accent-brand-700' => $value === 'normale', 'accent-red-700' => $value === 'urgente'])>{{ $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <label class="block text-sm font-semibold text-slate-700">Votre nom <span class="text-red-700">*</span>
                    <input name="nom_demandeur" @error('nom_demandeur') aria-invalid="true" @enderror required maxlength="100" autocomplete="name" value="{{ old('nom_demandeur') }}" class="{{ $input }}">
                @error('nom_demandeur')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
                <label class="block text-sm font-semibold text-slate-700">Service
                    <select name="service_id" @error('service_id') aria-invalid="true" @enderror class="{{ $input }}">
                        <option value="">Non précisé</option>
                        @foreach ($services as $service)
                            <option value="{{ $service->id }}" @selected((string) old('service_id', $assignedServiceId) === (string) $service->id)>{{ $service->nom_service }}</option>
                        @endforeach
                    </select>
                @error('service_id')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
                <label class="block text-sm font-semibold text-slate-700">Téléphone <span class="font-normal text-slate-500">(pour vous rappeler)</span>
                    <input type="tel" name="telephone" @error('telephone') aria-invalid="true" @enderror maxlength="30" autocomplete="tel" value="{{ old('telephone') }}" class="{{ $input }}">
                @error('telephone')<span class="mt-1 block text-xs font-medium text-red-700" role="alert">{{ $message }}</span>@enderror</label>
                <button type="submit" data-loading-text="Envoi en cours…" class="flex min-h-12 w-full items-center justify-center rounded-control bg-brand-700 px-5 py-3 text-base font-semibold text-white shadow-sm transition-colors hover:bg-brand-800 disabled:opacity-60">Envoyer le signalement</button>
                <p class="text-center text-xs leading-5 text-slate-600">Votre signalement est transmis immédiatement au service biomédical. Si le patient est en danger, appliquez aussi la procédure d’urgence de votre service.</p>
            </form>
        @endif
    </section>
@endsection
