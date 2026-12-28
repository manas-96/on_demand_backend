<?php

namespace App\Services;

use App\Models\ServiceRequest;
use Illuminate\Support\Carbon;

/**
 * The choices on the web booking form (how far ahead, urgency) and how a booking's schedule
 * reads back to the customer. Times are the customer's wall-clock times; they are never converted.
 */
class BookingOptions
{
    /**
     * How far ahead a customer can book, the same as the app's date picker.
     */
    public const BOOKABLE_DAYS_AHEAD = 60;

    /**
     * Stored as service_requests.priority; the app always sends "normal".
     *
     * @var array<string, array{label: string, hint: string}>
     */
    public const PRIORITIES = [
        'low' => ['label' => 'Flexible', 'hint' => 'Within the week'],
        'normal' => ['label' => 'Soon', 'hint' => 'In the next few days'],
        'high' => ['label' => 'Urgent', 'hint' => 'As soon as possible'],
    ];

    /**
     * The last bookable date, in the customer's zone.
     */
    public static function lastBookableDay(string $timezone): string
    {
        return BusinessTime::now($timezone)->addDays(self::BOOKABLE_DAYS_AHEAD)->toDateString();
    }

    /**
     * Whether a wall-clock date and start time is already behind the customer's current minute.
     */
    public static function hasPassed(string $date, string $time, string $timezone): bool
    {
        return Carbon::parse($date.' '.$time, $timezone)->lt(BusinessTime::now($timezone)->startOfMinute());
    }

    /**
     * "Wed, Dec 3 · 12 PM – 4 PM" for a booking (wall-clock values, never converted).
     */
    public static function scheduleLabel(ServiceRequest $serviceRequest): string
    {
        $date = $serviceRequest->preferred_date?->format('D, M j') ?? 'Date to be confirmed';

        if (! $serviceRequest->preferred_start_time) {
            return $date;
        }

        return $date.' · '.($serviceRequest->preferred_end_time
            ? self::range($serviceRequest->preferred_start_time, $serviceRequest->preferred_end_time)
            : self::time($serviceRequest->preferred_start_time));
    }

    public static function priorityLabel(?string $priority): string
    {
        return self::PRIORITIES[$priority]['label'] ?? 'Soon';
    }

    public static function range(string $start, string $end): string
    {
        return self::time($start).' – '.self::time($end);
    }

    /**
     * "08:00" / "08:00:00" → "8 AM"; "11:30" → "11:30 AM".
     */
    public static function time(string $time): string
    {
        return str_replace(':00 ', ' ', Carbon::parse($time)->format('g:i A'));
    }
}
