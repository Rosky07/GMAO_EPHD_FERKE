@extends('layouts.public')

@section('title', 'Signaler une panne')

@section('content')
    <section class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-[0_28px_80px_-35px_rgba(15,23,42,0.32)] sm:p-7">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-blue-700">Signaler une panne</p>
        <h1 class="mt-2 text-xl font-semibold tracking-tight text-slate-950">{{ $equipment->designation }}</h1>
        <p class="mt-1 font-mono text-sm text-slate-500">{{ $equipment->code_unique }}@if ($equipment->marque || $equipment->modele) · {{ trim($equipment->marque.' '.$equipment->modele) }}@endif</p>

        @if ($equipment->etat === 'retiré')
            <p class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700" role="status">Cet équipement est retiré du service. Contactez directement le service biomédical.</p>
        @else
            @php($input = 'mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-3 text-base text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-blue-600 focus:bg-white focus:ring-4 focus:ring-blue-600/10')
            @if ($errors->any())
                <div class="mt-5 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
                    <p class="font-semibold">Merci de corriger les champs suivants :</p>
                    <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            <form method="POST" action="{{ \Illuminate\Support\Facades\URL::signedRoute('interventions.public.store', $equipment, absolute: false) }}" class="mt-6 space-y-5">
                @csrf
                <label class="block text-sm font-semibold text-slate-700">Que se passe-t-il ? <span class="text-rose-500">*</span>
                    <textarea name="description" rows="4" required maxlength="2000" class="{{ $input }}" placeholder="Ex. : l’appareil ne s’allume plus, alarme permanente…">{{ old('description') }}</textarea>
                </label>
                <fieldset>
                    <legend class="text-sm font-semibold text-slate-700">Urgence <span class="text-rose-500">*</span></legend>
                    <div class="mt-2 grid grid-cols-2 gap-3">
                        @foreach (['normale' => 'Normale', 'urgente' => 'Urgente (patient impacté)'] as $value => $label)
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-3 py-3 text-sm has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50 has-[:checked]:font-semibold">
                                <input type="radio" name="urgence" value="{{ $value }}" @checked(old('urgence', 'normale') === $value) class="accent-blue-700">{{ $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <label class="block text-sm font-semibold text-slate-700">Votre nom <span class="text-rose-500">*</span>
                    <input name="nom_demandeur" required maxlength="100" autocomplete="name" value="{{ old('nom_demandeur') }}" class="{{ $input }}">
                </label>
                <label class="block text-sm font-semibold text-slate-700">Service
                    <select name="service_id" class="{{ $input }}">
                        <option value="">Non précisé</option>
                        @foreach ($services as $service)
                            <option value="{{ $service->id }}" @selected((string) old('service_id', $assignedServiceId) === (string) $service->id)>{{ $service->nom_service }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-semibold text-slate-700">Téléphone <span class="font-normal text-slate-400">(pour vous rappeler)</span>
                    <input type="tel" name="telephone" maxlength="30" autocomplete="tel" value="{{ old('telephone') }}" class="{{ $input }}">
                </label>
                <button class="w-full rounded-xl bg-gradient-to-r from-indigo-700 via-blue-600 to-teal-600 px-5 py-3.5 text-base font-semibold text-white shadow-lg shadow-blue-900/20 transition hover:from-indigo-800 hover:to-teal-700">Envoyer le signalement</button>
            </form>
        @endif
    </section>
@endsection
