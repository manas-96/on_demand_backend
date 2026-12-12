<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\CreateServiceRequestForm;
use App\Models\CustomerAddress;
use App\Services\BookingOptions;
use App\Services\BusinessTime;
use App\Services\CustomerAddressBook;
use App\Services\CustomerCatalog;
use App\Services\NearbyProviders;
use App\Services\ServiceRequestBooking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The web booking form: the same request the app creates, deposit first. The customer either sends
 * it to every nearby pro (broadcast) or picks one pro who covers their address (direct).
 * Guests can fill it in; HoldBookingUntilSignedIn sends them to log in when they submit.
 */
class CustomerBookingController extends Controller
{
    private const MAX_PHOTOS = 5;

    public function __construct(private CustomerCatalog $catalog) {}

    public function create(Request $request, string $service): View
    {
        $subcategory = $this->catalog->findService($service);

        abort_unless($subcategory, 404);

        $timezone = BusinessTime::timezone();
        $addresses = $request->user()?->isCustomer()
            ? $request->user()->customerAddresses()->orderByDesc('is_default')->latest()->get()
                ->map(fn (CustomerAddress $address): array => CustomerAddressBook::card($address))->all()
            : [];

        return view('customer.booking.create', [
            'service' => $this->catalog->serviceCard($subcategory) + [
                'category_slug' => $subcategory->parent->slug,
            ],
            'addresses' => $addresses,
            'days' => BookingOptions::days($timezone),
            'windows' => BookingOptions::windows(),
            'passedWindowsToday' => BookingOptions::passedWindowsToday($timezone),
            'priorities' => collect(BookingOptions::PRIORITIES)->map(fn (array $option, string $value): array => ['value' => $value] + $option)->values()->all(),
            'maxPhotos' => self::MAX_PHOTOS,
        ]);
    }

    /**
     * Pros who can take this service at one of the customer's saved addresses, nearest first.
     */
    public function providers(Request $request, string $service, NearbyProviders $nearbyProviders): JsonResponse
    {
        $subcategory = $this->catalog->findService($service);

        abort_unless($subcategory, 404);

        $validated = $request->validate(['address_id' => ['required', 'integer']]);
        $address = $request->user()->customerAddresses()->findOrFail($validated['address_id']);

        return response()->json([
            'providers' => $nearbyProviders->for($subcategory, (float) $address->latitude, (float) $address->longitude, $request->user()),
        ]);
    }

    public function store(Request $request, string $service, ServiceRequestBooking $booking, NearbyProviders $nearbyProviders): RedirectResponse
    {
        $subcategory = $this->catalog->findService($service);

        abort_unless($subcategory, 404);

        $customer = $request->user();
        $timezone = BusinessTime::timezone($request->input('timezone'));
        $today = BusinessTime::today($timezone);

        $validated = $request->validate([
            'description' => ['required', 'string', 'max:2000'],
            'priority' => ['required', Rule::in(array_keys(BookingOptions::PRIORITIES))],
            'address_id' => ['required', 'integer', Rule::exists('customer_addresses', 'id')->where('user_id', $customer->id)],
            'preferred_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today, 'before_or_equal:'.now($timezone)->addDays(BookingOptions::BOOKABLE_DAYS - 1)->toDateString()],
            'time_window' => ['required', Rule::in(array_keys(BookingOptions::TIME_WINDOWS))],
            'request_type' => ['required', Rule::in(['broadcast', 'direct'])],
            'target_provider_id' => ['nullable', 'required_if:request_type,direct', 'integer'],
            // Filled in by the browser; an unknown zone falls back to the business zone (BusinessTime) instead of failing.
            'timezone' => ['nullable', 'string', 'max:64'],
            'photos' => ['nullable', 'array', 'max:'.self::MAX_PHOTOS],
            'photos.*' => ['image', 'mimes:jpeg,png,webp', 'max:5120'],
            ...CreateServiceRequestForm::onSiteContactRules(),
        ], [
            ...CreateServiceRequestForm::onSiteContactMessages(),
            'description.required' => 'Tell the pro what needs doing.',
            'address_id.required' => 'Choose where the pro should come, or add a new address.',
            'address_id.exists' => 'Choose one of your saved addresses.',
            'preferred_date.after_or_equal' => 'Choose today or a later date.',
            'preferred_date.before_or_equal' => 'You can book up to two weeks ahead.',
            'photos.max' => 'You can add up to '.self::MAX_PHOTOS.' photos.',
            'photos.*.max' => 'Each photo must be 5 MB or smaller.',
            'target_provider_id.required_if' => 'Choose a pro, or send your request to all nearby pros.',
        ]);

        if (BookingOptions::hasPassed($validated['preferred_date'], $validated['time_window'], $timezone)) {
            throw ValidationException::withMessages(['time_window' => 'That time has already passed today. Choose a later time or another day.']);
        }

        $address = $customer->customerAddresses()->findOrFail($validated['address_id']);
        $window = BookingOptions::TIME_WINDOWS[$validated['time_window']];
        $isDirect = $validated['request_type'] === 'direct';

        // The chosen pro must still cover this address for this service (and not be the customer's own company).
        if ($isDirect && ! $nearbyProviders->canBook((int) $validated['target_provider_id'], $subcategory, (float) $address->latitude, (float) $address->longitude, $customer)) {
            throw ValidationException::withMessages(['target_provider_id' => 'That pro can’t take this job at this address. Choose another pro or send it to all nearby pros.']);
        }

        $serviceRequest = $booking->create($customer, [
            'service_category_id' => $subcategory->parent_id,
            'sub_category_id' => $subcategory->id,
            'request_type' => $validated['request_type'],
            'target_provider_id' => $isDirect ? (int) $validated['target_provider_id'] : null,
            'description' => $validated['description'],
            'address_line' => CustomerAddressBook::fullLine($address),
            'latitude' => $address->latitude,
            'longitude' => $address->longitude,
            'is_for_other' => $request->boolean('is_for_other'),
            'contact_name' => $validated['contact_name'] ?? null,
            'contact_phone' => $validated['contact_phone'] ?? null,
            'preferred_date' => $validated['preferred_date'],
            'preferred_start_time' => $window['start'],
            'preferred_end_time' => $window['end'],
            'priority' => $validated['priority'],
            'timezone' => $timezone,
        ], $request->file('photos', []));

        return to_route('customer.booking.checkout', $serviceRequest->request_number);
    }
}
