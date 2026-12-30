@extends('layouts.app')
@section('title', 'Detail Peminjaman')
@section('content')
    @include('panel.partials.nav', [
        'title' => 'Detail Peminjaman #'.$loan->id,
    ])

    <div class="mb-5">
        <a href="{{ route('panel.peminjaman.index') }}" class="text-sm font-semibold text-[#0B5D2E] hover:underline">
            &larr; Kembali ke daftar peminjaman
        </a>
    </div>

    @if ($loan->isOverdue())
        <div role="alert" class="mb-5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <p class="font-semibold">Peminjaman ini terlambat {{ $loan->overdueDays() }} hari.</p>
            <p class="mt-1">Tanggal kembali rencana: {{ $loan->tanggal_kembali_rencana?->format('d M Y H:i') }}.</p>
        </div>
    @endif

    @if ($loan->pengembalian_diajukan_pada)
        <div class="mb-5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <p class="font-semibold">Peminjam mengajukan pengembalian pada {{ $loan->pengembalian_diajukan_pada->format('d M Y H:i') }}.</p>
            <p class="mt-1">Periksa kondisi barang, isi kondisi kembali &amp; catatan, lalu ubah status menjadi Selesai untuk mengonfirmasi.</p>
            @if ($loan->catatan_pengembalian)
                <p class="mt-1"><span class="font-semibold">Catatan peminjam:</span> {{ $loan->catatan_pengembalian }}</p>
            @endif
        </div>
    @endif

    @if ($loan->perpanjangan_diajukan_pada)
        <div class="mb-5 rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
            <p class="font-semibold">Peminjam mengajukan perpanjangan sampai {{ $loan->tanggal_kembali_diminta?->format('d M Y') }}.</p>
            @if ($loan->alasan_perpanjangan)
                <p class="mt-1"><span class="font-semibold">Alasan:</span> {{ $loan->alasan_perpanjangan }}</p>
            @endif
            <p class="mt-1">Ubah Tanggal Kembali Rencana di form lalu simpan untuk menyetujui perpanjangan.</p>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-5">
        <section class="space-y-4 lg:col-span-3">
            <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-7">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Peminjam</p>
                        <h2 class="mt-1 text-lg font-extrabold text-[#141816]">{{ $loan->user?->name ?? 'User dihapus' }}</h2>
                        <p class="text-sm text-slate-600">{{ $loan->user?->email ?? '-' }}</p>
                        <p class="text-sm text-slate-600">{{ $loan->user?->no_hp ?? '-' }}</p>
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
                        <dt class="text-xs font-medium text-slate-500">Tanggal Kembali Rencana</dt>
                        <dd class="mt-0.5 font-semibold text-[#141816]">{{ $loan->tanggal_kembali_rencana?->format('d M Y H:i') ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Tanggal Kembali Aktual</dt>
                        <dd class="mt-0.5 font-semibold text-[#141816]">{{ $loan->tanggal_kembali_aktual?->format('d M Y H:i') ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Diajukan</dt>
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
                </dl>
            </div>

            <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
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
                                <th class="px-5 py-3">Catatan Barang</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($loan->details as $detail)
                                <tr data-detail-row data-detail-id="{{ $detail->id }}">
                                    <td class="px-5 py-3.5">
                                        <p class="font-bold text-[#141816]">{{ $detail->item?->nama_barang ?? 'Barang dihapus' }}</p>
                                        <p class="text-xs text-slate-500">{{ $detail->item?->kode_barang ?? '-' }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 font-semibold text-[#141816]">{{ $detail->jumlah_pinjam }}</td>
                                    <td class="px-5 py-3.5">
                                        <x-status-badge type="kondisi" :value="$detail->kondisi_awal" />
                                    </td>
                                    <td class="px-5 py-4">
                                        <select data-detail-kondisi data-field="details.{{ $loop->index }}.kondisi_kembali"
                                            aria-label="Kondisi kembali {{ $detail->item?->nama_barang }}"
                                            class="w-full min-w-[140px] rounded-2xl border border-slate-200 bg-white px-3 py-2 text-xs text-[#141816] transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                                            <option value="">Belum dicek</option>
                                            <option value="baik" @selected($detail->kondisi_kembali === 'baik')>Baik</option>
                                            <option value="rusak_ringan" @selected($detail->kondisi_kembali === 'rusak_ringan')>Rusak Ringan</option>
                                            <option value="rusak_berat" @selected($detail->kondisi_kembali === 'rusak_berat')>Rusak Berat</option>
                                        </select>
                                        <p data-error-for="details.{{ $loop->index }}.kondisi_kembali" class="mt-1 hidden text-xs font-medium text-red-600"></p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <input type="text" data-detail-catatan data-field="details.{{ $loop->index }}.catatan"
                                            value="{{ $detail->catatan }}" maxlength="1000"
                                            aria-label="Catatan barang {{ $detail->item?->nama_barang }}"
                                            placeholder="Catatan kondisi barang..."
                                            class="w-full min-w-[180px] rounded-2xl border border-slate-200 bg-white px-3 py-2 text-xs text-[#141816] placeholder:text-slate-400 transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                                        <p data-error-for="details.{{ $loop->index }}.catatan" class="mt-1 hidden text-xs font-medium text-red-600"></p>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada detail barang.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-7">
                <h2 class="text-base font-extrabold text-[#141816]">Riwayat Status</h2>
                <ol class="mt-4 space-y-4 border-l-2 border-slate-200 pl-4">
                    @forelse ($loan->statusHistories as $history)
                        <li class="relative">
                            <span class="absolute -left-[25px] top-1.5 h-3 w-3 rounded-full border-2 border-white bg-[#0B5D2E]"></span>
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($history->status_dari)
                                    <x-status-badge type="loan" :value="$history->status_dari" />
                                    <span class="text-xs text-slate-400">&rarr;</span>
                                @endif
                                <x-status-badge type="loan" :value="$history->status_ke" />
                                <span class="text-xs text-slate-400">{{ $history->created_at?->format('d M Y H:i') }}</span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">
                                Oleh: {{ $history->user?->name ?? 'Sistem' }}
                                @if ($history->catatan) &middot; {{ $history->catatan }} @endif
                            </p>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">Belum ada riwayat status.</li>
                    @endforelse
                </ol>
            </div>
        </section>

        <section class="lg:col-span-2">
            <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-7">
                <h2 class="text-lg font-extrabold text-[#141816]">Kelola Peminjaman</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Ubah status untuk menyetujui, menolak, atau menyelesaikan peminjaman. Stok barang menyesuaikan otomatis.
                </p>

                <form id="loan-form" class="mt-5 space-y-4">
                    <div>
                        <label for="status" class="block text-sm font-semibold text-[#141816]">Status</label>
                        <select id="status" name="status" data-field="status"
                            class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                            @if ($loan->status === 'dibatalkan')
                                <option value="dibatalkan" selected>Dibatalkan</option>
                            @endif
                            @foreach (['pending' => 'Menunggu', 'disetujui' => 'Disetujui', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'] as $value => $label)
                                <option value="{{ $value }}" @selected($loan->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <p data-error-for="status" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
                    </div>

                    <div>
                        <label for="tanggal_kembali_rencana" class="block text-sm font-semibold text-[#141816]">Tanggal Kembali Rencana</label>
                        <input id="tanggal_kembali_rencana" name="tanggal_kembali_rencana" data-field="tanggal_kembali_rencana"
                            type="date"
                            value="{{ $loan->tanggal_kembali_rencana?->format('Y-m-d') }}"
                            class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                        <p class="mt-1.5 text-xs text-slate-500">Ubah untuk menyetujui perpanjangan yang diajukan peminjam.</p>
                        <p data-error-for="tanggal_kembali_rencana" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
                    </div>

                    <div>
                        <label for="tanggal_kembali_aktual" class="block text-sm font-semibold text-[#141816]">Tanggal Kembali Aktual</label>
                        <input id="tanggal_kembali_aktual" name="tanggal_kembali_aktual" data-field="tanggal_kembali_aktual"
                            type="datetime-local"
                            value="{{ $loan->tanggal_kembali_aktual?->format('Y-m-d\TH:i') }}"
                            class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                        <p class="mt-1.5 text-xs text-slate-500">Kosongkan agar otomatis diisi saat status diubah menjadi selesai. Denda dihitung otomatis dari tanggal ini.</p>
                        <p data-error-for="tanggal_kembali_aktual" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
                    </div>

                    <div>
                        <label for="catatan_admin" class="block text-sm font-semibold text-[#141816]">Catatan Admin</label>
                        <textarea id="catatan_admin" name="catatan_admin" data-field="catatan_admin" rows="4"
                            placeholder="Catatan untuk peminjam atau internal..."
                            class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] placeholder:text-slate-400 transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">{{ $loan->catatan_admin }}</textarea>
                        <p data-error-for="catatan_admin" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
                    </div>

                    <x-button type="submit" id="submit-btn" variant="brand" size="lg" class="w-full">
                        Simpan Perubahan
                    </x-button>
                </form>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('loan-form')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            const submitBtn = document.getElementById('submit-btn');
            const originalText = submitBtn.textContent;

            window.panelApi.clearFieldErrors(this);
            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan...';

            const payload = {
                catatan_admin: this.catatan_admin.value.trim() || null,
                details: [...document.querySelectorAll('[data-detail-row]')].map((row) => ({
                    id: Number(row.dataset.detailId),
                    kondisi_kembali: row.querySelector('[data-detail-kondisi]').value || null,
                    catatan: row.querySelector('[data-detail-catatan]').value.trim() || null,
                })),
            };

            if (this.status.value !== 'dibatalkan') {
                payload.status = this.status.value;
            }

            if (this.tanggal_kembali_rencana.value) {
                payload.tanggal_kembali_rencana = this.tanggal_kembali_rencana.value;
            }

            if (this.tanggal_kembali_aktual.value) {
                payload.tanggal_kembali_aktual = this.tanggal_kembali_aktual.value;
            }

            const { ok, status, data } = await window.panelApi.request(
                @json(route('admin.peminjaman.update', $loan->id)),
                'PUT',
                payload
            );

            submitBtn.disabled = false;
            submitBtn.textContent = originalText;

            if (!ok) {
                if (status === 422 && data.errors) {
                    window.panelApi.showFieldErrors(this, data.errors);
                }
                window.panelApi.showFeedback('error', data.message || 'Gagal memperbarui peminjaman.');
                return;
            }

            sessionStorage.setItem('panel_flash_success', data.message || 'Peminjaman berhasil diperbarui.');
            window.location.reload();
        });
    </script>
@endpush
