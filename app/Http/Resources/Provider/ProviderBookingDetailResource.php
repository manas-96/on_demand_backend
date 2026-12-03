<?php

namespace App\Http\Resources\Provider;

use App\Enums\InvoiceStatus;
use App\Enums\ProviderJobRequestStatus;
use App\Enums\ServiceRequestStatus;
use App\Http\Resources\QuoteResource;
use App\Models\JobInspection;
use App\Models\JobProgress;
use App\Models\ProviderEarning;
use App\Services\Media\ImageUploadService;
use App\Services\Provider\ProviderJobDispatch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The provider's booking detail screen, built from ProviderRequests::detailsFor().
 *
 * @property array<string, mixed> $resource
 */
class ProviderBookingDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        [
            'jobRequest' => $jobRequest,
            'serviceRequest' => $serviceRequest,
            'assignment' => $assignment,
            'technicians' => $technicians,
            'quote' => $quote,
            'inspections' => $inspections,
            'progressUpdates' => $progressUpdates,
        ] = $this->resource;

        $serviceRequest->setRelation('providerInvitation', $jobRequest);
        $serviceRequest->setRelation('providerAssignment', $assignment);

        $invoice = $serviceRequest->invoices()->latest()->first();
        $isPaid = $serviceRequest->invoices()->where('status', InvoiceStatus::Paid)->exists();
        $earning = ProviderEarning::where('service_request_id', $serviceRequest->id)
            ->where('provider_id', $request->user()->id)
            ->first();

        $isAccepted = $jobRequest?->status === ProviderJobRequestStatus::Selected
            || in_array($serviceRequest->status, [ServiceRequestStatus::Awarded, ServiceRequestStatus::Assigned, ServiceRequestStatus::InProgress, ServiceRequestStatus::Completed], true)
            || $assignment !== null;

        return [
            ...(new ProviderBookingResource($serviceRequest))->toArray($request),
            'photos' => $serviceRequest->photos
                ->map(fn ($photo) => ImageUploadService::publicUrl($photo->file_path))
                ->values(),
            'is_accepted' => $isAccepted,
            'can_accept' => ! $isAccepted && app(ProviderJobDispatch::class)->canAccept($request->user(), $serviceRequest, $jobRequest),
            'assignable_technicians' => TechnicianResource::collection($technicians),
            'quote' => $quote ? new QuoteResource($quote) : null,
            'inspections' => $inspections->map(fn (JobInspection $inspection) => [
                'id' => $inspection->id,
                'technician' => $inspection->technician?->only(['id', 'name']),
                'technical_notes' => $inspection->technical_notes,
                'estimated_labor_hours' => $inspection->estimated_labor_hours !== null ? (float) $inspection->estimated_labor_hours : null,
                'estimated_material_cost' => $inspection->estimated_material_cost !== null ? (float) $inspection->estimated_material_cost : null,
                'photos' => collect(is_array($inspection->photos) ? $inspection->photos : [])
                    ->map(fn (string $path) => ImageUploadService::publicUrl($path))
                    ->values(),
                'created_at' => $inspection->created_at?->toIso8601String(),
            ])->values(),
            'progress_updates' => $progressUpdates->map(fn (JobProgress $update) => [
                'id' => $update->id,
                'technician' => $update->technician?->only(['id', 'name']),
                'progress_percentage' => (int) $update->progress_percentage,
                'description' => $update->description,
                'photos' => collect(is_array($update->photos) ? $update->photos : [])
                    ->map(fn (string $path) => ImageUploadService::publicUrl($path))
                    ->values(),
                'created_at' => $update->created_at?->toIso8601String(),
            ])->values(),
            'payment' => [
                'deposit_paid' => $serviceRequest->depositPaidAmount(),
                'is_paid' => $isPaid,
                'invoice' => $invoice ? [
                    'id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'status' => $invoice->status?->value,
                    'subtotal' => (float) $invoice->subtotal,
                    'tax' => (float) $invoice->tax,
                    'discount' => (float) $invoice->discount,
                    'tip_amount' => (float) $invoice->tip_amount,
                    'total' => (float) $invoice->total,
                ] : null,
                'settlement' => $earning ? [
                    'gross_amount' => (float) $earning->gross_amount,
                    'platform_fee' => (float) $earning->platform_fee,
                    'net_amount' => (float) $earning->net_amount,
                ] : null,
            ],
        ];
    }
}
