<?php

namespace App\Services\Provider;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\ProviderEarning;
use App\Models\ProviderProfile;
use App\Models\User;
use App\Services\BusinessTime;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * The provider's earnings statement, shared by the provider web panel and the provider API.
 */
class ProviderEarningsLedger
{
    /**
     * Make sure every paid invoice of the provider's bookings has a ProviderEarning row owned by them.
     */
    public function sync(User $provider): void
    {
        $providerId = $provider->id;

        $paidInvoices = Invoice::where('status', InvoiceStatus::Paid)
            ->where(function (Builder $q) use ($providerId) {
                $q->where('provider_id', $providerId)
                    ->orWhereHas('serviceRequest', function (Builder $sq) use ($providerId) {
                        $sq->where('target_provider_id', $providerId)
                            ->orWhereHas('jobAssignments', fn (Builder $jaQ) => $jaQ->where('provider_id', $providerId))
                            ->orWhereHas('quotes', fn (Builder $qQ) => $qQ->where('provider_id', $providerId));
                    });
            })
            ->get();

        $providerProfile = ProviderProfile::where('user_id', $providerId)->first();
        $commissionRate = $providerProfile ? ((float) $providerProfile->commission / 100) : 0.10;

        foreach ($paidInvoices as $invoice) {
            if ($invoice->provider_id !== $providerId) {
                $invoice->update(['provider_id' => $providerId]);
            }

            $earning = ProviderEarning::where('invoice_id', $invoice->id)->first();

            $quote = $invoice->serviceRequest?->commercialQuote;
            $quotePreTaxSubtotal = (float) ($quote?->labor_subtotal ?? 0.00) + (float) ($quote?->material_subtotal ?? 0.00);

            if ($quotePreTaxSubtotal > 0) {
                $serviceCost = $quotePreTaxSubtotal;
            } elseif ($quote && (float) $quote->subtotal > 0) {
                $serviceCost = (float) $quote->subtotal;
            } else {
                $serviceCost = (float) ($invoice->subtotal > 0 ? $invoice->subtotal : max(0.0, (float) $invoice->total - (float) ($invoice->tax ?? 0) - (float) ($invoice->tip_amount ?? 0)));
            }

            $tax = (float) ($quote?->tax ?? $invoice->tax ?? 0);
            $tips = (float) ($invoice->tip_amount ?? 0);
            $grandTotal = $quote ? (float) $quote->total : ($serviceCost + $tax);

            $platformFee = round($serviceCost * $commissionRate, 2);
            $netAmount = round($grandTotal - $platformFee + $tips, 2);

            if ($earning) {
                if ($earning->provider_id !== $providerId) {
                    $earning->update([
                        'provider_id' => $providerId,
                        'gross_amount' => $grandTotal + $tips,
                        'platform_fee' => $platformFee,
                        'net_amount' => $netAmount,
                    ]);
                }
            } else {
                ProviderEarning::create([
                    'provider_id' => $providerId,
                    'service_request_id' => $invoice->service_request_id,
                    'invoice_id' => $invoice->id,
                    'gross_amount' => $grandTotal + $tips,
                    'platform_fee' => $platformFee,
                    'net_amount' => $netAmount,
                ]);
            }
        }
    }

    /**
     * Sync, then return the filtered statement page with its totals.
     *
     * @param  array{preset?: ?string, from_date?: ?string, to_date?: ?string, search?: ?string}  $filters
     * @return array{earnings: LengthAwarePaginator, totalGross: float, totalPlatformFee: float, totalNet: float, totalPaidJobs: int, avgEarning: float, preset: string}
     */
    public function statement(User $provider, array $filters, int $perPage = 15): array
    {
        $this->sync($provider);

        $query = ProviderEarning::where('provider_id', $provider->id);

        $preset = $filters['preset'] ?? 'all';
        $range = $this->dateRange($preset, $filters['from_date'] ?? null, $filters['to_date'] ?? null);

        if ($range) {
            $query->whereBetween('created_at', BusinessTime::utcRangeForLocalDates($range[0], $range[1]));
        }

        if ($search = trim((string) ($filters['search'] ?? ''))) {
            $query->whereHas('serviceRequest', function (Builder $sq) use ($search) {
                $sq->where('request_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn (Builder $cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        $totalGross = (float) (clone $query)->sum('gross_amount');
        $totalPlatformFee = (float) (clone $query)->sum('platform_fee');
        $totalNet = (float) (clone $query)->sum('net_amount');
        $totalPaidJobs = (int) (clone $query)->count();

        return [
            'earnings' => $query->with(['serviceRequest.customer', 'invoice'])->latest()->paginate($perPage)->withQueryString(),
            'totalGross' => $totalGross,
            'totalPlatformFee' => $totalPlatformFee,
            'totalNet' => $totalNet,
            'totalPaidJobs' => $totalPaidJobs,
            'avgEarning' => $totalPaidJobs > 0 ? ($totalNet / $totalPaidJobs) : 0.00,
            'preset' => $preset,
        ];
    }

    /**
     * Local-date range for a preset, or the custom from/to range when the preset is "all".
     *
     * @return array{0: string, 1: string}|null
     */
    private function dateRange(string $preset, ?string $fromDate, ?string $toDate): ?array
    {
        $localNow = BusinessTime::now();

        return match ($preset) {
            'today' => [$localNow->toDateString(), $localNow->toDateString()],
            'this_week' => [$localNow->copy()->startOfWeek()->toDateString(), $localNow->copy()->endOfWeek()->toDateString()],
            'this_month' => [$localNow->copy()->startOfMonth()->toDateString(), $localNow->copy()->endOfMonth()->toDateString()],
            'last_month' => [
                $localNow->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(),
                $localNow->copy()->subMonthNoOverflow()->endOfMonth()->toDateString(),
            ],
            'all' => ($fromDate || $toDate) ? [$fromDate ?: '1970-01-01', $toDate ?: '2999-12-31'] : null,
            default => null,
        };
    }
}
