{{--
    Champ de formulaire : libellé visible, marque « obligatoire », aide persistante,
    erreur affichée SOUS le champ (et pas seulement en haut de page).
    <x-field label="Date prévue" name="date_prevue" required hint="Format jj/mm/aaaa">
        <input type="date" id="date_prevue" name="date_prevue" class="form-control"
               aria-describedby="date_prevue-hint date_prevue-error" @error('date_prevue') aria-invalid="true" @enderror>
    </x-field>
--}}
@props(['label', 'name', 'required' => false, 'hint' => null, 'for' => null])

@php($fieldId = $for ?? str_replace(['[', ']', '.'], ['-', '', '-'], $name))

<div {{ $attributes->class(['min-w-0']) }}>
    <label for="{{ $fieldId }}" class="block text-sm font-semibold text-slate-800">
        {{ $label }}
        @if ($required)<span class="text-red-700" aria-hidden="true">*</span><span class="sr-only"> (obligatoire)</span>@endif
    </label>
    {{ $slot }}
    @if ($hint)<p id="{{ $fieldId }}-hint" class="mt-1 text-xs text-slate-600">{{ $hint }}</p>@endif
    @error($name)
        <p id="{{ $fieldId }}-error" class="mt-1 flex items-start gap-1 text-xs font-medium text-red-700" role="alert">
            <x-icon name="alert" class="mt-px size-3.5" />{{ $message }}
        </p>
    @enderror
</div>
