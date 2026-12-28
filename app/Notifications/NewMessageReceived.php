<?php

namespace App\Notifications;

use App\Models\Message;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewMessageReceived extends Notification
{
    public function __construct(public Message $message)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = $this->message->loadMissing(['sender', 'conversation.listing']);
        $sender = $message->sender->display_name;
        $listing = $message->conversation->listing;

        // The message text is deliberately not included, so nobody can
        // put links or fake payment instructions into an email sent from our address.
        return (new MailMessage)
            ->subject("New message from {$sender}")
            ->greeting("Hi {$notifiable->display_name},")
            ->line("{$sender} sent you a message about \"{$listing->title}\".")
            ->action('Read and reply', route('conversations.show', $message->conversation))
            ->line('Never send money or share card or bank details outside the platform.');
    }
}