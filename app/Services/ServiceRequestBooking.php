<?php

namespace App\Services;

use App\Enums\ServiceRequestStatus;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Media\ImageUploadService;
use App\Services\Payment\BookingPaymentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates a customer's service request, shared by the app API and the web portal. Every request starts
 * as `pending_payment` with a server-computed deposit; providers are only invited once it is paid.
 */
class ServiceRequestBooking
{
    public function __construct(
        private BookingPaymentService $bookingPaymentService,
        private ImageUploadService $uploadService,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes  validated request fields (category, address, schedule, priority...)
     * @param  list<UploadedFile>  $photoFiles
     * @param  list<mixed>  $photoUrls  already-hosted photo URLs sent by the app
     */
    public function create(User $customer, array $attributes, array $photoFiles = [], array $photoUrls = []): ServiceRequest
    {
        $serviceRequest = DB::transaction(function () use ($customer, $attributes): ServiceRequest {
            $serviceRequest = ServiceRequest::create([
                ...collect($attributes)->except(['photos', 'timezone', 'is_for_other', 'contact_name', 'contact_phone'])->all(),
                ...$this->onSiteContact($customer, $attributes),
                'customer_id' => $customer->id,
                'request_number' => ServiceRequest::generateRequestNumber(),
                'status' => ServiceRequestStatus::PendingPayment,
                // Customer's zone: explicit field, else the X-Timezone header, else the business zone.
                'timezone' => BusinessTime::timezone($attributes['timezone'] ?? null),
            ]);

            // Deposit is decided server-side, never taken from the client.
            $serviceRequest->update(['deposit_amount' => $this->bookingPaymentService->depositAmountFor($serviceRequest)]);

            return $serviceRequest;
        });

        if ($photoFiles !== []) {
            foreach ($this->uploadService->uploadMultiple($photoFiles, 'requests', 'public') as $path) {
                $serviceRequest->photos()->create(['file_path' => $path]);
            }
        } else {
            foreach ($photoUrls as $photo) {
                $photo = is_string($photo) ? trim($photo) : '';

                // Skip local device file paths (e.g. /data/user/0/... or /var/...) the app may send.
                if ($photo !== '' && ! Str::startsWith($photo, ['/data/', '/var/', 'data/', 'var/'])) {
                    $serviceRequest->photos()->create(['file_path' => $photo]);
                }
            }
        }

        return $serviceRequest;
    }

    /**
     * Who the technician meets on site. Booking for someone else stores that person's name and phone;
     * otherwise the booker's own details are copied, so technicians always read the same fields.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{is_for_other: bool, contact_name: ?string, contact_phone: ?string}
     */
    private function onSiteContact(User $customer, array $attributes): array
    {
        if (filter_var($attributes['is_for_other'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return [
                'is_for_other' => true,
                'contact_name' => trim((string) $attributes['contact_name']),
                'contact_phone' => trim((string) $attributes['contact_phone']),
            ];
        }

        return [
            'is_for_other' => false,
            'contact_name' => $customer->name,
            'contact_phone' => $customer->phone,
        ];
    }
}
