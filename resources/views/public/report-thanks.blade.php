@extends('layouts.public')

@section('title', 'Signalement envoyé')

@section('content')
    <section class="rounded-3xl border border-slate-200/70 bg-white p-6 text-center shadow-[0_28px_80px_-35px_rgba(15,23,42,0.32)] sm:p-8" role="status">
        <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700" aria-hidden="true">
            <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
        </span>
        <h1 class="mt-4 text-xl font-semibold tracking-tight text-slate-950">Merci, votre signalement est enregistré</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Le service biomédical a été informé de la panne sur <strong>{{ $equipment->designation }}</strong> ({{ $equipment->code_unique }}). Un technicien va la prendre en charge.</p>
        <p class="mt-4 text-xs text-slate-500">Vous pouvez fermer cette page.</p>
    </section>
@endsection
