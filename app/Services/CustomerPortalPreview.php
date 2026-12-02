<?php

namespace App\Services;

/**
 * Sample data for the customer web portal views while they are design-only.
 *
 * Each method returns the exact variables a page expects, so a future controller
 * can replace a method one-for-one with real models. Delete this class once every
 * customer page is backed by a controller.
 */
class CustomerPortalPreview
{
    /**
     * @return array<string, mixed>
     */
    public static function chat(string $reference): array
    {
        return [
            'booking' => [
                'reference' => $reference, 'title' => 'Leak repair', 'category' => 'Plumbing',
                'status' => ['Quote to approve', 'amber'], 'when' => 'Wed, Dec 3 · 12–4 PM', 'where' => '24 Maple Avenue, Apt 3B',
                'pro' => ['initials' => 'MR', 'name' => 'Marcus R.', 'first_name' => 'Marcus', 'online' => true, 'phone' => '+15550102099'],
            ],
            'messages' => [
                ['mine' => false, 'text' => 'Hi Jordan, I’m on my way. Should be there in about 15 minutes.', 'time' => '12:22 PM'],
                ['mine' => true, 'text' => 'Great, thanks! Parking is on the street, buzz 3B when you arrive.', 'time' => '12:24 PM'],
                ['mine' => false, 'text' => 'I’ve had a look. The P-trap is corroded and the nut is cracked. Just sent you a quote to replace the assembly.', 'time' => '1:05 PM'],
                ['mine' => true, 'text' => 'Thanks. Does that include the sealing for the tailpiece?', 'time' => '1:08 PM'],
                ['mine' => false, 'text' => 'Yes, sealant and fittings are on the quote as a separate line.', 'time' => '1:09 PM'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function profile(): array
    {
        return [
            'preferences' => [
                ['key' => 'booking_updates', 'label' => 'Booking updates', 'hint' => 'Pro assigned, quotes, arrival and completion', 'enabled' => true],
                ['key' => 'email_receipts', 'label' => 'Email receipts', 'hint' => 'Deposit and balance payment receipts', 'enabled' => true],
                ['key' => 'offers', 'label' => 'Offers & seasonal tips', 'hint' => 'Occasional emails about services', 'enabled' => false],
            ],
        ];
    }
}
