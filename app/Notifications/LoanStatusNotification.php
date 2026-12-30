<?php

namespace App\Notifications;

use App\Models\loan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LoanStatusNotification extends Notification
{
    use Queueable;

    public function __construct(public loan $loan, public ?string $catatan = null) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        $label = match ($this->loan->status) {
            'disetujui' => 'disetujui',
            'selesai' => 'selesai',
            'ditolak' => 'ditolak',
            'dibatalkan' => 'dibatalkan',
            default => 'menunggu persetujuan',
        };

        $pesan = "Pengajuan peminjaman #{$this->loan->id} telah {$label}.";
        if ($this->catatan) {
            $pesan .= ' Catatan: '.$this->catatan;
        }

        return [
            'judul' => 'Status Peminjaman Diperbarui',
            'pesan' => $pesan,
            'loan_id' => $this->loan->id,
            'status' => $this->loan->status,
            'url' => route('profil.peminjaman.show', $this->loan->id),
            'tipe' => 'status',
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
            ->line('Terima kasih telah menggunakan layanan peminjaman alat Rapma FM.');
    }
}
