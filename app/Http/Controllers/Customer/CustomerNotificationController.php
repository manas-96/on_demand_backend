<?php

namespace App\Http\Controllers\Customer;

use App\Enums\NotificationType;
use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The customer's in-app notification history (the same rows the app's /notifications API returns).
 * Opening one marks it read and goes where a tapped push goes in the app: a booking update to that
 * booking, a promotion to home. Chat isn't on the web yet, so a message opens its booking.
 */
class CustomerNotificationController extends Controller
{
    public const PER_PAGE = 20;

    /**
     * @var array<string, array{icon: string, tone: string}>
     */
    private const KINDS = [
        'booking' => ['icon' => 'clipboard', 'tone' => 'bg-brand-tint text-brand-dark'],
        'message' => ['icon' => 'chat', 'tone' => 'bg-green-100 text-green-800'],
        'promotional' => ['icon' => 'star', 'tone' => 'bg-peach text-peach-ink'],
    ];

    public function index(Request $request): View
    {
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';
        $customer = $request->user();

        $notifications = Notification::where('user_id', $customer->id)
            ->when($filter === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Notification $notification): array => $this->row($notification));

        return view('customer.account.notifications', [
            'filter' => $filter,
            'notifications' => $notifications,
            'unreadCount' => Notification::where('user_id', $customer->id)->whereNull('read_at')->count(),
        ]);
    }

    /**
     * Mark one notification read and open what it's about.
     */
    public function show(Request $request, int $notification): RedirectResponse
    {
        $row = Notification::where('user_id', $request->user()->id)->findOrFail($notification);

        if ($row->read_at === null) {
            $row->update(['read_at' => now()]);
        }

        return redirect($this->target($row, $request->user()));
    }

    public function readAll(Request $request): RedirectResponse
    {
        Notification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
    }

    /**
     * @return array{id: int, kind: string, icon: string, tone: string, title: string, body: string, time: string, time_iso: string, unread: bool}
     */
    private function row(Notification $notification): array
    {
        $kind = $notification->type instanceof NotificationType ? $notification->type->value : (string) $notification->type;
        $style = self::KINDS[$kind] ?? self::KINDS['booking'];
        $sentAt = $notification->sent_at ?? $notification->created_at;

        return [
            'id' => $notification->id,
            'kind' => $kind,
            'icon' => $style['icon'],
            'tone' => $style['tone'],
            'title' => $notification->title,
            'body' => Str::limit((string) $notification->body, 220),
            'time' => $sentAt->gt(now()->subDay())
                ? $sentAt->diffForHumans()
                : $sentAt->inDisplayTimezone()->format($sentAt->isCurrentYear() ? 'M j, g:i A' : 'M j, Y'),
            'time_iso' => $sentAt->toIso8601String(),
            'unread' => $notification->read_at === null,
        ];
    }

    /**
     * Where a notification leads, following the app's push routing (data.screen / data.type).
     */
    private function target(Notification $notification, User $customer): string
    {
        $data = $notification->data ?? [];
        $screen = Str::lower((string) ($data['screen'] ?? ''));
        $bookingNumber = $data['booking_id'] ?? $data['job_id'] ?? null;
        $isAboutBooking = $bookingNumber && (str_contains($screen, 'booking') || str_contains($screen, 'request') || $screen === 'chat' || in_array($data['type'] ?? null, ['booking', 'message'], true));

        // Only the customer's own bookings; anything else falls back to the bookings list.
        if ($isAboutBooking) {
            $ownBooking = ServiceRequest::where('customer_id', $customer->id)->where('request_number', $bookingNumber)->exists();

            return $ownBooking ? route('customer.bookings.show', $bookingNumber) : route('customer.bookings.index');
        }

        return route('customer.home');
    }
}
