<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentCancelledNotification extends Notification
{
    public function __construct(
        public Appointment $appointment,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $slot = $this->appointment->slot;

        return (new MailMessage)
            ->subject('Запись на приём отменена')
            ->greeting('Здравствуйте, '.$notifiable->name.'!')
            ->line('Ваша запись отменена.')
            ->line('Врач: '.$slot->doctor->name)
            ->line('Дата и время отменённого приёма: '.$slot->starts_at
                ->setTimezone('Europe/Saratov')
                ->format('d.m.Y H:i'))
            ->action('Выбрать другое время', route('doctors.schedule', [
                'doctor' => $slot->doctor_id,
            ]))
            ->salutation(' ');
    }
}
