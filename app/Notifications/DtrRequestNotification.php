<?php

namespace App\Notifications;

use App\Enums\DtrRequestStatus;
use App\Models\DtrRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * An in-app (database) notification about a DTR request: reviewers hear
 * that one was filed; the employee hears the decision.
 */
class DtrRequestNotification extends Notification
{
    use Queueable;

    public function __construct(
        public DtrRequest $dtrRequest,
        public DtrRequestStatus $status,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{message: string, url: string, dtr_request_id: int, status: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->message(),
            'url' => route('attendance.requests.show', $this->dtrRequest, absolute: false),
            'dtr_request_id' => $this->dtrRequest->id,
            'status' => $this->status->value,
        ];
    }

    private function message(): string
    {
        $date = $this->dtrRequest->work_date->format('M j, Y');

        return match ($this->status) {
            DtrRequestStatus::Pending => __(':name requested a DTR correction for :date.', [
                'name' => $this->dtrRequest->employee->full_name,
                'date' => $date,
            ]),
            DtrRequestStatus::Approved => __('Your DTR correction request for :date was approved.', ['date' => $date]),
            DtrRequestStatus::Rejected => __('Your DTR correction request for :date was not approved.', ['date' => $date]),
            DtrRequestStatus::Cancelled => __('A DTR correction request for :date was withdrawn.', ['date' => $date]),
        };
    }
}
