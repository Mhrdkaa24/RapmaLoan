<?php

namespace App\Console\Commands;

use App\Models\Item;
use App\Models\loan;
use App\Services\LoanService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpirePendingLoans extends Command
{
    protected $signature = 'loans:expire-pending {--days= : Umur maksimal pengajuan pending dalam hari}';

    protected $description = 'Membatalkan otomatis pengajuan peminjaman pending yang kedaluwarsa dan mengembalikan stok';

    public function handle(LoanService $service): int
    {
        $days = (int) ($this->option('days') ?? config('rapma.pending_expired_days', 3));
        $cutoff = now()->subDays($days);
        $hariIni = now()->startOfDay();

        $ids = loan::where('status', 'pending')
            ->where(function ($query) use ($cutoff, $hariIni) {
                $query->where('created_at', '<=', $cutoff)
                    ->orWhere('tanggal_pinjam', '<', $hariIni);
            })
            ->pluck('id');

        $diproses = 0;

        foreach ($ids as $id) {
            DB::transaction(function () use ($id, $service, &$diproses) {
                $loan = loan::whereKey($id)->lockForUpdate()->first();

                if (! $loan || $loan->status !== 'pending') {
                    return;
                }

                $loan->load('details');

                foreach ($loan->details as $detail) {
                    $item = Item::whereKey($detail->item_id)->lockForUpdate()->first();

                    if ($item) {
                        $sebelum = $item->stok_tersedia;
                        $item->stok_tersedia = min($item->stok_total, $sebelum + $detail->jumlah_pinjam);
                        $item->save();

                        $service->catatMutasiStok(
                            $item,
                            'masuk',
                            $sebelum,
                            $item->stok_tersedia,
                            null,
                            $loan->id,
                            'Pengajuan pending kedaluwarsa'
                        );
                    }
                }

                $loan->update([
                    'status' => 'dibatalkan',
                    'dibatalkan_pada' => now(),
                ]);

                $service->catatStatus($loan, 'pending', 'dibatalkan', null, 'Kedaluwarsa otomatis karena tidak diproses.');
                $service->kirimNotifikasiStatus($loan, 'Pengajuan dibatalkan otomatis karena melewati batas waktu pemrosesan.');
                $diproses++;
            });
        }

        $this->info("{$diproses} pengajuan pending kedaluwarsa telah dibatalkan.");

        return self::SUCCESS;
    }
}
