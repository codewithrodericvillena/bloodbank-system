<?php

namespace App\Notifications;

use App\Models\BloodRequest;
use Illuminate\Notifications\Notification;

class UrgentBloodRequest extends Notification
{
    public function __construct(public BloodRequest $bloodRequest) {}

    /**
     * Where this notification goes. Email is added once mail is set up.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * What is stored for the donor. The patient note is deliberately NOT included:
     * donors must never see patient or hospital details.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'blood_request_id' => $this->bloodRequest->id,
            'requested_blood_type' => $this->bloodRequest->requested_blood_type,
            'units_needed' => $this->bloodRequest->units_needed,
            'urgency' => $this->bloodRequest->urgency,
            'message' => __(':urgency: :type blood is needed (:units). Can you donate?', [
                'urgency' => ucfirst($this->bloodRequest->urgency),
                'type' => $this->bloodRequest->requested_blood_type,
                'units' => trans_choice(':count unit|:count units', $this->bloodRequest->units_needed),
            ]),
        ];
    }
}
