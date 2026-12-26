<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Ruvelo\StatusPage\Models\Incident;
use Ruvelo\StatusPage\Models\IncidentUpdate;
use Ruvelo\StatusPage\Models\Maintenance;
use Ruvelo\StatusPage\Models\Subscriber;
use Ruvelo\StatusPage\StatusPage;

/**
 * What subscribers get: a new incident, an update to one, or planned
 * maintenance. Queued, one per subscriber, in their language.
 */
class StatusUpdate extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly ?Incident $incident = null,
        public readonly ?IncidentUpdate $update = null,
        public readonly ?Maintenance $maintenance = null,
    ) {}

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
        $mail = new MailMessage;

        if ($this->incident !== null && $this->update !== null) {
            $mail->subject("[{$name}] ".$this->update->state->label().': '.$this->incident->title)
                ->greeting($this->incident->title)
                ->line('**'.$this->update->state->label().'** · '.$this->update->created_at->setTimezone(StatusPage::timezone())->translatedFormat('j M Y, H:i T'))
                ->line($this->update->body);

            $components = $this->incident->components()->where(StatusPage::table('components').'.visible', true)->pluck('name')->all();
            if ($components !== []) {
                $mail->line(__('status-page::status.affects', ['components' => implode(', ', $components)]));
            }

            $mail->action(__('status-page::status.mail.view_incident'), $this->incident->url());
        } elseif ($this->maintenance !== null) {
            $tz = StatusPage::timezone();
            $mail->subject("[{$name}] ".__('status-page::status.mail.maintenance_subject', ['title' => $this->maintenance->title]))
                ->greeting($this->maintenance->title)
                ->line(__('status-page::status.maintenance_window', [
                    'start' => $this->maintenance->starts_at->setTimezone($tz)->translatedFormat('j M Y, H:i'),
                    'end' => $this->maintenance->ends_at->setTimezone($tz)->translatedFormat('j M Y, H:i T'),
                ]));

            if (filled($this->maintenance->body)) {
                $mail->line((string) $this->maintenance->body);
            }

            $mail->action(__('status-page::status.mail.view_maintenance'), $this->maintenance->url());
        }

        return $mail->line(__('status-page::status.mail.footer', ['name' => $name]))
            ->line('['.__('status-page::status.mail.unsubscribe').']('.$notifiable->unsubscribeUrl().')');
    }
}
