@props([
    'type' => 'availability',
    'value' => null,
    'stok' => null,
])

@php
    if ($stok !== null) {
        $label = $stok > 0 ? "Tersedia ($stok)" : 'Stok Habis';
        $style = $stok > 0
            ? 'bg-[#DDF08A] text-[#141816]'
            : 'bg-red-100 text-red-800';
    } elseif ($type === 'kondisi') {
        [$label, $style] = match ($value) {
            'baik' => ['Baik', 'bg-[#DDF08A] text-[#141816]'],
            'rusak_ringan' => ['Rusak Ringan', 'bg-amber-100 text-amber-900'],
            default => ['Rusak Berat', 'bg-red-100 text-red-800'],
        };
    } elseif ($type === 'loan') {
        [$label, $style] = match ($value) {
            'disetujui' => ['Disetujui', 'bg-[#DDF08A] text-[#141816]'],
            'selesai' => ['Selesai', 'bg-[#0B5D2E]/10 text-[#0B5D2E]'],
            'ditolak' => ['Ditolak', 'bg-red-100 text-red-800'],
            'dibatalkan' => ['Dibatalkan', 'bg-slate-200 text-slate-700'],
            default => ['Menunggu', 'bg-[#FACC15]/30 text-[#141816]'],
        };
    } elseif ($type === 'overdue') {
        $label = 'Terlambat '.((int) $value).' hari';
        $style = 'bg-red-100 text-red-800';
    } else {
        $label = (string) $value;
        $style = 'bg-slate-100 text-slate-800';
    }
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold leading-none $style"]) }}>
    {{ $label }}
</span>
