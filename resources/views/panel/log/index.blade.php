@extends('layouts.app')
@section('title', 'Log Aktivitas')
@section('content')
    @include('panel.partials.nav', [
        'title' => 'Log Aktivitas',
    ])

    <form method="GET" action="{{ route('panel.log.index') }}" class="mb-5 flex flex-col gap-3 lg:flex-row lg:flex-wrap lg:items-center">
        <div class="relative flex-1 lg:min-w-[220px]">
            <label for="cari" class="sr-only">Cari log</label>
            <input id="cari" type="search" name="cari" value="{{ request('cari') }}"
                placeholder="Cari nama, email, deskripsi, atau IP..."
                class="w-full rounded-full border border-slate-200 bg-white py-2.5 pl-5 pr-4 text-sm text-[#141816] placeholder:text-slate-400 shadow-xs transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
        </div>
        <input type="text" name="aksi" value="{{ request('aksi') }}" placeholder="Filter aksi (mis. login)"
            aria-label="Filter aksi"
            class="rounded-full border border-slate-200 bg-white px-4 py-2.5 text-sm text-[#141816] shadow-xs focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
        <select name="status" aria-label="Filter status"
            class="rounded-full border border-slate-200 bg-white px-4 py-2.5 text-sm text-[#141816] shadow-xs focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
            <option value="">Semua Status</option>
            @foreach (['berhasil' => 'Berhasil', 'gagal' => 'Gagal', 'ditolak' => 'Ditolak'] as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <input type="date" name="dari" value="{{ request('dari') }}" aria-label="Dari tanggal"
            class="rounded-full border border-slate-200 bg-white px-4 py-2 text-sm text-[#141816] shadow-xs focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
        <input type="date" name="sampai" value="{{ request('sampai') }}" aria-label="Sampai tanggal"
            class="rounded-full border border-slate-200 bg-white px-4 py-2 text-sm text-[#141816] shadow-xs focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
        <div class="flex flex-wrap items-center gap-2">
            <x-button type="submit" variant="primary" size="md">Terapkan</x-button>
            @if (request()->hasAny(['cari', 'aksi', 'status', 'dari', 'sampai']))
                <x-button :href="route('panel.log.index')" variant="outline" size="md">Reset</x-button>
            @endif
        </div>
    </form>

    <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/80 text-left text-sm">
                <thead class="bg-[#F7FAF7] text-xs font-bold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-5 py-3.5">Waktu</th>
                        <th class="px-5 py-3.5">Pelaku</th>
                        <th class="px-5 py-3.5">Aksi</th>
                        <th class="px-5 py-3.5">Deskripsi</th>
                        <th class="px-5 py-3.5">IP / Perangkat</th>
                        <th class="px-5 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        @php
                            $statusBadge = match ($log->status) {
                                'berhasil' => 'bg-[#DDF08A] text-[#141816]',
                                'ditolak' => 'bg-amber-100 text-amber-900',
                                default => 'bg-red-100 text-red-800',
                            };
                        @endphp
                        <tr class="align-top transition hover:bg-[#F7FAF7]/70">
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600">
                                {{ $log->created_at?->format('d M Y H:i:s') ?? '-' }}
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-[#141816]">{{ $log->actor_name ?: 'Tidak dikenal / tamu' }}</p>
                                <p class="text-xs text-slate-500">{{ $log->actor_email ?: '-' }} @if ($log->actor_role) &middot; {{ $log->actor_role }} @endif</p>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <code class="rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-semibold text-[#141816]">{{ $log->aksi }}</code>
                            </td>
                            <td class="max-w-md px-5 py-3.5 text-xs text-slate-600">
                                <p>{{ $log->deskripsi ?: '-' }}</p>
                                @if ($log->old_values || $log->new_values)
                                    <details class="mt-1">
                                        <summary class="cursor-pointer text-[11px] font-semibold text-[#0B5D2E]">Lihat detail perubahan</summary>
                                        <pre class="mt-1 overflow-x-auto rounded-xl bg-slate-50 p-2 text-[10px] text-slate-600">{{ json_encode(['sebelum' => $log->old_values, 'sesudah' => $log->new_values], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                    </details>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">
                                <p class="font-semibold text-[#141816]">{{ $log->ip_address ?: '-' }}</p>
                                <p class="mt-0.5 max-w-[180px] truncate" title="{{ $log->user_agent }}">{{ $log->user_agent ?: '-' }}</p>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusBadge }}">{{ ucfirst($log->status) }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <p class="text-sm font-semibold text-[#141816]">Belum ada aktivitas yang tercatat.</p>
                                <p class="mt-1 text-xs text-slate-500">Aktivitas login, perubahan akun, dan pengelolaan data admin akan muncul di sini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('panel.partials.pagination', ['paginator' => $logs])
@endsection
