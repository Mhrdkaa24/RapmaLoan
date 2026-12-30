@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-full font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E] disabled:cursor-not-allowed disabled:opacity-60 cursor-pointer';

    $sizes = match ($size) {
        'sm' => 'px-4 py-1.5 text-xs min-h-[36px]',
        'lg' => 'px-6 py-3.5 text-base min-h-[48px]',
        default => 'px-5 py-2.5 text-sm min-h-[42px]',
    };

    $variants = match ($variant) {
        'brand' => 'bg-[#0B5D2E] text-white hover:bg-[#0E8A45] shadow-sm',
        'accent' => 'bg-[#DDF08A] text-[#141816] hover:bg-[#d2ea6b] shadow-sm',
        'yellow' => 'bg-[#FACC15] text-[#141816] hover:bg-[#eab308] shadow-sm',
        'outline' => 'border border-slate-300 bg-white text-[#141816] hover:border-[#0B5D2E] hover:bg-[#F1F8F2]',
        'ghost' => 'text-[#141816] hover:bg-[#0B5D2E]/10',
        'danger' => 'bg-red-600 text-white hover:bg-red-700 shadow-sm',
        default => 'bg-[#141816] text-white hover:bg-[#272c29] shadow-sm',
    };

    $classes = "$base $sizes $variants";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
