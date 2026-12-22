{{--
    Carte de contenu unique : un rayon, une ombre, une bordure.
    <x-card title="Alertes de stock" description="…">
        <x-slot:actions><x-button variant="ghost" size="sm" href="…">Voir</x-button></x-slot:actions>
        …contenu…
    </x-card>
--}}
@props(['title' => null, 'description' => null, 'padded' => true])

@php($headingId = $title ? 'card-'.\Illuminate\Support\Str::slug($title).'-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(5)) : null)

<section {{ $attributes->class(['overflow-hidden rounded-card border border-line bg-surface shadow-card']) }} @if ($headingId) aria-labelledby="{{ $headingId }}" @endif>
    @if ($title || isset($actions))
        <header class="flex flex-col justify-between gap-3 border-b border-line px-5 py-4 sm:flex-row sm:items-center sm:px-6">
            <div class="min-w-0">
                @if ($title)<h2 id="{{ $headingId }}" class="text-base font-semibold text-slate-900">{{ $title }}</h2>@endif
                @if ($description)<p class="mt-0.5 text-sm text-slate-600">{{ $description }}</p>@endif
            </div>
            @isset($actions)<div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
        </header>
    @endif
    <div @class(['px-5 py-5 sm:px-6' => $padded])>
        {{ $slot }}
    </div>
</section>
