<?php

namespace App\Notifications;

use App\Enums\PayoutMethod;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Security notice: the provider's payout details changed, so payouts are held for a while.
 */
class PayoutDetailsChangedNotification extends Notification
{
    public function __construct(public PayoutMethod $method, public int $holdHours) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Grab A Hand - Your payout details were changed')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('The payout details on your Grab A Hand provider account were just changed to: '.$this->method->label().'.')
            ->line("For your security, payout requests are paused for {$this->holdHours} hours.")
            ->line('If you did not make this change, change your password and contact Grab A Hand support right away.');
    }
}
