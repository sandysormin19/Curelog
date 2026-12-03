<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CareReminder extends Notification
{
    public const DOSE = 'dose';
    public const MISSED = 'missed';
    public const STOCK = 'stock';

    /**
     * @param  string  $path  Alamat relatif halaman tujuan, misalnya "/medications".
     * @param  string|null  $category  Jenis pengingat yang emailnya bisa dimatikan pengguna.
     */
    public function __construct(
        public string $title,
        public string $body,
        public string $path,
        public ?string $category = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        if ($this->category && ! $notifiable->wantsEmail($this->category)) {
            return ['database'];
        }

        // Database lebih dulu, agar notifikasi web tetap tersimpan saat email gagal.
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title.' - Cure Log')
            ->greeting('Halo, '.$notifiable->name)
            ->line($this->body)
            ->action('Buka Cure Log', url($this->path))
            ->salutation('Salam, Cure Log');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'path' => $this->path,
        ];
    }
}
