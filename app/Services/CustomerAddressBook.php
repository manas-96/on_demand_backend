<?php

namespace App\Services;

use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * A customer's saved addresses, shared by the app API and the web portal: the first address becomes
 * the default, only one address is the default, and deleting the default promotes another one.
 */
class CustomerAddressBook
{
    /**
     * @param  array{label?: ?string, house_no?: ?string, street_address?: ?string, city?: ?string, landmark?: ?string, pincode?: ?string, address_line?: ?string, latitude: float|string, longitude: float|string, is_default?: ?bool}  $attributes
     */
    public function add(User $customer, array $attributes): CustomerAddress
    {
        return DB::transaction(function () use ($customer, $attributes): CustomerAddress {
            $isDefault = ($attributes['is_default'] ?? false) || ! $customer->customerAddresses()->exists();

            if ($isDefault) {
                $customer->customerAddresses()->update(['is_default' => false]);
            }

            return $customer->customerAddresses()->create([
                'label' => $attributes['label'] ?? 'Home',
                'house_no' => $attributes['house_no'] ?? null,
                'street_address' => $attributes['street_address'] ?? null,
                'city' => $attributes['city'] ?? null,
                'landmark' => $attributes['landmark'] ?? null,
                'pincode' => $attributes['pincode'] ?? null,
                'address_line' => $this->addressLine($attributes),
                'latitude' => $attributes['latitude'],
                'longitude' => $attributes['longitude'],
                'is_default' => $isDefault,
            ]);
        });
    }

    public function makeDefault(CustomerAddress $address): CustomerAddress
    {
        DB::transaction(function () use ($address): void {
            CustomerAddress::where('user_id', $address->user_id)->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return $address->fresh();
    }

    public function remove(CustomerAddress $address): void
    {
        DB::transaction(function () use ($address): void {
            $wasDefault = $address->is_default;
            $address->delete();

            if ($wasDefault) {
                CustomerAddress::where('user_id', $address->user_id)->first()?->update(['is_default' => true]);
            }
        });
    }

    /**
     * The full line a pro needs to find the place: house/apartment number first, then the address.
     */
    public static function fullLine(CustomerAddress $address): string
    {
        $line = $address->address_line ?? '';

        if (filled($address->house_no) && ! str_contains($line, $address->house_no)) {
            return $address->house_no.', '.$line;
        }

        return $line;
    }

    /**
     * An address as the portal shows it on cards and in the booking form.
     *
     * @return array{id: int, label: string, icon: string, line1: string, line2: string, is_default: bool}
     */
    public static function card(CustomerAddress $address): array
    {
        return [
            'id' => $address->id,
            'label' => $address->label ?: 'Address',
            'icon' => match (strtolower((string) $address->label)) {
                'home' => 'house',
                'work', 'office' => 'building',
                default => 'pin',
            },
            'line1' => self::fullLine($address),
            'line2' => filled($address->landmark) ? 'Near '.$address->landmark : '',
            'is_default' => (bool) $address->is_default,
        ];
    }

    /**
     * One line for display and for the booking: as sent, or built from the parts.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function addressLine(array $attributes): string
    {
        if (filled($attributes['address_line'] ?? null)) {
            return $attributes['address_line'];
        }

        $parts = array_filter([
            $attributes['house_no'] ?? null,
            $attributes['street_address'] ?? null,
            $attributes['city'] ?? null,
            $attributes['pincode'] ?? null,
        ]);

        return $parts !== [] ? implode(', ', $parts) : 'Default Address';
    }
}
