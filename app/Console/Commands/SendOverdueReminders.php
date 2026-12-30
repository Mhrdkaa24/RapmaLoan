<?php

namespace App\Console\Commands;

use App\Models\loan;
use App\Services\LoanService;
use Illuminate\Console\Command;

class SendOverdueReminders extends Command
{
    protected $signature = 'loans:send-overdue-reminders';

    protected $description = 'Mengirim notifikasi pengingat untuk peminjaman yang terlambat';

    public function handle(LoanService $service): int
    {
        $hariIni = now()->startOfDay();

        $loans = loan::with('user')
            ->whereIn('status', ['pending', 'disetujui'])
            ->where('tanggal_kembali_rencana', '<', $hariIni)
            ->where(function ($query) use ($hariIni) {
                $query->whereNull('overdue_reminded_at')
                    ->orWhere('overdue_reminded_at', '<', $hariIni);
            })
            ->get();

        foreach ($loans as $loan) {
            $loan->update(['overdue_reminded_at' => now()]);
            $service->kirimPengingatTerlambat($loan);
        }

        $this->info("{$loans->count()} pengingat keterlambatan telah dikirim.");

        return self::SUCCESS;
    }
}
