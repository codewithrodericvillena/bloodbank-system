<?php

namespace App\Notifications;

use App\Models\BloodRequest;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UrgentBloodRequest extends Notification
{
    public function __construct(public BloodRequest $bloodRequest) {}

    /**
     * Where this notification goes: the donor's message centre and their inbox.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Same privacy rule as toArray(): no patient or hospital details in the email.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__(':urgency: :type blood needed', [
                'urgency' => ucfirst($this->bloodRequest->urgency),
                'type' => $this->bloodRequest->requested_blood_type,
            ]))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line($this->toArray($notifiable)['message'])
            ->action(__('Book a donation'), route('appointments.index'))
            ->line(__('Thank you for being a donor.'));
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
