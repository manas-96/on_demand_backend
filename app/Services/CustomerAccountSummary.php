<?php

namespace App\Services;

use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The signed-in customer as the portal header, account menu and profile page show them.
 */
class CustomerAccountSummary
{
    /**
     * @return array{id: int, name: string, first_name: string, initials: string, email: string, phone: ?string, avatar_url: ?string, member_since: string, bookings_count: int, unread_notifications: int}|null
     */
    public static function for(?User $user): ?array
    {
        if (! $user?->isCustomer()) {
            return null;
        }

        $words = preg_split('/\s+/', trim($user->name)) ?: [];
        $initials = collect([$words[0] ?? '', count($words) > 1 ? end($words) : ''])
            ->map(fn (string $word): string => Str::upper(mb_substr($word, 0, 1)))
            ->implode('');

        return [
            'id' => $user->id,
            'name' => $user->name,
            'first_name' => $words[0] ?? $user->name,
            'initials' => $initials !== '' ? $initials : '?',
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar_url' => self::avatarUrl($user->avatar),
            'member_since' => $user->created_at?->inDisplayTimezone()->format('F Y') ?? '',
            'bookings_count' => ServiceRequest::where('customer_id', $user->id)->count(),
            'unread_notifications' => $user->notifications()->whereNull('read_at')->count(),
        ];
    }

    /**
     * Avatars are stored as a path on the public disk; the app may also save a full URL.
     */
    public static function avatarUrl(?string $avatar): ?string
    {
        if (! $avatar) {
            return null;
        }

        return Str::startsWith($avatar, ['http://', 'https://']) ? $avatar : Storage::disk('public')->url($avatar);
    }
}
