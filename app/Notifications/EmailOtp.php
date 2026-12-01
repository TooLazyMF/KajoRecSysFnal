<?php

namespace App\Notifications;

use App\Services\EmailOtpService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Symfony\Component\Mime\Email;

class EmailOtp extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $code,
        private readonly string $subject,
        private readonly string $purpose,
        private readonly ?string $recipientName = null,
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
        return (new MailMessage)
            ->subject($this->subject)
            ->greeting('Hello '.($this->recipientName ?? $notifiable->name))
            ->line($this->purpose)
            ->line('Your one-time code is: '.$this->code)
            ->line('This code expires in '.EmailOtpService::EXPIRATION_MINUTES.' minutes. Do not share it with anyone.')
            ->with(['logoCid' => 'cid:bsubc-logo.png'])
            ->withSymfonyMessage(function (Email $message): void {
                $message->embedFromPath(public_path('images/BSUBC-logo.png'), 'bsubc-logo.png', 'image/png');
            });
    }
}
