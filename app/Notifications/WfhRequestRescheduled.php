<?php

namespace App\Notifications;

use App\Models\WfhRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class WfhRequestRescheduled extends Notification
{
    use Queueable;

    public function __construct(public WfhRequest $wfhRequest, public string $previousDate, public string $reason) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'wfh_request_rescheduled',
            'title' => 'Your WFH day was changed',
            'message' => sprintf('An administrator moved your WFH day from %s to %s. %s', $this->previousDate, $this->wfhRequest->date_from->format('M j, Y'), $this->reason),
            'url' => route('wfh.requests.show', $this->wfhRequest),
            'wfh_request_id' => $this->wfhRequest->id,
        ];
    }
}
