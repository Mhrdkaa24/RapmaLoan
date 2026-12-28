<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\loan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoanController extends Controller
{
    /**
     * Menampilkan form pengajuan peminjaman untuk satu barang.
     */
    public function create(int $id): View
    {
        $item = Item::with('category')->findOrFail($id);
        abort_if($item->stok_tersedia < 1, 404);

        return view('pinjam', ['a' => $item]);
    }

    /**
     * Menyimpan pengajuan peminjaman lalu mengarahkan ke WhatsApp admin.
     */
    public function store(Request $request, int $id): RedirectResponse
    {
        $item = Item::findOrFail($id);
        $user = $request->user();

        $data = $request->validate([
            'mulai' => ['required', 'date', 'after_or_equal:today'],
            'selesai' => ['required', 'date', 'after_or_equal:mulai'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:'.$item->stok_tersedia],
            'keperluan' => ['required', 'string', 'max:500'],
        ], [
            'mulai.required' => 'Tanggal pinjam wajib diisi.',
            'mulai.after_or_equal' => 'Tanggal pinjam tidak boleh sebelum hari ini.',
            'selesai.required' => 'Tanggal kembali wajib diisi.',
            'selesai.after_or_equal' => 'Tanggal kembali tidak boleh sebelum tanggal pinjam.',
            'jumlah.required' => 'Jumlah wajib diisi.',
            'jumlah.max' => 'Jumlah melebihi stok yang tersedia.',
            'keperluan.required' => 'Keperluan wajib diisi.',
        ]);

        $loan = DB::transaction(function () use ($item, $user, $data) {
            $item = Item::whereKey($item->id)->lockForUpdate()->firstOrFail();

            if ($data['jumlah'] > $item->stok_tersedia) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Stok barang tidak mencukupi.',
                ]);
            }

            $loan = loan::create([
                'user_id' => $user->id,
                'tanggal_pinjam' => $data['mulai'],
                'tanggal_kembali_rencana' => $data['selesai'],
                'status' => 'pending',
                'keperluan' => $data['keperluan'],
            ]);

            $loan->details()->create([
                'item_id' => $item->id,
                'jumlah_pinjam' => $data['jumlah'],
                'kondisi_awal' => $item->kondisi,
            ]);

            // Stok dikurangi karena pengajuan berstatus pending (dipesan).
            $item->decrement('stok_tersedia', $data['jumlah']);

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
            'data' => $loan->load(['user', 'details.item']),
        ]);
    }

    /**
     * Memperbarui status/catatan peminjaman dan menyesuaikan stok barang.
     */
    public function update(Request $request, loan $loan): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'required', Rule::in(['pending', 'disetujui', 'selesai', 'ditolak'])],
            'catatan_admin' => ['sometimes', 'nullable', 'string'],
            'tanggal_kembali_aktual' => ['sometimes', 'nullable', 'date'],
        ], [
            'status.in' => 'Status harus salah satu dari: pending, disetujui, selesai, ditolak.',
        ]);

        DB::transaction(function () use ($loan, &$data) {
            $loan = loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();
            $loan->load('details');

            $oldStatus = $loan->status;
            $newStatus = $data['status'] ?? $oldStatus;

            $oldMenahanStok = in_array($oldStatus, ['pending', 'disetujui'], true);
            $newMenahanStok = in_array($newStatus, ['pending', 'disetujui'], true);

            if ($oldMenahanStok && ! $newMenahanStok) {
                foreach ($loan->details as $detail) {
                    $item = Item::whereKey($detail->item_id)->lockForUpdate()->first();
                    if ($item) {
                        $item->stok_tersedia = min($item->stok_total, $item->stok_tersedia + $detail->jumlah_pinjam);
                        $item->save();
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
                    $item->decrement('stok_tersedia', $jumlah);
                }
            }

            if ($newStatus === 'selesai'
                && ! array_key_exists('tanggal_kembali_aktual', $data)
                && ! $loan->tanggal_kembali_aktual) {
                $data['tanggal_kembali_aktual'] = now();
            }

            $loan->update($data);
        });

        return response()->json([
            'message' => 'Peminjaman berhasil diperbarui.',
            'data' => $loan->fresh()->load(['user', 'details.item']),
        ]);
    }

    /**
     * Menghapus peminjaman dan mengembalikan stok bila masih ditahan.
     */
    public function destroy(loan $loan): JsonResponse
    {
        DB::transaction(function () use ($loan) {
            $loan = loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();
            $loan->load('details');

            if (in_array($loan->status, ['pending', 'disetujui'], true)) {
                foreach ($loan->details as $detail) {
                    $item = Item::whereKey($detail->item_id)->lockForUpdate()->first();
                    if ($item) {
                        $item->stok_tersedia = min($item->stok_total, $item->stok_tersedia + $detail->jumlah_pinjam);
                        $item->save();
                    }
                }
            }

            $loan->delete();
        });

        return response()->json([
            'message' => 'Peminjaman berhasil dihapus.',
        ]);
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
