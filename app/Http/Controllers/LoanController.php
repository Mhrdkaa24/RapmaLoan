<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\loan;
use App\Services\LoanService;
use App\Support\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LoanController extends Controller
{
    public function __construct(private LoanService $loanService) {}

    /**
     * Menampilkan form pengajuan peminjaman (bisa multi-barang) untuk satu barang utama.
     */
    public function create(int $id): View
    {
        $item = Item::with('category')->findOrFail($id);
        abort_if($item->stok_tersedia < 1, 404);

        return view('pinjam', [
            'a' => $item,
            'items' => Item::with('category')
                ->where('stok_tersedia', '>', 0)
                ->orderBy('nama_barang')
                ->get(),
        ]);
    }

    /**
     * Menyimpan pengajuan peminjaman (satu atau beberapa barang) lalu mengarahkan ke WhatsApp admin.
     */
    public function store(Request $request, int $id): RedirectResponse
    {
        $item = Item::findOrFail($id);
        $user = $request->user();

        $data = $request->validate([
            'mulai' => ['required', 'date', 'after_or_equal:today'],
            'selesai' => ['required', 'date', 'after_or_equal:mulai'],
            'keperluan' => ['required', 'string', 'max:500'],
            'items' => ['required_without:jumlah', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'distinct'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'jumlah' => ['required_without:items', 'integer', 'min:1'],
        ], [
            'mulai.required' => 'Tanggal pinjam wajib diisi.',
            'mulai.after_or_equal' => 'Tanggal pinjam tidak boleh sebelum hari ini.',
            'selesai.required' => 'Tanggal kembali wajib diisi.',
            'selesai.after_or_equal' => 'Tanggal kembali tidak boleh sebelum tanggal pinjam.',
            'keperluan.required' => 'Keperluan wajib diisi.',
            'items.required_without' => 'Pilih minimal satu barang yang akan dipinjam.',
            'items.*.item_id.required' => 'Barang wajib dipilih.',
            'items.*.item_id.distinct' => 'Barang yang sama tidak boleh dipilih dua kali.',
            'items.*.jumlah.required' => 'Jumlah wajib diisi.',
            'items.*.jumlah.min' => 'Jumlah minimal 1 unit.',
            'jumlah.required' => 'Jumlah wajib diisi.',
            'jumlah.min' => 'Jumlah minimal 1 unit.',
        ]);

        if (! empty($data['items'])) {
            $requestedItems = collect($data['items'])
                ->map(fn ($row) => ['item_id' => (int) $row['item_id'], 'jumlah' => (int) $row['jumlah']])
                ->all();
            $singleMode = false;
        } else {
            $requestedItems = [['item_id' => $item->id, 'jumlah' => (int) $data['jumlah']]];
            $singleMode = true;
        }

        $loan = DB::transaction(function () use ($requestedItems, $user, $data, $singleMode) {
            $ids = collect($requestedItems)->pluck('item_id')->sort()->values()->all();
            $lockedItems = [];

            foreach ($ids as $itemId) {
                $locked = Item::whereKey($itemId)->lockForUpdate()->first();

                if (! $locked) {
                    $key = $singleMode ? 'jumlah' : 'items';
                    throw ValidationException::withMessages([
                        $key => 'Barang yang dipilih tidak ditemukan.',
                    ]);
                }

                $lockedItems[$itemId] = $locked;
            }

            foreach ($requestedItems as $row) {
                $locked = $lockedItems[$row['item_id']];

                if ($row['jumlah'] > $locked->stok_tersedia) {
                    $key = $singleMode ? 'jumlah' : 'items';
                    $message = $singleMode
                        ? 'Stok barang tidak mencukupi.'
                        : "Stok {$locked->nama_barang} tidak mencukupi (tersedia {$locked->stok_tersedia}).";

                    throw ValidationException::withMessages([$key => $message]);
                }
            }

            $loan = loan::create([
                'user_id' => $user->id,
                'tanggal_pinjam' => $data['mulai'],
                'tanggal_kembali_rencana' => $data['selesai'],
                'status' => 'pending',
                'keperluan' => $data['keperluan'],
            ]);

            foreach ($requestedItems as $row) {
                $locked = $lockedItems[$row['item_id']];

                $loan->details()->create([
                    'item_id' => $locked->id,
                    'jumlah_pinjam' => $row['jumlah'],
                    'kondisi_awal' => $locked->kondisi,
                ]);

                // Stok dikurangi karena pengajuan berstatus pending (dipesan).
                $sebelum = $locked->stok_tersedia;
                $locked->decrement('stok_tersedia', $row['jumlah']);
                $this->loanService->catatMutasiStok(
                    $locked,
                    'keluar',
                    $sebelum,
                    $sebelum - $row['jumlah'],
                    $user->id,
                    $loan->id,
                    'Pengajuan peminjaman #'.$loan->id
                );
            }

            $this->loanService->catatStatus($loan, null, 'pending', $user->id, 'Pengajuan dibuat oleh peminjam.');

            return $loan;
        });

        $loan->load(['user', 'details.item']);

        $nomor = preg_replace('/\D+/', '', (string) config('rapma.admin_wa')) ?? '';
        if (str_starts_with($nomor, '0')) {
            $nomor = '62'.substr($nomor, 1);
        }

        return redirect()->away(
            'https://wa.me/'.$nomor.'?text='.rawurlencode($this->pesanWhatsapp($loan))
        );
    }

    /**
     * Menampilkan semua peminjaman (khusus admin/developer).
     */
    public function index(Request $request): JsonResponse
    {
        $loans = loan::with(['user', 'details.item'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('cari'), function ($q) use ($request) {
                $cari = $request->string('cari')->toString();
                $q->whereHas('user', function ($userQuery) use ($cari) {
                    $userQuery->where('name', 'like', '%'.$cari.'%')
                        ->orWhere('email', 'like', '%'.$cari.'%');
                });
            })
            ->latest()
            ->get();

        return response()->json([
            'data' => $loans,
        ]);
    }

    /**
     * Menampilkan detail satu peminjaman (khusus admin/developer).
     */
    public function show(loan $loan): JsonResponse
    {
        return response()->json([
            'data' => $loan->load(['user', 'details.item', 'statusHistories.user']),
        ]);
    }

    /**
     * Memperbarui status/catatan/tanggal peminjaman dan menyesuaikan stok barang.
     */
    public function update(Request $request, loan $loan): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'required', Rule::in(['pending', 'disetujui', 'selesai', 'ditolak'])],
            'catatan_admin' => ['sometimes', 'nullable', 'string'],
            'tanggal_kembali_aktual' => ['sometimes', 'nullable', 'date'],
            'tanggal_kembali_rencana' => ['sometimes', 'required', 'date', 'after_or_equal:tanggal_pinjam'],
            'details' => ['sometimes', 'array'],
            'details.*.id' => ['required', 'integer'],
            'details.*.kondisi_kembali' => ['nullable', Rule::in(['baik', 'rusak_ringan', 'rusak_berat'])],
            'details.*.catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'status.in' => 'Status harus salah satu dari: pending, disetujui, selesai, ditolak.',
            'details.*.kondisi_kembali.in' => 'Kondisi kembali harus salah satu dari: baik, rusak_ringan, rusak_berat.',
            'tanggal_kembali_rencana.after_or_equal' => 'Tanggal kembali rencana tidak boleh sebelum tanggal pinjam.',
        ]);

        $detailInputs = $data['details'] ?? null;
        unset($data['details']);
        $actorId = $request->user()?->id;
        $oldStatusForLog = $loan->status;

        DB::transaction(function () use ($loan, &$data, $detailInputs, $actorId) {
            $loan = loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();
            $loan->load('details');

            if ($detailInputs !== null) {
                $detailIds = $loan->details->pluck('id')->all();

                foreach ($detailInputs as $input) {
                    if (! in_array((int) $input['id'], $detailIds, true)) {
                        throw ValidationException::withMessages([
                            'details' => 'Detail barang tidak sesuai dengan peminjaman ini.',
                        ]);
                    }
                }

                foreach ($loan->details as $detail) {
                    $input = collect($detailInputs)->firstWhere('id', $detail->id);

                    if (! $input) {
                        continue;
                    }

                    $detail->update([
                        'kondisi_kembali' => $input['kondisi_kembali'] ?? $detail->kondisi_kembali,
                        'catatan' => array_key_exists('catatan', $input) ? $input['catatan'] : $detail->catatan,
                    ]);
                }
            }

            $oldStatus = $loan->status;
            $newStatus = $data['status'] ?? $oldStatus;

            $oldMenahanStok = in_array($oldStatus, ['pending', 'disetujui'], true);
            $newMenahanStok = in_array($newStatus, ['pending', 'disetujui'], true);

            if ($oldMenahanStok && ! $newMenahanStok) {
                foreach ($loan->details as $detail) {
                    $item = Item::whereKey($detail->item_id)->lockForUpdate()->first();
                    if ($item) {
                        $sebelum = $item->stok_tersedia;
                        $item->stok_tersedia = min($item->stok_total, $sebelum + $detail->jumlah_pinjam);
                        $item->save();

                        $this->loanService->catatMutasiStok(
                            $item,
                            'masuk',
                            $sebelum,
                            $item->stok_tersedia,
                            $actorId,
                            $loan->id,
                            'Peminjaman #'.$loan->id.' menjadi '.$newStatus
                        );
                    }
                }
            } elseif (! $oldMenahanStok && $newMenahanStok) {
                $items = [];
                foreach ($loan->details as $detail) {
                    $item = Item::whereKey($detail->item_id)->lockForUpdate()->first();

                    if (! $item || $item->stok_tersedia < $detail->jumlah_pinjam) {
                        throw ValidationException::withMessages([
                            'status' => 'Stok barang tidak mencukupi untuk mengaktifkan kembali peminjaman ini.',
                        ]);
                    }

                    $items[] = [$item, $detail->jumlah_pinjam];
                }

                foreach ($items as [$item, $jumlah]) {
                    $sebelum = $item->stok_tersedia;
                    $item->decrement('stok_tersedia', $jumlah);

                    $this->loanService->catatMutasiStok(
                        $item,
                        'keluar',
                        $sebelum,
                        $sebelum - $jumlah,
                        $actorId,
                        $loan->id,
                        'Peminjaman #'.$loan->id.' diaktifkan kembali'
                    );
                }
            }

            if ($newStatus === 'selesai') {
                if (! array_key_exists('tanggal_kembali_aktual', $data) && ! $loan->tanggal_kembali_aktual) {
                    $data['tanggal_kembali_aktual'] = now();
                }

                $actualForFine = $data['tanggal_kembali_aktual'] ?? $loan->tanggal_kembali_aktual ?? now();
                $data['denda'] = $this->loanService->hitungDenda($loan, $actualForFine);

                // Kondisi barang master mengikuti kondisi terburuk yang dilaporkan saat kembali.
                $severity = ['baik' => 0, 'rusak_ringan' => 1, 'rusak_berat' => 2];
                $loan->load('details');
                foreach ($loan->details as $detail) {
                    if (! $detail->kondisi_kembali) {
                        continue;
                    }

                    $item = Item::whereKey($detail->item_id)->first();
                    if (! $item) {
                        continue;
                    }

                    $kondisiSekarang = $severity[$item->kondisi] ?? 0;
                    $kondisiBaru = $severity[$detail->kondisi_kembali] ?? 0;

                    if ($kondisiBaru > $kondisiSekarang) {
                        $item->update(['kondisi' => $detail->kondisi_kembali]);
                    }
                }
            } elseif ($oldStatus === 'selesai') {
                $data['denda'] = 0;
            }

            if (array_key_exists('tanggal_kembali_rencana', $data)) {
                $rencanaBaru = Carbon::parse($data['tanggal_kembali_rencana']);
                if (! $loan->tanggal_kembali_rencana || ! $loan->tanggal_kembali_rencana->equalTo($rencanaBaru)) {
                    $data['perpanjangan_diajukan_pada'] = null;
                    $data['tanggal_kembali_diminta'] = null;
                    $data['alasan_perpanjangan'] = null;
                }
            }

            $loan->update($data);

            if ($oldStatus !== $newStatus) {
                $this->loanService->catatStatus($loan, $oldStatus, $newStatus, $actorId, $data['catatan_admin'] ?? null);
                $this->loanService->kirimNotifikasiStatus($loan->fresh(), $data['catatan_admin'] ?? null);
            }
        });

        $freshLoan = $loan->fresh();
        ActivityLogger::catat(
            'ubah_peminjaman',
            'Admin memperbarui peminjaman #'.$loan->id.($oldStatusForLog !== $freshLoan->status ? ' ('.$oldStatusForLog.' -> '.$freshLoan->status.')' : ''),
            $freshLoan,
            ['status' => $oldStatusForLog],
            ['status' => $freshLoan->status, 'denda' => $freshLoan->denda],
            'berhasil',
            $request->user(),
            $request
        );

        return response()->json([
            'message' => 'Peminjaman berhasil diperbarui.',
            'data' => $freshLoan->load(['user', 'details.item', 'statusHistories.user']),
        ]);
    }

    /**
     * Menghapus peminjaman dan mengembalikan stok bila masih ditahan.
     */
    public function destroy(Request $request, loan $loan): JsonResponse
    {
        $snapshot = ['id' => $loan->id, 'status' => $loan->status, 'user_id' => $loan->user_id];
        DB::transaction(function () use ($loan) {
            $loan = loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();
            $loan->load('details');

            if (in_array($loan->status, ['pending', 'disetujui'], true)) {
                foreach ($loan->details as $detail) {
                    $item = Item::whereKey($detail->item_id)->lockForUpdate()->first();
                    if ($item) {
                        $sebelum = $item->stok_tersedia;
                        $item->stok_tersedia = min($item->stok_total, $sebelum + $detail->jumlah_pinjam);
                        $item->save();

                        $this->loanService->catatMutasiStok(
                            $item,
                            'masuk',
                            $sebelum,
                            $item->stok_tersedia,
                            null,
                            $loan->id,
                            'Peminjaman #'.$loan->id.' dihapus admin'
                        );
                    }
                }
            }

            $loan->delete();
        });

        ActivityLogger::catat('hapus_peminjaman', 'Admin menghapus peminjaman #'.$snapshot['id'], null, $snapshot, [], 'berhasil', $request->user(), $request);

        return response()->json([
            'message' => 'Peminjaman berhasil dihapus.',
        ]);
    }

    /**
     * Menampilkan detail satu peminjaman milik peminjam yang sedang login.
     */
    public function showForBorrower(Request $request, loan $loan): View
    {
        abort_if($loan->user_id !== $request->user()->id, 403);

        return view('profil-peminjaman', [
            'loan' => $loan->load(['user', 'details.item', 'statusHistories.user']),
        ]);
    }

    /**
     * Membatalkan pengajuan peminjaman milik peminjam selama status masih pending.
     */
    public function cancel(Request $request, loan $loan): RedirectResponse
    {
        abort_if($loan->user_id !== $request->user()->id, 403);

        DB::transaction(function () use ($loan, $request) {
            $loan = loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();
            $loan->load('details');

            if ($loan->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan yang masih menunggu yang dapat dibatalkan.',
                ]);
            }

            foreach ($loan->details as $detail) {
                $item = Item::whereKey($detail->item_id)->lockForUpdate()->first();
                if ($item) {
                    $sebelum = $item->stok_tersedia;
                    $item->stok_tersedia = min($item->stok_total, $sebelum + $detail->jumlah_pinjam);
                    $item->save();

                    $this->loanService->catatMutasiStok(
                        $item,
                        'masuk',
                        $sebelum,
                        $item->stok_tersedia,
                        $request->user()->id,
                        $loan->id,
                        'Dibatalkan oleh peminjam'
                    );
                }
            }

            $loan->update([
                'status' => 'dibatalkan',
                'dibatalkan_pada' => now(),
            ]);

            $this->loanService->catatStatus($loan, 'pending', 'dibatalkan', $request->user()->id, 'Dibatalkan oleh peminjam.');
        });

        ActivityLogger::catat('batalkan_peminjaman', 'Peminjam membatalkan pengajuan #'.$loan->id, $loan, ['status' => 'pending'], ['status' => 'dibatalkan'], 'berhasil', $request->user(), $request);

        return redirect()
            ->route('profil.peminjaman.show', $loan->id)
            ->with('status', 'Pengajuan peminjaman berhasil dibatalkan.');
    }

    /**
     * Peminjam mengajukan pengembalian barang yang sudah disetujui admin.
     */
    public function requestReturn(Request $request, loan $loan): RedirectResponse
    {
        abort_if($loan->user_id !== $request->user()->id, 403);

        $data = $request->validate([
            'catatan_pengembalian' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($loan->status !== 'disetujui') {
            throw ValidationException::withMessages([
                'pengembalian' => 'Pengembalian hanya dapat diajukan untuk peminjaman yang sudah disetujui.',
            ]);
        }

        if ($loan->pengembalian_diajukan_pada) {
            throw ValidationException::withMessages([
                'pengembalian' => 'Pengajuan pengembalian sudah dikirim dan menunggu konfirmasi admin.',
            ]);
        }

        $loan->update([
            'pengembalian_diajukan_pada' => now(),
            'catatan_pengembalian' => $data['catatan_pengembalian'] ?? null,
        ]);

        ActivityLogger::catat('ajukan_pengembalian', 'Peminjam mengajukan pengembalian #'.$loan->id, $loan, [], ['catatan_pengembalian' => $data['catatan_pengembalian'] ?? null], 'berhasil', $request->user(), $request);

        return back()->with('status', 'Pengajuan pengembalian berhasil dikirim. Menunggu konfirmasi admin.');
    }

    /**
     * Peminjam mengajukan perpanjangan tanggal kembali.
     */
    public function requestExtension(Request $request, loan $loan): RedirectResponse
    {
        abort_if($loan->user_id !== $request->user()->id, 403);

        if ($loan->status !== 'disetujui') {
            throw ValidationException::withMessages([
                'perpanjangan' => 'Perpanjangan hanya dapat diajukan untuk peminjaman yang sudah disetujui.',
            ]);
        }

        $batas = $loan->tanggal_kembali_rencana?->format('Y-m-d H:i:s');

        $data = $request->validate([
            'tanggal_kembali_diminta' => ['required', 'date', 'after:'.$batas],
            'alasan_perpanjangan' => ['required', 'string', 'max:500'],
        ], [
            'tanggal_kembali_diminta.required' => 'Tanggal kembali baru wajib diisi.',
            'tanggal_kembali_diminta.after' => 'Tanggal kembali baru harus setelah tanggal kembali rencana saat ini.',
            'alasan_perpanjangan.required' => 'Alasan perpanjangan wajib diisi.',
        ]);

        $loan->update([
            'perpanjangan_diajukan_pada' => now(),
            'tanggal_kembali_diminta' => $data['tanggal_kembali_diminta'],
            'alasan_perpanjangan' => $data['alasan_perpanjangan'],
        ]);

        ActivityLogger::catat('ajukan_perpanjangan', 'Peminjam mengajukan perpanjangan #'.$loan->id, $loan, ['tanggal_kembali_rencana' => $batas], ['tanggal_kembali_diminta' => $data['tanggal_kembali_diminta'], 'alasan' => $data['alasan_perpanjangan']], 'berhasil', $request->user(), $request);

        return back()->with('status', 'Pengajuan perpanjangan berhasil dikirim. Menunggu keputusan admin.');
    }

    /**
     * Mengekspor daftar peminjaman sesuai filter ke CSV atau Excel (SpreadsheetML).
     */
    public function export(Request $request): StreamedResponse
    {
        $format = $request->string('format', 'csv')->toString() === 'excel' ? 'excel' : 'csv';
        $loans = $this->filteredLoans($request)->get();

        ActivityLogger::catat('export_peminjaman', 'Export laporan peminjaman format '.$format, null, [], ['jumlah' => $loans->count(), 'filter' => $request->only(['cari', 'status', 'dari', 'sampai', 'terlambat', 'barang'])], 'berhasil', $request->user(), $request);

        $headers = [
            'ID',
            'Nama Peminjam',
            'Email',
            'No HP',
            'Barang',
            'Tanggal Pinjam',
            'Tanggal Kembali Rencana',
            'Tanggal Kembali Aktual',
            'Status',
            'Keperluan',
            'Catatan Admin',
            'Dibatalkan Pada',
            'Denda',
            'Kondisi Kembali',
            'Catatan Barang',
        ];

        $rows = $loans->map(function (loan $loan) use ($headers) {
            $barang = $loan->details->map(function ($detail) {
                $nama = $detail->item?->nama_barang ?? 'Barang dihapus';
                $kode = $detail->item?->kode_barang ?? '-';

                return "{$nama} ({$kode}) x{$detail->jumlah_pinjam}";
            })->implode('; ');

            $kondisi = $loan->details->map(fn ($detail) => ($detail->item?->nama_barang ?? 'Barang dihapus').': '.($detail->kondisi_kembali ?? '-'))->implode('; ');
            $catatanBarang = $loan->details->filter(fn ($detail) => filled($detail->catatan))
                ->map(fn ($detail) => ($detail->item?->nama_barang ?? 'Barang dihapus').': '.$detail->catatan)
                ->implode('; ');

            return [
                $loan->id,
                $loan->user?->name ?? 'User dihapus',
                $loan->user?->email ?? '-',
                $loan->user?->no_hp ?? '-',
                $barang,
                $loan->tanggal_pinjam?->format('Y-m-d H:i') ?? '-',
                $loan->tanggal_kembali_rencana?->format('Y-m-d H:i') ?? '-',
                $loan->tanggal_kembali_aktual?->format('Y-m-d H:i') ?? '-',
                $loan->status,
                $loan->keperluan,
                $loan->catatan_admin ?? '',
                $loan->dibatalkan_pada?->format('Y-m-d H:i') ?? '-',
                (int) $loan->denda,
                $kondisi,
                $catatanBarang,
            ];
        });

        if ($format === 'excel') {
            $filename = 'peminjaman-rapma-'.now()->format('Ymd-His').'.xls';

            return response()->streamDownload(function () use ($headers, $rows) {
                echo '<?xml version="1.0"?>'."\n";
                echo '<?mso-application progid="Excel.Sheet"?>'."\n";
                echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'."\n";
                echo '<Worksheet ss:Name="Peminjaman"><Table>'."\n";

                foreach (array_merge([$headers], $rows->all()) as $row) {
                    echo '<Row>';
                    foreach ($row as $cell) {
                        $value = htmlspecialchars((string) $cell, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                        echo '<Cell><Data ss:Type="String">'.$value.'</Data></Cell>';
                    }
                    echo '</Row>'."\n";
                }

                echo '</Table></Worksheet></Workbook>';
            }, $filename, [
                'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            ]);
        }

        $filename = 'peminjaman-rapma-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);

            foreach ($rows as $row) {
                fputcsv($out, $row);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Menampilkan halaman laporan peminjaman siap cetak (PDF via print browser).
     */
    public function report(Request $request): View
    {
        $loans = $this->filteredLoans($request)->get();

        ActivityLogger::catat('lihat_laporan_peminjaman', 'Membuka laporan cetak peminjaman', null, [], ['jumlah' => $loans->count()], 'berhasil', $request->user(), $request);

        $topItems = $loans->flatMap->details
            ->groupBy(fn ($detail) => $detail->item?->nama_barang ?? 'Barang dihapus')
            ->map(fn ($details) => $details->sum('jumlah_pinjam'))
            ->sortDesc()
            ->take(5);

        return view('panel.peminjaman.report', [
            'loans' => $loans,
            'total' => $loans->count(),
            'perStatus' => $loans->countBy('status'),
            'totalDenda' => (int) $loans->sum('denda'),
            'jumlahTerlambat' => $loans->filter(fn ($loan) => $loan->isOverdue())->count(),
            'topItems' => $topItems,
            'filters' => $request->only(['cari', 'status', 'dari', 'sampai', 'terlambat', 'barang']),
        ]);
    }

    /**
     * Query dasar peminjaman dengan seluruh filter panel.
     */
    private function filteredLoans(Request $request): Builder
    {
        return loan::with(['user', 'details.item'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('cari'), function ($q) use ($request) {
                $cari = $request->string('cari')->toString();
                $q->whereHas('user', function ($userQuery) use ($cari) {
                    $userQuery->where('name', 'like', '%'.$cari.'%')
                        ->orWhere('email', 'like', '%'.$cari.'%');
                });
            })
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('tanggal_pinjam', '>=', $request->string('dari')->toString()))
            ->when($request->filled('sampai'), fn ($q) => $q->whereDate('tanggal_pinjam', '<=', $request->string('sampai')->toString()))
            ->when($request->filled('terlambat'), function ($q) {
                $q->whereIn('status', ['pending', 'disetujui'])
                    ->where('tanggal_kembali_rencana', '<', now()->startOfDay());
            })
            ->when($request->filled('barang'), function ($q) use ($request) {
                $itemId = $request->integer('barang');
                $q->whereHas('details', fn ($detailQuery) => $detailQuery->where('item_id', $itemId));
            })
            ->latest();
    }

    /**
     * Menyusun pesan WhatsApp berisi daftar barang yang diajukan.
     */
    private function pesanWhatsapp(loan $loan): string
    {
        $user = $loan->user;
        $lines = [
            "Halo Admin Rapma FM, saya {$user->name} ({$user->email}, ".($user->no_hp ?? '-').') mengajukan peminjaman dengan detail berikut:',
        ];

        foreach ($loan->details as $index => $detail) {
            $item = $detail->item;
            $lines[] = ($index + 1).". {$item->nama_barang} ({$item->kode_barang}) x{$detail->jumlah_pinjam}";
        }

        $lines[] = 'Tanggal pinjam: '.$loan->tanggal_pinjam->format('Y-m-d');
        $lines[] = 'Tanggal kembali: '.$loan->tanggal_kembali_rencana->format('Y-m-d');
        $lines[] = 'Keperluan: '.$loan->keperluan;
        $lines[] = 'Status: '.$loan->status;

        return implode("\n", $lines);
    }
}
