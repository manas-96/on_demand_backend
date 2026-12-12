<?php

namespace App\Services\Provider;

use App\Enums\LedgerEntryType;
use App\Enums\PayoutMethod;
use App\Enums\PayoutStatus;
use App\Exceptions\ProviderActionException;
use App\Models\LedgerEntry;
use App\Models\Payout;
use App\Models\ProviderEarning;
use App\Models\User;
use App\Notifications\PayoutDetailsChangedNotification;
use App\Notifications\PayoutProcessedNotification;
use App\Services\PushNotificationService;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Provider payouts, shared by the provider web panel, the provider API and the admin panel.
 *
 * Customers pay Grab A Hand. Each paid job adds a ledger entry to the provider's balance, held for
 * HOLD_DAYS (refunds and disputes) before it can be requested. The provider requests their whole
 * available balance; an admin sends the money outside the app and marks the payout paid or rejects it.
 * Balances are always computed from the entries, never stored.
 */
class ProviderPayouts
{
    public const HOLD_DAYS = 7;

    public const MINIMUM_PAYOUT = 25.00;

    /** Payout requests pause this long after the payout details change (account takeover protection). */
    public const DETAILS_HOLD_HOURS = 48;

    public function __construct(private PushNotificationService $push) {}

    /**
     * Keep the ledger entry of a job's earnings in step with it (created when the job is paid). An entry
     * that is already part of a payout is never changed.
     */
    public function recordEarning(ProviderEarning $earning): void
    {
        $entry = LedgerEntry::where('provider_earning_id', $earning->id)->first();

        if ($entry?->payout_id !== null) {
            return;
        }

        $requestNumber = $earning->serviceRequest()->value('request_number');
        $attributes = [
            'payee_id' => $earning->provider_id,
            'type' => LedgerEntryType::JobEarning,
            'amount' => $earning->net_amount,
            'description' => 'Job payment'.($requestNumber ? ' · '.$requestNumber : ''),
            'service_request_id' => $earning->service_request_id,
        ];

        if ($entry) {
            $entry->update($attributes);

            return;
        }

        LedgerEntry::create($attributes + [
            'provider_earning_id' => $earning->id,
            'available_at' => ($earning->created_at ?? now())->copy()->addDays(self::HOLD_DAYS),
        ]);
    }

    /**
     * @return array{pending: float, available: float, requested: float, paid: float, next_release_at: ?CarbonInterface, can_request: bool, blocked_reason: ?string, minimum: float}
     */
    public function balance(User $payee): array
    {
        $unsettled = LedgerEntry::where('payee_id', $payee->id)->unsettled();

        $available = round((float) (clone $unsettled)->where('available_at', '<=', now())->sum('amount'), 2);
        $blockedReason = $this->refusal($payee, $available);
        $nextRelease = (clone $unsettled)->where('available_at', '>', now())->min('available_at');

        return [
            'pending' => round((float) (clone $unsettled)->where('available_at', '>', now())->sum('amount'), 2),
            'available' => $available,
            'requested' => round((float) Payout::where('payee_id', $payee->id)->where('status', PayoutStatus::Requested)->sum('amount'), 2),
            'paid' => round((float) Payout::where('payee_id', $payee->id)->where('status', PayoutStatus::Paid)->sum('amount'), 2),
            'next_release_at' => $nextRelease !== null ? now()->parse($nextRelease) : null,
            'can_request' => $blockedReason === null,
            'blocked_reason' => $blockedReason,
            'minimum' => self::MINIMUM_PAYOUT,
        ];
    }

    /**
     * Money history, newest first.
     */
    public function entries(User $payee, int $perPage = 20): LengthAwarePaginator
    {
        return LedgerEntry::where('payee_id', $payee->id)
            ->with(['payout', 'serviceRequest:id,request_number'])
            ->latest('id')
            ->paginate($perPage, pageName: 'entries_page')
            ->withQueryString();
    }

    public function payouts(User $payee, int $perPage = 10): LengthAwarePaginator
    {
        return Payout::where('payee_id', $payee->id)
            ->latest('id')
            ->paginate($perPage, pageName: 'payouts_page')
            ->withQueryString();
    }

    /**
     * Request the whole available balance.
     *
     * @throws ProviderActionException
     */
    public function requestPayout(User $payee): Payout
    {
        return DB::transaction(function () use ($payee) {
            // Lock the payee's open entries so two taps can't request the same money twice.
            $entries = LedgerEntry::where('payee_id', $payee->id)->available()->lockForUpdate()->get();
            $available = round((float) $entries->sum('amount'), 2);

            if ($reason = $this->refusal($payee, $available)) {
                throw new ProviderActionException($reason);
            }

            $profile = $payee->providerProfile;

            $payout = Payout::create([
                'payee_id' => $payee->id,
                'amount' => $available,
                'status' => PayoutStatus::Requested,
                'method' => $profile->payout_method,
                'destination' => $profile->payout_details,
                'requested_at' => now(),
            ]);

            LedgerEntry::whereKey($entries->modelKeys())->update(['payout_id' => $payout->id]);

            return $payout;
        });
    }

