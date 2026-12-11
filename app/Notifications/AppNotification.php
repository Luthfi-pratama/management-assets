<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array{title: string, body: string, url?: string|null, icon?: string|null, variant?: string}  $payload
     */
    public function __construct(
        public string $type,
        public array $payload
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if (
            method_exists($notifiable, 'wantsEmailNotification')
            && $notifiable->wantsEmailNotification($this->type)
            && ! empty($notifiable->email)
        ) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('[SIM-Aset RSUD] '.($this->payload['title'] ?? 'Notifikasi'))
            ->greeting('Halo '.($notifiable->name ?? 'Pengguna').',')
            ->line($this->payload['body'] ?? '');

        if (! empty($this->payload['url'])) {
            $mail->action('Lihat Detail', url((string) $this->payload['url']));
        }

        return $mail->salutation('Hormat kami, SIM-Aset RSUD');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->type,
            'title' => $this->payload['title'] ?? '',
            'body' => $this->payload['body'] ?? '',
            'url' => $this->payload['url'] ?? null,
            'icon' => $this->payload['icon'] ?? 'bell',
            'variant' => $this->payload['variant'] ?? 'info',
        ];
    }
}
