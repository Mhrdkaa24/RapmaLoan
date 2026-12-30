<?php

namespace App\Notifications;

use App\Models\loan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LoanOverdueNotification extends Notification
{
    use Queueable;

    public function __construct(public loan $loan) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        $hari = $this->loan->overdueDays();
        $rencana = $this->loan->tanggal_kembali_rencana?->format('d M Y') ?? '-';

        return [
            'judul' => 'Pengingat Pengembalian Alat',
            'pesan' => "Peminjaman #{$this->loan->id} terlambat {$hari} hari (jatuh tempo {$rencana}). Segera kembalikan alat ke admin Rapma FM.",
            'loan_id' => $this->loan->id,
            'status' => $this->loan->status,
            'url' => route('profil.peminjaman.show', $this->loan->id),
            'tipe' => 'terlambat',
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);

        return (new MailMessage)
            ->subject($data['judul'].' - Rapma FM')
            ->greeting('Halo '.($notifiable->name ?? 'Peminjam').',')
            ->line($data['pesan'])
            ->action('Lihat Detail Peminjaman', $data['url'])
            ->line('Mohon segera menghubungi admin Rapma FM untuk proses pengembalian.');
    }
}
