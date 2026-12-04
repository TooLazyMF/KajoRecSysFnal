<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AppointmentNotAccepted extends Notification
{
    use Queueable;

    public function __construct(
        private readonly int $appointmentId,
        int $recipientId,
        private readonly string $recipientRole,
        private readonly string $studentName,
        private readonly string $scheduledAt,
    ) {
        $hash = substr(hash('sha256', "appointment-not-accepted:{$appointmentId}:{$recipientId}"), 0, 32);
        $hash[12] = '5';
        $hash[16] = '8';
        $this->id = implode('-', [
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            substr($hash, 12, 4),
            substr($hash, 16, 4),
            substr($hash, 20, 12),
        ]);
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{title: string, message: string, url: string, action_type: string, appointment_id: int}
     */
    public function toDatabase(object $notifiable): array
    {
        $message = $this->recipientRole === 'guidance_counselor'
            ? "The appointment request from {$this->studentName} for {$this->scheduledAt} passed without being accepted. Re-appoint it or mark this notification as read."
            : "Your appointment for {$this->scheduledAt} passed without being accepted by a counselor. You can re-appoint or delete this request.";

        return [
            'title' => 'Counselor failed to accept the appointment',
            'message' => $message,
            'url' => route('appointments.index').'#appointment-'.$this->appointmentId,
            'action_type' => 'appointment_not_accepted',
            'appointment_id' => $this->appointmentId,
        ];
    }
}
