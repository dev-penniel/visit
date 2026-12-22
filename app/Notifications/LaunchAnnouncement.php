<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LaunchAnnouncement extends Notification
{
    use Queueable;

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $appName = config('app.name', 'BookStay');

        return (new MailMessage)
            ->subject('We are live! '.$appName.' has officially launched')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('The wait is over — '.$appName.' is officially live.')
            ->line('Thank you for signing up for launch updates. Visit us now and use the "Forgot your password?" link on the sign-in page to set your password, then start exploring handpicked stays and travel deals.')
            ->action('Sign in to '.$appName, route('login'))
            ->line('We look forward to helping you plan your next stay.');
    }
}
