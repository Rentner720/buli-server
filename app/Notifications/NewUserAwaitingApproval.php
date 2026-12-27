<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewUserAwaitingApproval extends Notification
{
    use Queueable;

    public function __construct(
        public User $user
    ) {
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Neuer Benutzer wartet auf Freischaltung')
            ->greeting('Hallo ' . $notifiable->name . '!')
            ->line('Ein neuer Benutzer hat sich bei Bundesliga Tipps registriert.')
            ->line('Name: ' . $this->user->name)
            ->line('E-Mail: ' . $this->user->email)
            ->line('Der Benutzer wartet noch auf deine Freischaltung.')
            ->action(
                'Benutzer prüfen',
                route('admin')
            )
            ->line('Du musst als Administrator eingeloggt sein, um den Benutzer freizuschalten.');
    }
}