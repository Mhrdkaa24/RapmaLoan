@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'id' => null,
    'hint' => null,
])

@php
    $inputId = $id ?? $name;
    $hasError = $errors->has($name);
    $borderClass = $hasError
        ? 'border-red-500 bg-red-50/40 focus:border-red-600 focus:ring-red-200'
        : 'border-slate-200 bg-white focus:border-[#0B5D2E] focus:ring-[#0B5D2E]/15';
    $fieldClasses = "mt-1.5 w-full rounded-2xl border px-4 py-3 text-sm text-[#141816] placeholder:text-slate-400 transition focus:outline-none focus:ring-4 $borderClass";
@endphp

<div>
    @if ($label)
        <label for="{{ $inputId }}" class="block text-sm font-semibold text-[#141816]">
            {{ $label }}
        </label>
    @endif

    @if ($type === 'textarea')
        <textarea id="{{ $inputId }}" name="{{ $name }}" {{ $attributes->merge(['class' => $fieldClasses]) }}>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $inputId }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}"
            {{ $attributes->merge(['class' => $fieldClasses]) }}>
    @endif

    @if ($hint && ! $hasError)
        <p class="mt-1.5 text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror
</div>
