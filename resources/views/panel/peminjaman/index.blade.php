@extends('layouts.app')
@section('title', 'Kelola Peminjaman')
@section('content')
    @include('panel.partials.nav', [
        'title' => 'Daftar Peminjaman',
    ])

    @php
        $statusAktif = request('status');
        $statusList = [
            '' => 'Semua Status',
            'pending' => 'Menunggu',
            'disetujui' => 'Disetujui',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
            'dibatalkan' => 'Dibatalkan',
        ];
        $filterQuery = array_filter(
            request()->only(['cari', 'status', 'dari', 'sampai', 'terlambat', 'barang']),
            fn ($value) => $value !== null && $value !== ''
        );
    @endphp

    <form method="GET" action="{{ route('panel.peminjaman.index') }}" class="mb-5 flex flex-col gap-3">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <label for="cari" class="sr-only">Cari peminjam</label>
                <input id="cari" type="search" name="cari" value="{{ request('cari') }}"
                    placeholder="Cari nama atau email peminjam..."
                    class="w-full rounded-full border border-slate-200 bg-white py-2.5 pl-5 pr-4 text-sm text-[#141816] placeholder:text-slate-400 shadow-xs transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
            </div>
            <select name="status" aria-label="Filter status"
                class="rounded-full border border-slate-200 bg-white px-4 py-2.5 text-sm text-[#141816] shadow-xs transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                @foreach ($statusList as $value => $label)
                    <option value="{{ $value }}" @selected((string) $statusAktif === (string) $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
            <div class="flex items-center gap-2">
                <label for="dari" class="text-xs font-semibold text-slate-600">Dari</label>
                <input id="dari" type="date" name="dari" value="{{ request('dari') }}"
                    class="rounded-full border border-slate-200 bg-white px-4 py-2 text-sm text-[#141816] shadow-xs transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
            </div>
            <div class="flex items-center gap-2">
                <label for="sampai" class="text-xs font-semibold text-slate-600">Sampai</label>
                <input id="sampai" type="date" name="sampai" value="{{ request('sampai') }}"
                    class="rounded-full border border-slate-200 bg-white px-4 py-2 text-sm text-[#141816] shadow-xs transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
            </div>
            <div class="flex items-center gap-2">
                <label for="barang" class="text-xs font-semibold text-slate-600">Barang</label>
                <select id="barang" name="barang"
                    class="rounded-full border border-slate-200 bg-white px-4 py-2 text-sm text-[#141816] shadow-xs transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                    <option value="">Semua Barang</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" @selected((string) request('barang') === (string) $item->id)>
                            {{ $item->nama_barang }}
                        </option>
                    @endforeach
                </select>
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="terlambat" value="1" @checked(request()->filled('terlambat'))
                    class="h-4 w-4 rounded border-slate-300 accent-[#0B5D2E]">
                Hanya terlambat
            </label>
            <div class="flex flex-wrap items-center gap-2 sm:ml-auto">
                <x-button type="submit" variant="primary" size="md">Terapkan</x-button>
                @if ($filterQuery)
                    <x-button :href="route('panel.peminjaman.index')" variant="outline" size="md">Reset</x-button>
                @endif
                <x-button :href="route('panel.peminjaman.report', $filterQuery)" variant="brand" size="md">
                    Laporan / Cetak PDF
                </x-button>
                <x-button :href="route('panel.peminjaman.export', array_merge($filterQuery, ['format' => 'excel']))" variant="accent" size="md">
                    Export Excel
                </x-button>
                <x-button :href="route('panel.peminjaman.export', $filterQuery)" variant="outline" size="md">
                    Export CSV
                </x-button>
            </div>
        </div>
    </form>

    <div class="mb-3 flex flex-wrap items-center gap-2 rounded-2xl border border-slate-200/80 bg-white px-4 py-3 text-sm shadow-sm">
        <label class="mr-1 flex items-center gap-2 font-medium text-slate-600">
            <input type="checkbox" data-select-all-loans aria-label="Pilih semua peminjaman di halaman ini"
                class="h-4 w-4 rounded border-slate-300 accent-[#0B5D2E]">
            Pilih semua
        </label>
        <span class="text-xs text-slate-400" data-selected-count>0 dipilih</span>
        <div class="ml-auto flex flex-wrap items-center gap-2">
            <button type="button" data-bulk-status="disetujui"
                class="cursor-pointer rounded-full bg-[#0B5D2E] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#0E8A45]">
                Setujui terpilih
            </button>
            <button type="button" data-bulk-status="ditolak"
                class="cursor-pointer rounded-full bg-amber-100 px-3 py-1.5 text-xs font-semibold text-amber-900 transition hover:bg-amber-200">
                Tolak terpilih
            </button>
            <button type="button" data-bulk-status="selesai"
                class="cursor-pointer rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200">
                Selesaikan terpilih
            </button>
        </div>
    </div>

    <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/80 text-left text-sm">
                <thead class="bg-[#F7FAF7] text-xs font-bold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="w-10 px-5 py-3.5"><span class="sr-only">Pilih</span></th>
                        <th class="px-5 py-3.5">Peminjam</th>
                        <th class="px-5 py-3.5">Barang</th>
                        <th class="px-5 py-3.5">Tanggal</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($loans as $loan)
                        <tr class="transition hover:bg-[#F7FAF7]/70">
                            <td class="px-5 py-3.5 align-top">
                                <input type="checkbox" data-loan-select value="{{ $loan->id }}"
                                    aria-label="Pilih peminjaman #{{ $loan->id }}"
                                    class="h-4 w-4 rounded border-slate-300 accent-[#0B5D2E]">
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-[#141816]">{{ $loan->user?->name ?? 'User dihapus' }}</p>
                                <p class="text-xs font-medium text-slate-500">{{ $loan->user?->email ?? '-' }}</p>
                                <p class="mt-0.5 text-xs text-slate-400">#{{ $loan->id }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <ul class="space-y-1 text-xs text-slate-700">
                                    @forelse ($loan->details as $detail)
                                        <li>
                                            <span class="font-semibold text-[#141816]">{{ $detail->item?->nama_barang ?? 'Barang dihapus' }}</span>
                                            <span class="text-slate-500">x{{ $detail->jumlah_pinjam }}</span>
                                        </li>
                                    @empty
                                        <li class="text-slate-400">-</li>
                                    @endforelse
                                </ul>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600">
                                <p><span class="font-semibold text-slate-500">Pinjam:</span> {{ $loan->tanggal_pinjam?->format('d M Y') ?? '-' }}</p>
                                <p><span class="font-semibold text-slate-500">Kembali:</span> {{ $loan->tanggal_kembali_rencana?->format('d M Y') ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($loan->isOverdue())
                                        <x-status-badge type="overdue" :value="$loan->overdueDays()" />
                                    @endif
                                    <x-status-badge type="loan" :value="$loan->status" />
                                    @if ($loan->pengembalian_diajukan_pada)
                                        <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-bold text-amber-900">Ajuan kembali</span>
                                    @endif
                                    @if ($loan->perpanjangan_diajukan_pada)
                                        <span class="rounded-full bg-sky-100 px-2.5 py-1 text-[10px] font-bold text-sky-900">Ajuan perpanjang</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                    @if ($loan->status === 'pending')
                                        <button type="button" data-quick-status="{{ $loan->id }}" data-status="disetujui"
                                            class="cursor-pointer rounded-full bg-[#0B5D2E] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#0E8A45]">
                                            Setujui
                                        </button>
                                        <button type="button" data-quick-status="{{ $loan->id }}" data-status="ditolak"
                                            class="cursor-pointer rounded-full bg-amber-100 px-3 py-1.5 text-xs font-semibold text-amber-900 transition hover:bg-amber-200">
                                            Tolak
                                        </button>
                                    @endif
                                    <a href="{{ route('panel.peminjaman.show', $loan->id) }}"
                                        class="rounded-full bg-[#141816] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#272c29]">
                                        Kelola
                                    </a>
                                    <button type="button" data-delete-loan="{{ $loan->id }}" data-name="{{ $loan->user?->name ?? 'peminjaman #'.$loan->id }}"
                                        class="cursor-pointer rounded-full bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <p class="text-sm font-semibold text-[#141816]">Belum ada pengajuan peminjaman yang sesuai.</p>
                                <p class="mt-1 text-xs text-slate-500">Pengajuan dari halaman pinjam akan muncul di sini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('panel.partials.pagination', ['paginator' => $loans])
@endsection

@push('scripts')
    <script>
        const selectAll = document.querySelector('[data-select-all-loans]');
        const loanChecks = () => [...document.querySelectorAll('[data-loan-select]')];
        const selectedLoanIds = () => loanChecks().filter((c) => c.checked).map((c) => c.value);

        const syncSelectedCount = () => {
            const count = selectedLoanIds().length;
            document.querySelectorAll('[data-selected-count]').forEach((el) => {
                el.textContent = `${count} dipilih`;
            });
        };

        selectAll?.addEventListener('change', function () {
            loanChecks().forEach((checkbox) => { checkbox.checked = this.checked; });
            syncSelectedCount();
        });

        loanChecks().forEach((checkbox) => {
            checkbox.addEventListener('change', () => {
                if (selectAll) {
                    selectAll.checked = loanChecks().length > 0 && loanChecks().every((c) => c.checked);
                }
                syncSelectedCount();
            });
        });

        document.querySelectorAll('[data-bulk-status]').forEach((button) => {
            button.addEventListener('click', async function () {
                const status = this.dataset.bulkStatus;
                const ids = selectedLoanIds();
                const labels = { disetujui: 'Setujui', ditolak: 'Tolak', selesai: 'Selesaikan' };

                if (ids.length === 0) {
                    window.panelApi.showFeedback('error', 'Pilih minimal satu peminjaman terlebih dahulu.');
                    return;
                }

                if (!confirm(`${labels[status]} ${ids.length} peminjaman terpilih?`)) return;

                this.disabled = true;
                let berhasil = 0;
                let gagal = 0;

                for (const id of ids) {
                    const { ok } = await window.panelApi.request(`/admin/peminjaman/${id}`, 'PUT', { status });
                    if (ok) {
                        berhasil++;
                    } else {
                        gagal++;
                    }
                }

                this.disabled = false;
                sessionStorage.setItem('panel_flash_success', `${berhasil} peminjaman berhasil diperbarui${gagal ? `, ${gagal} gagal diproses` : ''}.`);
                window.location.reload();
            });
        });

        document.querySelectorAll('[data-quick-status]').forEach((button) => {
            button.addEventListener('click', async function () {
                const id = this.dataset.quickStatus;
                const status = this.dataset.status;
                const label = status === 'disetujui' ? 'Setujui' : 'Tolak';
                if (!confirm(`${label} pengajuan peminjaman #${id}?`)) return;

                this.disabled = true;
                const { ok, data } = await window.panelApi.request(`/admin/peminjaman/${id}`, 'PUT', { status });
                this.disabled = false;

                if (!ok) {
                    window.panelApi.showFeedback('error', data.message || 'Gagal memperbarui status.');
                    return;
                }

                sessionStorage.setItem('panel_flash_success', data.message || 'Status berhasil diperbarui.');
                window.location.reload();
            });
        });

        document.querySelectorAll('[data-delete-loan]').forEach((button) => {
            button.addEventListener('click', async function () {
                const id = this.dataset.deleteLoan;
                const name = this.dataset.name;
                if (!confirm(`Hapus peminjaman milik "${name}"? Stok barang akan dikembalikan bila masih ditahan.`)) return;

                this.disabled = true;
                const { ok, data } = await window.panelApi.request(`/admin/peminjaman/${id}`, 'DELETE');
                this.disabled = false;

                if (!ok) {
                    window.panelApi.showFeedback('error', data.message || 'Gagal menghapus peminjaman.');
                    return;
                }

                this.closest('tr')?.remove();
                window.panelApi.showFeedback('success', data.message || 'Peminjaman berhasil dihapus.');
            });
        });
    </script>
@endpush
