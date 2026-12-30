@extends('layouts.app')
@section('title', 'Detail Peminjaman')
@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-500">
            <a href="{{ route('beranda') }}" class="hover:text-[#0B5D2E]">Beranda</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('profil.show') }}" class="hover:text-[#0B5D2E]">Profil</a>
            <span aria-hidden="true">/</span>
            <span class="font-semibold text-[#141816]">Peminjaman #{{ $loan->id }}</span>
        </nav>

        @if (session('status'))
            <div class="rounded-2xl border border-[#0B5D2E]/20 bg-[#DDF08A]/60 px-4 py-3 text-sm font-medium text-[#141816]">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->has('status') || $errors->has('pengembalian') || $errors->has('perpanjangan'))
            <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                {{ $errors->first('status') ?: ($errors->first('pengembalian') ?: $errors->first('perpanjangan')) }}
            </div>
        @endif

        @if ($loan->isOverdue())
            <div role="alert" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <p class="font-semibold">Peminjaman terlambat {{ $loan->overdueDays() }} hari</p>
                <p class="mt-1">Tanggal kembali rencana sudah terlewati. Segera kembalikan alat dan hubungi admin Rapma FM.</p>
            </div>
        @endif

        <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Pengajuan Peminjaman</p>
                    <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[#141816]">#{{ $loan->id }}</h1>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($loan->isOverdue())
                        <x-status-badge type="overdue" :value="$loan->overdueDays()" />
                    @endif
                    <x-status-badge type="loan" :value="$loan->status" />
                </div>
            </div>

            <dl class="mt-5 grid gap-3 rounded-2xl bg-[#F7FAF7] p-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium text-slate-500">Tanggal Pinjam</dt>
                    <dd class="mt-0.5 font-semibold text-[#141816]">{{ $loan->tanggal_pinjam?->format('d M Y H:i') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-400">Tanggal Kembali Rencana</dt>
                    <dd class="mt-0.5 font-semibold text-[#141816]">{{ $loan->tanggal_kembali_rencana?->format('d M Y H:i') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Tanggal Kembali Aktual</dt>
                    <dd class="mt-0.5 font-semibold text-[#141816]">{{ $loan->tanggal_kembali_aktual?->format('d M Y H:i') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Diajukan Pada</dt>
                    <dd class="mt-0.5 font-semibold text-[#141816]">{{ $loan->created_at?->format('d M Y H:i') ?? '-' }}</dd>
                </div>
                @if ($loan->dibatalkan_pada)
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Dibatalkan Pada</dt>
                        <dd class="mt-0.5 font-semibold text-[#141816]">{{ $loan->dibatalkan_pada->format('d M Y H:i') }}</dd>
                    </div>
                @endif
                @if ($loan->denda > 0)
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Denda Keterlambatan</dt>
                        <dd class="mt-0.5 font-extrabold text-red-700">Rp {{ number_format($loan->denda, 0, ',', '.') }}</dd>
                    </div>
                @endif
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-slate-500">Keperluan</dt>
                    <dd class="mt-0.5 whitespace-pre-line font-medium text-[#141816]">{{ $loan->keperluan ?: '-' }}</dd>
                </div>
                @if ($loan->catatan_admin)
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium text-slate-500">Catatan Admin</dt>
                        <dd class="mt-0.5 whitespace-pre-line font-medium text-[#141816]">{{ $loan->catatan_admin }}</dd>
                    </div>
                @endif
            </dl>
        </section>

        <section class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-extrabold text-[#141816]">Barang yang Dipinjam</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200/80 text-left text-sm">
                    <thead class="bg-[#F7FAF7] text-xs font-bold uppercase tracking-wider text-slate-600">
                        <tr>
                            <th class="px-5 py-3">Barang</th>
                            <th class="px-5 py-3">Jumlah</th>
                            <th class="px-5 py-3">Kondisi Awal</th>
                            <th class="px-5 py-3">Kondisi Kembali</th>
                            <th class="px-5 py-3">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($loan->details as $detail)
                            <tr>
                                <td class="px-5 py-3.5">
                                    <p class="font-bold text-[#141816]">{{ $detail->item?->nama_barang ?? 'Barang dihapus' }}</p>
                                    <p class="text-xs text-slate-500">{{ $detail->item?->kode_barang ?? '-' }}</p>
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-[#141816]">{{ $detail->jumlah_pinjam }}</td>
                                <td class="px-5 py-3.5">
                                    <x-status-badge type="kondisi" :value="$detail->kondisi_awal" />
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($detail->kondisi_kembali)
                                        <x-status-badge type="kondisi" :value="$detail->kondisi_kembali" />
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $detail->catatan ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada detail barang.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if ($loan->status === 'disetujui')
            <section class="grid gap-4 md:grid-cols-2">
                <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="text-base font-extrabold text-[#141816]">Pengembalian Barang</h2>
                    @if ($loan->pengembalian_diajukan_pada)
                        <div class="mt-3 rounded-2xl border border-[#0B5D2E]/20 bg-[#F1F8F2] px-4 py-3 text-sm text-[#141816]">
                            <p class="font-semibold">Pengajuan pengembalian sudah dikirim.</p>
                            <p class="mt-1 text-xs text-slate-600">Dikirim {{ $loan->pengembalian_diajukan_pada->format('d M Y H:i') }}. Menunggu konfirmasi admin.</p>
                            @if ($loan->catatan_pengembalian)
                                <p class="mt-2 text-xs text-slate-600"><span class="font-semibold">Catatan:</span> {{ $loan->catatan_pengembalian }}</p>
                            @endif
                        </div>
                    @else
                        <p class="mt-1 text-xs text-slate-500">Sudah mengembalikan alat? Kirim pengajuan agar admin dapat mengonfirmasi kondisi barang.</p>
                        <form method="POST" action="{{ route('profil.peminjaman.kembalikan', $loan->id) }}" class="mt-4 space-y-3">
                            @csrf
                            <div>
                                <label for="catatan_pengembalian" class="block text-sm font-semibold text-[#141816]">Catatan pengembalian (opsional)</label>
                                <textarea id="catatan_pengembalian" name="catatan_pengembalian" rows="3" maxlength="1000"
                                    placeholder="Contoh: Barang dikembalikan lengkap dalam kondisi baik."
                                    class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] placeholder:text-slate-400 focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">{{ old('catatan_pengembalian') }}</textarea>
                            </div>
                            <x-button type="submit" variant="brand" size="md" class="w-full">Ajukan Pengembalian</x-button>
                        </form>
                    @endif
                </div>

                <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="text-base font-extrabold text-[#141816]">Perpanjangan Peminjaman</h2>
                    @if ($loan->perpanjangan_diajukan_pada)
                        <div class="mt-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                            <p class="font-semibold">Pengajuan perpanjangan sedang ditinjau admin.</p>
                            <p class="mt-1 text-xs">Diminta sampai {{ $loan->tanggal_kembali_diminta?->format('d M Y') ?? '-' }}.</p>
                            @if ($loan->alasan_perpanjangan)
                                <p class="mt-1 text-xs"><span class="font-semibold">Alasan:</span> {{ $loan->alasan_perpanjangan }}</p>
                            @endif
                        </div>
                    @endif
                    <p class="mt-1 text-xs text-slate-500">Ajukan tanggal kembali baru beserta alasannya. Admin akan memutuskan perpanjangan.</p>
                    <form method="POST" action="{{ route('profil.peminjaman.perpanjang', $loan->id) }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label for="tanggal_kembali_diminta" class="block text-sm font-semibold text-[#141816]">Tanggal kembali baru</label>
                            <input id="tanggal_kembali_diminta" name="tanggal_kembali_diminta" type="date" required
                                value="{{ old('tanggal_kembali_diminta', $loan->tanggal_kembali_diminta?->format('Y-m-d')) }}"
                                min="{{ $loan->tanggal_kembali_rencana?->copy()->addDay()->format('Y-m-d') }}"
                                class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                            @error('tanggal_kembali_diminta')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="alasan_perpanjangan" class="block text-sm font-semibold text-[#141816]">Alasan perpanjangan</label>
                            <textarea id="alasan_perpanjangan" name="alasan_perpanjangan" rows="2" maxlength="500" required
                                placeholder="Contoh: Acara berlanjut hingga malam."
                                class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] placeholder:text-slate-400 focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">{{ old('alasan_perpanjangan') }}</textarea>
                            @error('alasan_perpanjangan')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <x-button type="submit" variant="outline" size="md" class="w-full">Ajukan Perpanjangan</x-button>
                    </form>
                </div>
            </section>
        @endif

        <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-7">
            <h2 class="text-base font-extrabold text-[#141816]">Riwayat Status</h2>
            <ol class="mt-4 space-y-4 border-l-2 border-slate-200 pl-4">
                @forelse ($loan->statusHistories as $history)
                    <li class="relative">
                        <span class="absolute -left-[25px] top-1.5 h-3 w-3 rounded-full border-2 border-white bg-[#0B5D2E]"></span>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-semibold text-slate-500">
                                @if ($history->status_dari)
                                    <x-status-badge type="loan" :value="$history->status_dari" />
                                    &rarr;
                                @endif
                            </span>
                            <x-status-badge type="loan" :value="$history->status_ke" />
                            <span class="text-xs text-slate-400">{{ $history->created_at?->format('d M Y H:i') }}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            Oleh: {{ $history->user?->name ?? 'Sistem' }}
                            @if ($history->catatan)
                                &middot; {{ $history->catatan }}
                            @endif
                        </p>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">Belum ada riwayat status.</li>
                @endforelse
            </ol>
        </section>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
            <x-button :href="route('profil.show')" variant="ghost" size="lg" class="w-full sm:w-auto">
                Kembali ke profil
            </x-button>

            @if ($loan->status === 'pending')
                <form method="POST" action="{{ route('profil.peminjaman.cancel', $loan->id) }}"
                    onsubmit="return confirm('Batalkan pengajuan peminjaman ini? Stok barang akan dikembalikan.');">
                    @csrf
                    <x-button type="submit" variant="danger" size="lg" class="w-full sm:w-auto">
                        Batalkan Pengajuan
                    </x-button>
                </form>
            @endif
        </div>
    </div>
@endsection
