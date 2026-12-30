@extends('layouts.app')
@section('title', 'Detail User')
@section('content')
    @include('panel.partials.nav', [
        'title' => 'Detail User',
    ])

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('panel.user.index') }}" class="text-sm font-semibold text-[#0B5D2E] hover:underline">
            &larr; Kembali ke daftar user
        </a>
        <x-button :href="route('panel.user.edit', $user->id)" variant="brand" size="sm">
            Edit User
        </x-button>
    </div>

    <div class="grid gap-6 lg:grid-cols-5">
        <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-7 lg:col-span-2">
            <div class="flex items-center gap-4">
                <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-[#DDF08A] text-xl font-extrabold text-[#141816]">
                    {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">User #{{ $user->id }}</p>
                    <h2 class="mt-0.5 truncate text-xl font-extrabold text-[#141816]">{{ $user->name }}</h2>
                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold leading-none
                            {{ match ($user->role) {
                                'developer' => 'bg-[#141816] text-white',
                                'admin' => 'bg-[#0B5D2E]/10 text-[#0B5D2E]',
                                default => 'bg-slate-100 text-slate-700',
                            } }}">
                            {{ ucfirst($user->role) }}
                        </span>
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold leading-none {{ $user->is_active ? 'bg-[#DDF08A] text-[#141816]' : 'bg-red-100 text-red-800' }}">
                            {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                </div>
            </div>

            <dl class="mt-6 space-y-3 rounded-2xl bg-[#F7FAF7] p-4 text-sm">
                <div>
                    <dt class="text-xs font-medium text-slate-500">Email</dt>
                    <dd class="mt-0.5 break-all font-semibold text-[#141816]">{{ $user->email }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Nomor WhatsApp</dt>
                    <dd class="mt-0.5 font-semibold text-[#141816]">{{ $user->no_hp ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Terdaftar Pada</dt>
                    <dd class="mt-0.5 font-semibold text-[#141816]">{{ $user->created_at?->format('d M Y H:i') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Total Peminjaman</dt>
                    <dd class="mt-0.5 font-semibold text-[#141816]">{{ $user->loans_count }} peminjaman</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Status Keamanan</dt>
                    <dd class="mt-0.5 flex flex-wrap gap-1.5 text-xs font-semibold">
                        <span class="rounded-full px-2.5 py-1 {{ $user->hasVerifiedEmail() ? 'bg-[#DDF08A] text-[#141816]' : 'bg-amber-100 text-amber-900' }}">
                            {{ $user->hasVerifiedEmail() ? 'Email terverifikasi' : 'Email belum terverifikasi' }}
                        </span>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Login Terakhir</dt>
                    <dd class="mt-0.5 font-semibold text-[#141816]">
                        {{ $user->last_login_at?->format('d M Y H:i') ?? '-' }}
                        @if ($user->last_login_ip) <span class="text-xs font-normal text-slate-500">({{ $user->last_login_ip }})</span> @endif
                    </dd>
                </div>
            </dl>
        </section>

        <section class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm lg:col-span-3">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-extrabold text-[#141816]">Riwayat Peminjaman User</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200/80 text-left text-sm">
                    <thead class="bg-[#F7FAF7] text-xs font-bold uppercase tracking-wider text-slate-600">
                        <tr>
                            <th class="px-5 py-3">Peminjaman</th>
                            <th class="px-5 py-3">Barang</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($user->loans as $loan)
                            <tr class="transition hover:bg-[#F7FAF7]/70">
                                <td class="px-5 py-3.5">
                                    <p class="font-bold text-[#141816]">#{{ $loan->id }}</p>
                                    <p class="text-xs text-slate-500">{{ $loan->tanggal_pinjam?->format('d M Y') ?? '-' }} &rarr; {{ $loan->tanggal_kembali_rencana?->format('d M Y') ?? '-' }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <ul class="space-y-0.5 text-xs text-slate-700">
                                        @forelse ($loan->details as $detail)
                                            <li>{{ $detail->item?->nama_barang ?? 'Barang dihapus' }} &times;{{ $detail->jumlah_pinjam }}</li>
                                        @empty
                                            <li class="text-slate-400">-</li>
                                        @endforelse
                                    </ul>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if ($loan->isOverdue())
                                            <x-status-badge type="overdue" :value="$loan->overdueDays()" />
                                        @endif
                                        <x-status-badge type="loan" :value="$loan->status" />
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('panel.peminjaman.show', $loan->id) }}"
                                        class="rounded-full border border-slate-200 px-3 py-1.5 text-xs font-semibold text-[#141816] transition hover:border-[#0B5D2E] hover:bg-[#F1F8F2]">
                                        Lihat
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-sm text-slate-500">User ini belum memiliki riwayat peminjaman.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
