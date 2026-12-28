<?php

namespace App\Services\Provider;

use App\Enums\JobAssignmentStatus;
use App\Enums\LedgerEntryType;
use App\Enums\NotificationType;
use App\Enums\PartnerOfferStatus;
use App\Enums\ProviderType;
use App\Enums\ServiceRequestStatus;
use App\Enums\UserRole;
use App\Exceptions\ProviderActionException;
use App\Models\JobAssignment;
use App\Models\JobPartnerOffer;
use App\Models\LedgerEntry;
use App\Models\ProviderEarning;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\PushNotificationService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Partner jobs: a company offers one of its jobs to independent pros for a fixed fee. The first pro to accept
 * joins the crew automatically as a helper: the primary technician is always one of the company's own.
 * The company stays the customer's provider.
 *
 * Money: when the customer's payment becomes the company's earning, the platform moves the fee (and, for a
 * pro who led the job under the earlier rules, the customer's tip) from the company's balance to the pro's. No second commission is taken.
 * A pro taken off the job after arriving gets the call-out fee instead.
 */
class PartnerOffers
{
    public const MAX_PROS_PER_OFFER = 10;

    public function __construct(
        private readonly ProviderRequests $requests,
        private readonly ProviderJobDispatch $dispatch,
        private readonly PushNotificationService $push,
    ) {}

    /**
     * Independent pros a company can offer this job to: approved, active, doing jobs themselves, not already on it.
     * Pros who list a service in the booking's category come first.
     *
     * @return Collection<int, User>
     */
    public function candidates(User $company, ServiceRequest $serviceRequest, ?string $search = null): Collection
    {
        $categoryIds = array_values(array_filter([$serviceRequest->service_category_id, $serviceRequest->sub_category_id]));
        $busyIds = $this->proIdsBusyOn($serviceRequest);

        $pros = $this->eligiblePros()
            ->whereKeyNot($company->id)
            ->whereNotIn('id', $busyIds)
            ->when($search, fn (Builder $q, string $term) => $q->where('name', 'like', '%'.$term.'%'))
            ->with('providerProfile')
            ->withCount([
                'providerProfile as offers_this_service' => fn (Builder $q) => $q->whereHas(
                    'providerServices.service',
                    fn (Builder $s) => $s->whereIn('service_category_id', $categoryIds ?: [0]),
                ),
            ])
            ->orderByDesc('offers_this_service')
            ->orderBy('name')
            ->limit(50)
            ->get();

        return $pros;
    }

    /**
     * Offer the job to one or more pros. They share one slot: the first to accept fills it.
     *
     * @param  list<int>  $proIds
     * @param  array{role?: ?string, fee: float|string, callout_fee?: float|string|null, expires_in_hours: int|string, message?: ?string}  $terms
     * @return Collection<int, JobPartnerOffer>
     *
     * @throws ProviderActionException
     */
    public function send(User $company, ServiceRequest $serviceRequest, array $proIds, array $terms): Collection
    {
        if ($company->providerProfile?->isIndividual()) {
            throw new ProviderActionException('Only companies can offer jobs to independent pros.', 403, ['code' => 'individual_provider']);
        }

        $this->assertJobOpen($company, $serviceRequest);

        // Older app versions can still ask for a lead.
        if (($terms['role'] ?? JobPartnerOffer::ROLE_HELPER) !== JobPartnerOffer::ROLE_HELPER) {
            throw new ProviderActionException('Independent pros can only be hired as helpers. Assign one of your own technicians as primary.');
        }

        if (! $this->requests->assignmentFor($company, $serviceRequest)) {
            throw new ProviderActionException('Assign one of your own technicians as primary before hiring a helper.');
        }

        $proIds = array_values(array_unique(array_map('intval', $proIds)));
        $busyIds = $this->proIdsBusyOn($serviceRequest);
        $pros = $this->eligiblePros()->whereKey($proIds)->whereKeyNot($company->id)->whereNotIn('id', $busyIds)->get();

        if ($pros->count() !== count($proIds)) {
            throw new ProviderActionException('Some of these pros can no longer take this job, or already have an offer for it. Refresh and try again.');
        }

        $slot = (string) Str::uuid();
        $expiresAt = now()->addHours((int) $terms['expires_in_hours']);

        $offers = DB::transaction(fn () => $pros->map(fn (User $pro) => JobPartnerOffer::create([
            'slot' => $slot,
            'service_request_id' => $serviceRequest->id,
            'company_id' => $company->id,
            'pro_id' => $pro->id,
            'role' => JobPartnerOffer::ROLE_HELPER,
            'fee' => $terms['fee'],
            'callout_fee' => $terms['callout_fee'] ?? 0,
            'message' => $terms['message'] ?? null,
            'status' => PartnerOfferStatus::Sent,
            'expires_at' => $expiresAt,
        ])));

        $companyName = $company->providerProfile?->company_name ?? $company->name;
        foreach ($offers as $offer) {
            $this->push->send(
                userId: $offer->pro_id,
                title: 'New job offer',
                body: "{$companyName} offers you a job for \$".number_format((float) $offer->fee, 2).'. First to accept gets it.',
                type: NotificationType::Booking->value,
                data: ['type' => 'partner_offer', 'offer_id' => (string) $offer->id, 'screen' => 'job_offers'],
                eventId: 'partner_offer_'.$offer->id,
            );
        }

        return new Collection($offers->all());
    }

    /**
     * The company takes back an offer nobody has accepted yet.
     *
     * @throws ProviderActionException
     */
    public function withdraw(User $company, int $offerId): JobPartnerOffer
    {
        $offer = JobPartnerOffer::where('company_id', $company->id)->findOrFail($offerId);

        if (! $offer->isOpen()) {
            throw new ProviderActionException('Only offers still waiting for an answer can be withdrawn.');
        }

        $offer->update(['status' => PartnerOfferStatus::Withdrawn, 'responded_at' => now()]);

        return $offer;
    }

    /**
     * The pro's offers, newest first.
     */
    public function inbox(User $pro, int $perPage = 20): LengthAwarePaginator
    {
        return JobPartnerOffer::with(['serviceRequest.category', 'serviceRequest.subCategory', 'serviceRequest.service', 'company.providerProfile'])
            ->where('pro_id', $pro->id)
            ->latest('id')
            ->paginate($perPage);
    }

    public function openCount(User $pro): int
    {
        return JobPartnerOffer::where('pro_id', $pro->id)->open()->count();
    }

    /**
     * The pro accepts: they are put on the job at once, and the other offers in the slot are closed.
     *
     * @throws ProviderActionException
     */
    public function accept(User $pro, int $offerId): JobPartnerOffer
    {
        $offer = JobPartnerOffer::where('pro_id', $pro->id)->findOrFail($offerId);

        if (! $pro->canWorkJobs()) {
            throw new ProviderActionException('Turn on "I also do jobs" in your profile before accepting job offers.', 422, ['code' => 'self_technician_required']);
        }

        DB::transaction(function () use ($pro, &$offer) {
            $slot = JobPartnerOffer::where('slot', $offer->slot)->lockForUpdate()->get();
            $offer = $slot->firstWhere('id', $offer->id);

            if ($offer->status === PartnerOfferStatus::Superseded || $slot->contains(fn (JobPartnerOffer $o) => $o->status === PartnerOfferStatus::Accepted)) {
                throw new ProviderActionException('Another pro already accepted this job.');
            }

            if (! $offer->isOpen()) {
                throw new ProviderActionException($offer->isExpired() ? 'This offer has expired.' : 'This offer is no longer available.');
            }

            $serviceRequest = $offer->serviceRequest()->lockForUpdate()->first();
            $company = $offer->company;

            if (in_array($serviceRequest->status, [ServiceRequestStatus::Completed, ServiceRequestStatus::Cancelled], true)
                || ! $this->requests->isInvolved($company, $serviceRequest)) {
                throw new ProviderActionException('This job is no longer available.');
            }

            // Sent before pros were limited to helping.
            if ($offer->role === JobPartnerOffer::ROLE_PRIMARY) {
                throw new ProviderActionException('Independent pros can no longer lead a company\'s job. Ask the company to send you a helper offer.');
            }

            $primary = $this->requests->assignmentFor($company, $serviceRequest);

            if (! $primary) {
                throw new ProviderActionException('This job has no primary technician right now. Ask the company to resend the offer.');
            }

            $this->dispatch->placeHelper($company, $serviceRequest, $pro, $primary, $offer);

            $offer->update(['status' => PartnerOfferStatus::Accepted, 'responded_at' => now()]);

            JobPartnerOffer::where('slot', $offer->slot)
                ->whereKeyNot($offer->id)
                ->where('status', PartnerOfferStatus::Sent->value)
                ->update(['status' => PartnerOfferStatus::Superseded->value, 'responded_at' => now()]);
        });

        $this->push->send(
            userId: $offer->company_id,
            title: 'Job offer accepted',
            body: "{$pro->name} accepted {$offer->serviceRequest->request_number} as {$offer->roleLabel()}.",
            type: NotificationType::Booking->value,
            data: ['type' => 'booking', 'booking_id' => $offer->serviceRequest->request_number, 'screen' => 'booking_details'],
            eventId: 'partner_offer_accepted_'.$offer->id,
        );

        return $offer->fresh();
    }

    /**
     * @throws ProviderActionException
     */
    public function decline(User $pro, int $offerId): JobPartnerOffer
    {
        $offer = JobPartnerOffer::where('pro_id', $pro->id)->findOrFail($offerId);

        if (! $offer->isOpen()) {
            throw new ProviderActionException('This offer is no longer waiting for an answer.');
        }

        $offer->update(['status' => PartnerOfferStatus::Declined, 'responded_at' => now()]);

        $this->push->send(
            userId: $offer->company_id,
            title: 'Job offer declined',
            body: "{$pro->name} declined {$offer->serviceRequest->request_number}.",
            type: NotificationType::Booking->value,
            data: ['type' => 'booking', 'booking_id' => $offer->serviceRequest->request_number, 'screen' => 'booking_details'],
            eventId: 'partner_offer_declined_'.$offer->id,
        );

        return $offer;
    }

    /**
     * A partner pro comes off the job (replaced, removed, or the job was cancelled). If they had already arrived,
     * the company pays the call-out fee.
     */
    public function release(JobAssignment $assignment, string $reason): void
    {
        $offer = $assignment->partnerOffer;

        if (! $offer || $offer->status !== PartnerOfferStatus::Accepted) {
            return;
        }

        $offer->update(['status' => PartnerOfferStatus::Released, 'released_at' => now()]);
        $assignment->update(['partner_offer_id' => null]);

        $requestNumber = $offer->serviceRequest()->value('request_number');

        if ($assignment->arrived_at !== null && (float) $offer->callout_fee > 0) {
            $this->transfer($offer, LedgerEntryType::CalloutFee, (float) $offer->callout_fee, now(), $requestNumber);
        }

        $this->push->send(
            userId: $offer->pro_id,
            title: 'Taken off a job',
            body: "You are no longer on {$requestNumber} ({$reason})."
                .($assignment->arrived_at !== null && (float) $offer->callout_fee > 0 ? ' Your call-out fee is in your balance.' : ''),
            type: NotificationType::Booking->value,
            data: ['type' => 'partner_offer', 'offer_id' => (string) $offer->id, 'screen' => 'job_offers'],
            eventId: 'partner_offer_released_'.$offer->id,
        );
    }

    /**
     * A booking is closed (cancelled or completed): open offers are withdrawn; on cancel, partner pros are released.
     */
    public function closeBooking(ServiceRequest $serviceRequest, bool $cancelled): void
    {
        JobPartnerOffer::where('service_request_id', $serviceRequest->id)
            ->where('status', PartnerOfferStatus::Sent->value)
            ->update(['status' => PartnerOfferStatus::Withdrawn->value, 'responded_at' => now()]);

        if (! $cancelled) {
            return;
        }

        JobAssignment::with('partnerOffer')
            ->where('service_request_id', $serviceRequest->id)
            ->whereNotNull('partner_offer_id')
            ->get()
            ->each(fn (JobAssignment $assignment) => $this->release($assignment, 'the job was cancelled'));
    }

    /**
     * The customer paid: the company's earning is in the ledger, so pay each partner pro who did the job
     * their fee (and the tip, if they led it). Idempotent.
     */
    public function settleJob(ProviderEarning $earning): void
    {
        $offers = JobPartnerOffer::where('service_request_id', $earning->service_request_id)
            ->where('company_id', $earning->provider_id)
            ->where('status', PartnerOfferStatus::Accepted->value)
            ->get();

        if ($offers->isEmpty()) {
            return;
        }

        $availableAt = ($earning->created_at ?? now())->copy()->addDays(ProviderPayouts::HOLD_DAYS);
        $requestNumber = $earning->serviceRequest()->value('request_number');
        $tip = (float) ($earning->invoice()->value('tip_amount') ?? 0);

        foreach ($offers as $offer) {
            $this->transfer($offer, LedgerEntryType::PartnerFee, (float) $offer->fee, $availableAt, $requestNumber);

            if ($offer->role === JobPartnerOffer::ROLE_PRIMARY && $tip > 0) {
                $this->transfer($offer, LedgerEntryType::PartnerTip, $tip, $availableAt, $requestNumber);
            }
        }
    }

    /**
     * Pro +amount, company −amount, once per offer and type.
     */
    private function transfer(JobPartnerOffer $offer, LedgerEntryType $type, float $amount, \DateTimeInterface $availableAt, ?string $requestNumber): void
    {
        $offer->loadMissing(['pro', 'company.providerProfile']);
        $companyName = $offer->company->providerProfile?->company_name ?? $offer->company->name;
        $suffix = $requestNumber ? ' · '.$requestNumber : '';

        $lines = [
            [$offer->pro_id, $amount, $type->label().$suffix.' · from '.$companyName],
            [$offer->company_id, -$amount, $type->label().' paid to '.$offer->pro->name.$suffix],
        ];

        foreach ($lines as [$payeeId, $signedAmount, $description]) {
            LedgerEntry::firstOrCreate(
                ['partner_offer_id' => $offer->id, 'payee_id' => $payeeId, 'type' => $type],
                [
                    'amount' => round($signedAmount, 2),
                    'description' => Str::limit($description, 250),
                    'service_request_id' => $offer->service_request_id,
                    'available_at' => $availableAt,
                ],
            );
        }
    }

    /**
     * Independent pros who could take partner work.
     *
     * @return Builder<User>
     */
    private function eligiblePros(): Builder
    {
        return User::query()
            ->where('role', UserRole::Provider->value)
            ->where('is_active', true)
            ->whereHas('providerProfile', fn (Builder $q) => $q
                ->where('provider_type', ProviderType::Individual->value)
                ->where('is_approved', true))
            ->whereHas('technicianProfile', fn (Builder $q) => $q->whereColumn('technician_profiles.provider_id', 'technician_profiles.user_id'));
    }

    /**
     * Pros already on the job or holding an open offer for it.
     *
     * @return list<int>
     */
    private function proIdsBusyOn(ServiceRequest $serviceRequest): array
    {
        $onJob = JobAssignment::where('service_request_id', $serviceRequest->id)
            ->where(fn (Builder $q) => $q->where('is_primary', true)->orWhere('status', '!=', JobAssignmentStatus::Declined->value))
            ->pluck('technician_id');
        $offered = JobPartnerOffer::where('service_request_id', $serviceRequest->id)->open()->pluck('pro_id');

        return $onJob->merge($offered)->unique()->values()->all();
    }

    /**
     * @throws ProviderActionException
     */
    private function assertJobOpen(User $company, ServiceRequest $serviceRequest): void
    {
        if (! $this->requests->isInvolved($company, $serviceRequest)) {
            throw new ProviderActionException('This service request is not assigned to your organization.', 403);
        }

        if (in_array($serviceRequest->status, [ServiceRequestStatus::Completed, ServiceRequestStatus::Cancelled], true)) {
            throw new ProviderActionException('This job is closed.');
        }
    }
}
