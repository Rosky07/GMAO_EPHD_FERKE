@extends('layouts.app')

@section('title', $definition['title'])
@section('page-heading', 'Rapports')

@section('content')
    <style>
        @media print {
            @page { size: A4 landscape; margin: 14mm; }
            body { background: #fff !important; color: #0f172a !important; }
            aside, #sidebar-overlay, header.sticky, .no-print { display: none !important; }
            main { margin: 0 !important; overflow: visible !important; }
            main > div { max-width: none !important; padding: 0 !important; }
            .report-sheet { border: 0 !important; border-radius: 0 !important; box-shadow: none !important; }
            .report-table-wrap { overflow: visible !important; }
            .report-table { min-width: 0 !important; width: 100% !important; font-size: 9pt !important; }
            .report-table thead { display: table-header-group; }
            .report-table tr { break-inside: avoid; }
            .report-table th, .report-table td { padding: 6px 7px !important; }
        }
    </style>

    <header class="no-print mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <a href="{{ route('reports.index') }}" class="text-sm font-semibold text-blue-700 transition hover:text-indigo-800">← Tous les rapports</a>
            <p class="mt-4 text-xs font-bold uppercase tracking-[0.18em] text-brand-700">Rapport GMAO</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">{{ $definition['title'] }}</h1>
            <p class="mt-2 text-sm text-slate-600">{{ $definition['description'] }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.csv', array_merge(['report' => $report], $filters)) }}"
            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-white px-4 py-2.5 text-sm font-semibold text-emerald-800 shadow-sm transition hover:bg-emerald-100">
                <span aria-hidden="true">↓</span>
                Exporter CSV
            </a>
            <button type="button"
                    onclick="window.print()"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-white px-4 py-2.5 text-sm font-semibold text-emerald-800 shadow-sm transition hover:bg-emerald-100">
                <span aria-hidden="true">▣</span>
                Imprimer / PDF
            </button>
    </div>
    </header>

    @if (in_array($report, ['affectations', 'maintenances', 'fiabilite', 'receptions'], true))
        <form method="GET" action="{{ route('reports.show', $report) }}" class="no-print mb-5 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-end">
            <label class="flex-1 text-xs font-semibold text-slate-600">Du
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-800 outline-none focus:border-brand-600 focus:bg-white focus:ring-4 focus:ring-brand-600/15">
            </label>
            <label class="flex-1 text-xs font-semibold text-slate-600">Au
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" min="{{ $filters['from'] ?? '' }}" class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-800 outline-none focus:border-brand-600 focus:bg-white focus:ring-4 focus:ring-brand-600/15">
            </label>
            <button class="inline-flex min-h-11 items-center justify-center rounded-xl border border-blue-200 bg-blue-50 px-4 py-2.5 text-sm font-semibold text-blue-800 transition hover:bg-blue-100">Appliquer</button>
            @if ($filters)
                <a href="{{ route('reports.show', $report) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100">Effacer</a>
            @endif
        </form>
    @endif

    <section class="report-sheet overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-[0_18px_55px_-35px_rgba(15,23,42,0.22)]">
        <div class="flex flex-col justify-between gap-2 border-b border-slate-100 bg-slate-50/70 px-5 py-4 sm:flex-row sm:items-center sm:px-6">
            <div>
                <h3 class="font-semibold text-slate-950">{{ $definition['title'] }}</h3>
                @if (($filters['from'] ?? null) || ($filters['to'] ?? null))
                    <p class="mt-1 text-xs text-slate-500">Période : {{ $filters['from'] ?? 'début' }} — {{ $filters['to'] ?? 'aujourd’hui' }}</p>
                @endif
            </div>
            <p class="text-xs font-medium text-slate-500">{{ count($rows) }} ligne(s) · Généré le {{ now()->format('d/m/Y à H:i') }}</p>
        </div>
        <div class="report-table-wrap overflow-x-auto">
            <table class="report-table w-full min-w-[760px] text-left text-sm">
                <thead class="bg-white text-[10px] uppercase tracking-[0.12em] text-slate-500">
                    <tr>
                        @foreach ($definition['headers'] as $header)
                            <th scope="col" class="whitespace-nowrap border-b border-slate-200 px-4 py-3.5 font-semibold">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $row)
                        <tr class="even:bg-slate-50/50">
                            @foreach ($row as $value)
                                <td class="px-4 py-3 text-slate-700">{{ $value !== '' ? $value : '—' }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($definition['headers']) }}" class="px-5 py-14 text-center text-sm text-slate-500">Aucune donnée ne correspond à ce rapport et à cette période.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500 sm:px-6">
            GMAO PRO · Document généré pour le suivi du parc et des interventions.
        </footer>
    </section>
@endsection