    /**
     * Why a payout can't be requested right now, or null when it can.
     */
    public function refusal(User $payee, float $available): ?string
    {
        $profile = $payee->providerProfile;

        if (! $profile?->payout_method || ! $profile->payout_details) {
            return 'Add your payout details first.';
        }

        if (Payout::where('payee_id', $payee->id)->where('status', PayoutStatus::Requested)->exists()) {
            return 'You already have a payout request in progress.';
        }

        $releasesAt = $profile->payout_details_changed_at?->copy()->addHours(self::DETAILS_HOLD_HOURS);

        if ($releasesAt?->isFuture()) {
            return 'Your payout details changed recently. For your security you can request a payout after '
                .$releasesAt->inDisplayTimezone()->format('M j, g:i A').'.';
        }

        if ($available < self::MINIMUM_PAYOUT) {
            return 'The minimum payout is $'.number_format(self::MINIMUM_PAYOUT, 2).'. Your available balance is $'.number_format($available, 2).'.';
        }

        return null;
    }

    /**
     * Save how the provider wants to be paid. Changing existing details pauses payout requests and emails
     * the provider; setting them for the first time does not.
     *
     * @param  array<string, string>  $details
     */
    public function updatePayoutDetails(User $payee, PayoutMethod $method, array $details): void
    {
        $profile = $payee->providerProfile;
        $details = array_map(fn ($value) => trim((string) $value), array_intersect_key($details, $method->fields()));

        if ($profile->payout_method === $method && $profile->payout_details == $details) {
            return;
        }

        $isChange = $profile->payout_method !== null;

        $profile->update([
            'payout_method' => $method,
            'payout_details' => $details,
            'payout_details_changed_at' => $isChange ? now() : $profile->payout_details_changed_at,
        ]);

        if ($isChange) {
            $payee->notify(new PayoutDetailsChangedNotification($method, self::DETAILS_HOLD_HOURS));
        }
    }

    /**
     * The saved details with account numbers masked, for showing back to the provider.
     *
     * @return array{method: string, method_label: string, details: array<string, string>, changed_at: ?CarbonInterface}|null
     */
    public function maskedDetails(User $payee): ?array
    {
        $profile = $payee->providerProfile;

        if (! $profile?->payout_method || ! $profile->payout_details) {
            return null;
        }

        $details = [];
        foreach ($profile->payout_method->fields() as $field => $label) {
            $value = (string) ($profile->payout_details[$field] ?? '');
            $details[$label] = in_array($field, ['account_number', 'routing_number'], true)
                ? '•••• '.substr($value, -4)
                : $value;
        }

        return [
            'method' => $profile->payout_method->value,
            'method_label' => $profile->payout_method->label(),
            'details' => $details,
            'changed_at' => $profile->payout_details_changed_at,
        ];
    }

    /**
     * Admin sent the money outside the app.
     *
     * @param  array{paid_on: string, reference: string, note?: ?string}  $data
     *
     * @throws ProviderActionException
     */
    public function markPaid(Payout $payout, User $admin, array $data): Payout
    {
        $payout = DB::transaction(function () use ($payout, $admin, $data) {
            $payout = Payout::whereKey($payout->id)->lockForUpdate()->firstOrFail();

            if (! $payout->isOpen()) {
                throw new ProviderActionException('This payout was already '.strtolower($payout->status->label()).'.');
            }

            $payout->update([
                'status' => PayoutStatus::Paid,
                'processed_by' => $admin->id,
                'processed_at' => now(),
                'paid_on' => $data['paid_on'],
                'reference' => $data['reference'],
                'note' => $data['note'] ?? null,
            ]);

            return $payout;
        });

        $this->notify($payout, 'Payout sent', 'Your payout of $'.number_format((float) $payout->amount, 2).' was sent.');

        return $payout;
    }

    /**
     * Admin could not send it: the money returns to the available balance.
     *
     * @throws ProviderActionException
     */
    public function reject(Payout $payout, User $admin, string $reason): Payout
    {
        $payout = DB::transaction(function () use ($payout, $admin, $reason) {
            $payout = Payout::whereKey($payout->id)->lockForUpdate()->firstOrFail();

            if (! $payout->isOpen()) {
                throw new ProviderActionException('This payout was already '.strtolower($payout->status->label()).'.');
            }

            $payout->update([
                'status' => PayoutStatus::Rejected,
                'processed_by' => $admin->id,
                'processed_at' => now(),
                'rejection_reason' => $reason,
            ]);
            $payout->entries()->update(['payout_id' => null]);

            return $payout;
        });

        $this->notify($payout, 'Payout not sent', 'Your payout of $'.number_format((float) $payout->amount, 2).' could not be sent: '.$reason);

        return $payout;
    }

    /**
     * A correction by an admin (positive or negative), available at once. A negative balance is recovered
     * from future earnings.
     */
    public function addAdjustment(User $payee, float $amount, string $reason, User $admin): LedgerEntry
    {
        return LedgerEntry::create([
            'payee_id' => $payee->id,
            'type' => LedgerEntryType::Adjustment,
            'amount' => round($amount, 2),
            'description' => $reason,
            'available_at' => now(),
            'created_by' => $admin->id,
        ]);
    }

    private function notify(Payout $payout, string $title, string $body): void
    {
        $payee = $payout->payee;

        try {
            $payee->notify(new PayoutProcessedNotification($payout));
        } catch (Throwable $e) {
            Log::warning('Payout email failed: '.$e->getMessage(), ['payout_id' => $payout->id]);
        }

        try {
            $this->push->send($payee->id, $title, $body, 'payout_'.$payout->status->value, ['payout_id' => (string) $payout->id], 'payout:'.$payout->id.':'.$payout->status->value);
        } catch (Throwable $e) {
            Log::warning('Payout push failed: '.$e->getMessage(), ['payout_id' => $payout->id]);
        }
    }
}
