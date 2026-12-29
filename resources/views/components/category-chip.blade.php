@props([
    'href' => '#',
    'active' => false,
])

<a href="{{ $href }}"
    {{ $attributes->merge([
        'class' => 'inline-flex shrink-0 items-center rounded-full px-4 py-2 text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E] ' .
            ($active
                ? 'bg-[#141816] text-white shadow-sm'
                : 'border border-slate-200 bg-white text-[#141816] hover:border-[#0B5D2E] hover:bg-[#F1F8F2]'),
    ]) }}>
    {{ $slot }}
</a>
