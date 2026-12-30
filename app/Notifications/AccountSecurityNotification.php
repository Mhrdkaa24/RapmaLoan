<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountSecurityNotification extends Notification
{
    use Queueable;

    /**
     * @param array<int, string> $detail
     */
    public function __construct(
        public string $judul,
        public string $pesan,
        public array $detail = [],
        public ?string $url = null,
        public ?string $aksi = null
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->judul.' - Rapma FM')
            ->greeting('Halo, '.$notifiable->name.'!')
            ->line($this->pesan);

        foreach ($this->detail as $line) {
            $mail->line($line);
        }

        if ($this->url) {
            $mail->action($this->aksi ?? 'Buka Rapma FM', $this->url);
        }

        return $mail->line('Jika Anda tidak merasa melakukan perubahan ini, segera hubungi admin Rapma FM.')
            ->salutation('Salam, Tim Rapma FM');
    }
}
