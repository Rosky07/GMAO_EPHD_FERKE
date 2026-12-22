@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination de l’historique" class="flex justify-center">
        <ul class="flex flex-wrap items-center justify-center gap-1.5">
            @if ($paginator->onFirstPage())
                <li><span aria-disabled="true" class="inline-flex min-h-9 items-center rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-500">Précédent</span></li>
            @else
                <li><a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex min-h-9 items-center rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 shadow-sm transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-900">Précédent</a></li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span aria-disabled="true" class="px-2 text-sm text-slate-500">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page === $paginator->currentPage())
                            <li>
                                <span aria-current="page" class="inline-flex size-9 items-center justify-center rounded-xl bg-brand-700 text-sm font-semibold text-white shadow-sm">{{ $page }}</span>
                            </li>
                        @else
                            <li><a href="{{ $url }}" class="inline-flex size-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-sm font-medium text-slate-700 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-900">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li><a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex min-h-9 items-center rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 shadow-sm transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-900">Suivant</a></li>
            @else
                <li><span aria-disabled="true" class="inline-flex min-h-9 items-center rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-500">Suivant</span></li>
            @endif
        </ul>
    </nav>
@endif
