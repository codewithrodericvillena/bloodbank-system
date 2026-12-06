<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentReminder extends Notification
{
    public function __construct(public Appointment $appointment) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Reminder: your blood donation is tomorrow'))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line($this->text())
            ->action(__('View my appointments'), route('appointments.index'))
            ->line(__('Please eat well and drink water beforehand. Thank you for donating!'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'appointment_id' => $this->appointment->id,
            'message' => $this->text(),
        ];
    }

    private function text(): string
    {
        $drive = $this->appointment->drive;

        return __('Reminder: your blood donation is tomorrow: :title, :location, :time.', [
            'title' => $drive->title,
            'location' => $drive->location,
            'time' => $drive->timeRange(),
        ]);
    }
}
