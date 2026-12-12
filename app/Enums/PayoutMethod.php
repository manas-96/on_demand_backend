<?php

namespace App\Enums;

/**
 * How a provider wants to be paid. The admin sends the money this way, outside the app.
 */
enum PayoutMethod: string
{
    case BankAccount = 'bank_account';
    case Paypal = 'paypal';
    case Zelle = 'zelle';

    public function label(): string
    {
        return match ($this) {
            self::BankAccount => 'Bank account',
            self::Paypal => 'PayPal',
            self::Zelle => 'Zelle',
        };
    }

    /**
     * The detail fields this method needs, with their labels.
     *
     * @return array<string, string>
     */
    public function fields(): array
    {
        return match ($this) {
            self::BankAccount => [
                'account_holder' => 'Account holder name',
                'bank_name' => 'Bank name',
                'routing_number' => 'Routing number',
                'account_number' => 'Account number',
            ],
            self::Paypal => ['email' => 'PayPal email'],
            self::Zelle => ['account_holder' => 'Name on Zelle', 'email_or_phone' => 'Zelle email or phone'],
        };
    }
}
