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
                ...collect($attributes)->except(['photos', 'timezone'])->all(),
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
}
