<?php

namespace App\Services;

use App\Models\ServiceRequest;
use Illuminate\Support\Carbon;

/**
 * The choices on the web booking form (time windows, dates, urgency) and how a booking's schedule
 * reads back to the customer. Times are the customer's wall-clock times; they are never converted.
 */
class BookingOptions
{
    public const BOOKABLE_DAYS = 14;

    /**
     * @var array<string, array{label: string, start: string, end: string}>
     */
    public const TIME_WINDOWS = [
        'morning' => ['label' => 'Morning', 'start' => '08:00', 'end' => '12:00'],
        'afternoon' => ['label' => 'Afternoon', 'start' => '12:00', 'end' => '16:00'],
        'evening' => ['label' => 'Evening', 'start' => '16:00', 'end' => '20:00'],
    ];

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
     * Bookable dates from today, in the customer's zone.
     *
     * @return list<array{value: string, dow: string, day: string, month: string, label: string}>
     */
    public static function days(string $timezone): array
    {
        $today = Carbon::parse(BusinessTime::today($timezone));

        return collect(range(0, self::BOOKABLE_DAYS - 1))->map(function (int $offset) use ($today): array {
            $date = $today->copy()->addDays($offset);

            return [
                'value' => $date->toDateString(),
                'dow' => $offset === 0 ? 'Today' : $date->format('D'),
                'day' => $date->format('j'),
                'month' => $date->format('M'),
                'label' => ($offset === 0 ? 'Today, ' : $date->format('D, ')).$date->format('M j'),
            ];
        })->all();
    }

    /**
     * @return list<array{value: string, label: string, range: string}>
     */
    public static function windows(): array
    {
        return collect(self::TIME_WINDOWS)->map(fn (array $window, string $value): array => [
            'value' => $value,
            'label' => $window['label'],
            'range' => self::range($window['start'], $window['end']),
        ])->values()->all();
    }

    /**
     * A window has passed once its end time is reached in the customer's zone.
     */
    public static function hasPassed(string $date, string $window, string $timezone): bool
    {
        $end = Carbon::parse($date.' '.self::TIME_WINDOWS[$window]['end'], $timezone);

        return BusinessTime::now($timezone)->greaterThanOrEqualTo($end);
    }

    /**
     * Windows that have already ended today, so the form can disable them.
     *
     * @return list<string>
     */
    public static function passedWindowsToday(string $timezone): array
    {
        $today = BusinessTime::today($timezone);

        return collect(array_keys(self::TIME_WINDOWS))
            ->filter(fn (string $window): bool => self::hasPassed($today, $window, $timezone))
            ->values()
            ->all();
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
