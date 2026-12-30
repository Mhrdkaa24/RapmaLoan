<?php

namespace App\Services;

use App\Models\Item;
use App\Models\loan;
use App\Models\LoanStatusHistory;
use App\Models\StockMovement;
use App\Notifications\LoanOverdueNotification;
use App\Notifications\LoanStatusNotification;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class LoanService
{
    /**
     * Mencatat perubahan status peminjaman ke riwayat/audit trail.
     */
    public function catatStatus(loan $loan, ?string $dari, string $ke, ?int $userId, ?string $catatan = null): void
    {
        LoanStatusHistory::create([
            'loan_id' => $loan->id,
            'user_id' => $userId,
            'status_dari' => $dari,
            'status_ke' => $ke,
            'catatan' => $catatan,
        ]);
    }

    /**
     * Mencatat mutasi (riwayat) stok barang untuk keperluan audit dan stock opname.
     */
    public function catatMutasiStok(
        Item $item,
        string $tipe,
        int $stokSebelum,
        int $stokSesudah,
        ?int $userId = null,
        ?int $loanId = null,
        ?string $keterangan = null
    ): void {
        if ($stokSebelum === $stokSesudah) {
            return;
        }

        StockMovement::create([
            'item_id' => $item->id,
            'user_id' => $userId,
            'loan_id' => $loanId,
            'tipe' => $tipe,
            'stok_sebelum' => $stokSebelum,
            'stok_sesudah' => $stokSesudah,
            'jumlah' => $stokSesudah - $stokSebelum,
            'keterangan' => $keterangan,
        ]);
    }

    /**
     * Menghitung denda keterlambatan berdasarkan selisih hari kalender.
     */
    public function hitungDenda(loan $loan, CarbonInterface|string|null $actual = null): int
    {
        if (! $loan->tanggal_kembali_rencana) {
            return 0;
        }

        $tanggalAktual = $actual ? Carbon::parse($actual) : ($loan->tanggal_kembali_aktual ?? now());
        $hariTerlambat = (int) $loan->tanggal_kembali_rencana->copy()->startOfDay()
            ->diffInDays($tanggalAktual->copy()->startOfDay(), false);

        if ($hariTerlambat <= 0) {
            return 0;
        }

        return $hariTerlambat * (int) config('rapma.denda_per_hari', 5000);
    }

    /**
     * Mengirim notifikasi perubahan status ke peminjam.
     */
    public function kirimNotifikasiStatus(loan $loan, ?string $catatan = null): void
    {
        $loan->loadMissing('user');

        if ($loan->user) {
            $loan->user->notify(new LoanStatusNotification($loan, $catatan));
        }
    }

    /**
     * Mengirim pengingat keterlambatan ke peminjam.
     */
    public function kirimPengingatTerlambat(loan $loan): void
    {
        $loan->loadMissing('user');

        if ($loan->user) {
            $loan->user->notify(new LoanOverdueNotification($loan));
        }
    }
}
