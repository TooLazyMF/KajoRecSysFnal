<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentNotAccepted;
use App\Notifications\OverdueAppointmentReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NotifyOverdueAppointments extends Command
{
    protected $signature = 'appointments:notify-overdue';

    protected $description = 'Notify participants about appointments that passed their scheduled time';

    public function handle(): int
    {
        $counselors = User::query()
            ->where('role', 'guidance_counselor')
            ->where('is_active', true)
            ->get();

        Appointment::query()
            ->where('status', 'pending')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($appointments) use ($counselors): void {
                foreach ($appointments as $candidate) {
                    DB::transaction(function () use ($candidate, $counselors): void {
                        $lockedAppointment = Appointment::query()
                            ->whereKey($candidate->id)
                            ->lockForUpdate()
                            ->first();

                        if (
                            ! $lockedAppointment
                            || $lockedAppointment->status !== 'pending'
                            || ! $lockedAppointment->scheduled_at?->isPast()
                        ) {
                            return;
                        }

                        $lockedAppointment->update(['status' => 'expired']);
                        $lockedAppointment->load('requester');

                        if (! $lockedAppointment->requester) {
                            return;
                        }

                        $recipients = $counselors
                            ->prepend($lockedAppointment->requester)
                            ->unique('id');

                        foreach ($recipients as $recipient) {
                            $notification = new AppointmentNotAccepted(
                                (int) $lockedAppointment->id,
                                (int) $recipient->id,
                                $recipient->role,
                                $lockedAppointment->requester->name,
                                $lockedAppointment->scheduled_at->format('M j, Y g:i A'),
                            );

                            if (! $recipient->notifications()->whereKey($notification->id)->exists()) {
                                $recipient->notify($notification);
                            }
                        }
                    });
                }
            });

        if ($counselors->isEmpty()) {
            return self::SUCCESS;
        }

        Appointment::query()
            ->with('requester')
            ->where('status', 'accepted')
            ->where('scheduled_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($appointments) use ($counselors): void {
                foreach ($appointments as $appointment) {
                    foreach ($counselors as $counselor) {
                        $notification = new OverdueAppointmentReminder(
                            (int) $appointment->id,
                            (int) $counselor->id,
                            $appointment->requester?->name ?? 'the client',
                            $appointment->scheduled_at->format('M j, Y g:i A'),
                        );

                        if (! $counselor->notifications()->whereKey($notification->id)->exists()) {
                            $counselor->notify($notification);
                        }
                    }
                }
            });

        return self::SUCCESS;
    }
}
