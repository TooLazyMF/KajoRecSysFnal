<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TeacherAccountRequestDecision extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $accountName,
        private readonly bool $approved,
        private readonly ?string $decisionMessage = null,
        private readonly ?string $accountRole = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject($this->approved ? 'Your KajoRec account request is approved' : 'Update on your KajoRec account request')
            ->greeting('Hello '.$this->accountName);

        if ($this->approved) {
            return $message
                ->line('Your account request has been approved as a '.($this->accountRole ?? 'KajoRec').' account.')
                ->line('Sign in with the email address and password you registered with, then verify your email with the code we sent before using the app.');
        }

        $message->line('Your account request was declined by the guidance counselor.');

        if ($this->decisionMessage !== null) {
            $message->line('Counselor’s note: '.$this->decisionMessage);
        }

        return $message
            ->line('You may submit a corrected request with an updated school ID photo.')
            ->action('Submit another request', route('home', ['panel' => 'register']));
    }
}
