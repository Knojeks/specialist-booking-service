<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentBookedNotification extends Notification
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
            ->subject('Вы записаны на приём')
            ->greeting('Здравствуйте, '.$notifiable->name.'!')
            ->line('Врач: '.$slot->doctor->name)
            ->line('Дата и время: '.$slot->starts_at
                ->setTimezone('Europe/Saratov')
                ->format('d.m.Y H:i'))
            ->line('Длительность приёма — 30 минут.')
            ->action('Личный кабинет', route('dashboard'))
            ->salutation(' ');
    }
}
