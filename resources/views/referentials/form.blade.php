@extends('layouts.app')

@section('title', ($item->exists ? 'Modifier' : 'Nouveau').' · '.$config['title'])
@section('page-heading', $config['title'])

@section('content')
    <div class="mb-7"><a href="{{ route($config['route'].'.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-teal-700 transition hover:text-blue-800">← Retour : {{ $config['title'] }}</a><h2 class="mt-4 text-2xl font-semibold tracking-tight text-slate-950">{{ $item->exists ? 'Modifier' : 'Ajouter' }} un(e) {{ $config['singular'] }}</h2><p class="mt-2 text-sm text-slate-500">{{ $config['description'] }}</p></div>
    @php($input = 'mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-teal-600 focus:bg-white focus:ring-4 focus:ring-teal-600/10')
    <form method="POST" action="{{ $item->exists ? route($config['route'].'.update', $item) : route($config['route'].'.store') }}" class="max-w-2xl rounded-3xl border border-slate-200/70 bg-white p-5 shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)] sm:p-7">
        @csrf
        @if ($item->exists) @method('PUT') @endif
        <div class="space-y-5">
            <label class="block text-sm font-semibold text-slate-700">Nom <span class="text-rose-500">*</span><input name="{{ $config['field'] }}" required maxlength="100" value="{{ old($config['field'], $item->{$config['field']}) }}" class="{{ $input }}">@error($config['field'])<span class="mt-1 block text-xs font-medium text-rose-600">{{ $message }}</span>@enderror</label>
            <label class="block text-sm font-semibold text-slate-700">Description <span class="font-normal text-slate-400">(facultatif)</span><textarea name="description" rows="4" maxlength="2000" class="{{ $input }}">{{ old('description', $item->description) }}</textarea>@error('description')<span class="mt-1 block text-xs font-medium text-rose-600">{{ $message }}</span>@enderror</label>
        </div>
        <div class="mt-7 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <a href="{{ route($config['route'].'.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">Annuler</a>
            <button class="rounded-xl bg-gradient-to-r from-teal-700 to-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-blue-900/20 transition hover:from-teal-800 hover:to-blue-700">{{ $item->exists ? 'Enregistrer les changements' : 'Créer' }}</button>
        </div>
    </form>
@endsection
