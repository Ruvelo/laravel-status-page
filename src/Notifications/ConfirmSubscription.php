<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Ruvelo\StatusPage\Models\Subscriber;
use Ruvelo\StatusPage\StatusPage;

/**
 * The "confirm your subscription" email. Queued like the status updates,
 * so a slow mailer doesn't hold up the sign-up form; with the `sync`
 * queue it's still sent at once.
 */
class ConfirmSubscription extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(Subscriber $notifiable): MailMessage
    {
        $name = StatusPage::name();

        return (new MailMessage)
            ->subject(__('status-page::status.mail.confirm_subject', ['name' => $name]))
            ->line(__('status-page::status.mail.confirm_intro', ['name' => $name]))
            ->action(__('status-page::status.mail.confirm_action'), $notifiable->confirmUrl())
            ->line(__('status-page::status.mail.confirm_ignore'));
    }
}
