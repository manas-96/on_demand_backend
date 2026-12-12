<?php

namespace App\Notifications;

use App\Enums\PayoutStatus;
use App\Models\Payout;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * An admin marked the provider's payout as paid, or rejected it.
 */
class PayoutProcessedNotification extends Notification
{
    public function __construct(public Payout $payout) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $amount = '$'.number_format((float) $this->payout->amount, 2);
        $mail = (new MailMessage)->greeting('Hello '.$notifiable->name.',');

        if ($this->payout->status === PayoutStatus::Paid) {
            return $mail
                ->subject("Grab A Hand - Payout of {$amount} sent")
                ->line("Your payout of {$amount} was sent by {$this->payout->method->label()} on {$this->payout->paid_on?->format('M j, Y')}.")
                ->line('Reference: '.($this->payout->reference ?: '—'))
                ->line('Depending on your bank or payment service, it can take a few business days to arrive.');
        }

        return $mail
            ->subject("Grab A Hand - Payout of {$amount} could not be sent")
            ->line("Your payout request of {$amount} was not sent: {$this->payout->rejection_reason}")
            ->line('The amount is back in your available balance. Check your payout details, then request again.');
    }
}
