<?php

namespace App\Console\Commands;

use App\Models\TeacherAccountRequest;
use App\Models\User;
use App\Notifications\WorkflowActivity;
use Illuminate\Console\Command;

class NotifyPendingAccountRequests extends Command
{
    protected $signature = 'account-requests:notify-pending';

    protected $description = 'Remind counselors about account requests that are still pending';

    public function handle(): int
    {
        $counselors = User::query()
            ->where('role', 'guidance_counselor')
            ->where('is_active', true)
            ->get();
        $pendingRequests = TeacherAccountRequest::query()
            ->where('status', TeacherAccountRequest::PENDING)
            ->latest('id')
            ->get();

        foreach ($counselors as $counselor) {
            foreach ($pendingRequests as $accountRequest) {
                $latestNotification = $counselor->notifications()
                    ->latest('created_at')
                    ->get()
                    ->first(function ($notification) use ($accountRequest): bool {
                        $data = $notification->data ?? [];

                        return ($data['activity_type'] ?? null) === 'account-request'
                            && (int) ($data['activity_id'] ?? 0) === (int) $accountRequest->id;
                    });

                if ($latestNotification !== null
                    && ($latestNotification->read_at === null
                        || $latestNotification->created_at?->gt(now()->subDay()))) {
                    continue;
                }

                $counselor->notify(new WorkflowActivity(
                    'Account request still pending',
                    $accountRequest->name.' still has a pending account request. Review the ID photo and approve or decline the request.',
                    route('admin.users.index').'#teacher-account-request-'.$accountRequest->id,
                    'account-request',
                    $accountRequest->id,
                ));
            }
        }

        return self::SUCCESS;
    }
}
