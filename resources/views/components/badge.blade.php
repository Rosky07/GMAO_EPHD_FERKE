{{--
    Badge d'état : couleur ET texte (jamais la couleur seule).
    <x-badge status="en panne" />            → ton déduit du statut
    <x-badge tone="brand">Préventive</x-badge> → ton imposé
--}}
@props(['status' => null, 'tone' => null, 'dot' => true])

@php
    $tone ??= \App\Support\StatusStyle::tone($status);
    $text = trim((string) $slot) !== '' ? $slot : ucfirst((string) $status);
@endphp

<span {{ $attributes->class(['inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset', \App\Support\StatusStyle::badgeClasses($tone)]) }} data-tone="{{ $tone }}">
    @if ($dot)<span class="size-1.5 rounded-full {{ \App\Support\StatusStyle::dotClasses($tone) }}" aria-hidden="true"></span>@endif
    {{ $text }}
</span>
