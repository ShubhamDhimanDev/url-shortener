<?php

namespace App\Notifications\Contact;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Carries a message from the public contact form to the site's contact address.
 */
class ContactMessageNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string  $name,
        public readonly string  $email,
        public readonly string  $topic,
        public readonly string  $message,
        public readonly ?string $link = null,
    ) {
        $this->onQueue('notifications');
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // A plain text view: the visitor's words must not be read as Markdown or HTML.
        return (new MailMessage)
            ->subject(config('app.name') . " contact form: {$this->topic}")
            ->replyTo($this->email, $this->name)
            ->text('mail.contact-message', [
                'name'  => $this->name,
                'email' => $this->email,
                'topic' => $this->topic,
                'link'  => $this->link,
                'body'  => $this->message,
            ]);
    }
}
