<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Ruvelo\StatusPage\Models\Subscriber;
use Ruvelo\StatusPage\StatusPage;

/**
 * The "confirm your subscription" email. Sent at once, not queued, so
 * the link arrives while the person is still looking for it.
 */
class ConfirmSubscription extends Notification
{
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
