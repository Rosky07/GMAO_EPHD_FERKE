{{--
    Bouton unique du système. Une seule action « primary » par écran.
    <x-button href="{{ route('x') }}" icon="plus">Ajouter</x-button>
    <x-button type="submit" variant="danger" size="sm">Supprimer</x-button>
--}}
@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'button', 'icon' => null])

@php
    $variants = [
        'primary' => 'bg-brand-700 text-white shadow-sm hover:bg-brand-800 active:bg-brand-900',
        'secondary' => 'bg-white text-slate-800 ring-1 ring-inset ring-slate-300 hover:bg-slate-50 active:bg-slate-100',
        'danger' => 'bg-white text-red-700 ring-1 ring-inset ring-red-200 hover:bg-red-50 active:bg-red-100',
        'ghost' => 'text-brand-800 hover:bg-brand-50 active:bg-brand-100',
    ];
    $sizes = [
        'md' => 'min-h-11 gap-2 px-4 text-sm',
        'sm' => 'min-h-9 gap-1.5 px-3 text-xs',
    ];
    $classes = [
        'inline-flex items-center justify-center rounded-control font-semibold transition-colors duration-150 disabled:opacity-50 aria-disabled:pointer-events-none aria-disabled:opacity-50',
        $variants[$variant] ?? $variants['primary'],
        $sizes[$size] ?? $sizes['md'],
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-icon :name="$icon" class="size-4" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-icon :name="$icon" class="size-4" />@endif
        {{ $slot }}
    </button>
@endif
