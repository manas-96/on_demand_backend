<?php

namespace App\Services\Provider;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\JobAssignment;
use App\Models\ProviderBid;
use App\Models\ProviderEarning;
use App\Models\ProviderJobRequest;
use App\Models\TechnicianProfile;
use App\Models\User;
use App\Services\BusinessTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;

/**
 * Provider dashboard figures, shared by the provider web panel and the provider API.
 */
class ProviderDashboard
{
    /**
     * Re-point paid invoices and earnings of requests assigned to this provider at the provider
     * (older bookings could carry another provider id).
     */
    public function healOwnership(User $provider): void
    {
        $assignedRequestIds = JobAssignment::where('provider_id', $provider->id)->pluck('service_request_id');

        if ($assignedRequestIds->isEmpty()) {
            return;
        }

        Invoice::where('status', InvoiceStatus::Paid)
            ->whereIn('service_request_id', $assignedRequestIds)
            ->where('provider_id', '!=', $provider->id)
            ->update(['provider_id' => $provider->id]);

        ProviderEarning::whereIn('service_request_id', $assignedRequestIds)
            ->where('provider_id', '!=', $provider->id)
            ->update(['provider_id' => $provider->id]);
    }

    /**
     * @return array{total_technicians: int, active_bids: int, won_jobs: int, assigned_jobs: int, completed_jobs: int, total_net_earnings: float}
     */
    public function summary(User $provider): array
    {
        return [
            'total_technicians' => TechnicianProfile::where('provider_id', $provider->id)->count(),
            'active_bids' => ProviderBid::where('provider_id', $provider->id)->whereIn('status', ['submitted', 'under_negotiation'])->count(),
            'won_jobs' => ProviderBid::where('provider_id', $provider->id)->where('status', 'accepted')->count(),
            'assigned_jobs' => $this->assignments($provider)->where('status', 'assigned')->count(),
            'completed_jobs' => $this->assignments($provider)->where('status', 'completed')->count(),
            'total_net_earnings' => (float) ProviderEarning::where('provider_id', $provider->id)->sum('net_amount'),
        ];
    }

    /**
     * Monthly gross / fee / net totals (a single current-month row when there are no earnings yet).
     *
     * @return SupportCollection<int, mixed>
     */
    public function earningsTrend(User $provider): SupportCollection
    {
        $query = ProviderEarning::where('provider_id', $provider->id);

        if (DB::connection()->getDriverName() === 'sqlite') {
            $trend = $query->select(
                DB::raw('strftime("%m-%Y", created_at) as month'),
                DB::raw('SUM(gross_amount) as gross'),
                DB::raw('SUM(platform_fee) as fee'),
                DB::raw('SUM(net_amount) as net')
            )
                ->groupBy('month')
                ->get();
        } else {
            $trend = $query->select(
                DB::raw('DATE_FORMAT(created_at, "%b %Y") as month'),
                DB::raw('SUM(gross_amount) as gross'),
                DB::raw('SUM(platform_fee) as fee'),
                DB::raw('SUM(net_amount) as net')
            )
                ->groupBy('month')
                ->orderBy(DB::raw('MIN(created_at)'), 'asc')
                ->get();
        }

        if ($trend->isNotEmpty()) {
            return $trend;
        }

        return collect([[
            'month' => BusinessTime::now()->format('M Y'),
            'gross' => (float) ProviderEarning::where('provider_id', $provider->id)->sum('gross_amount'),
            'fee' => (float) ProviderEarning::where('provider_id', $provider->id)->sum('platform_fee'),
            'net' => (float) ProviderEarning::where('provider_id', $provider->id)->sum('net_amount'),
        ]]);
    }

    /**
     * @return array<string, int>
     */
    public function bidStatusDistribution(User $provider): array
    {
        $bids = fn () => ProviderBid::where('provider_id', $provider->id);

        return [
            'Accepted / Won' => $bids()->where('status', 'accepted')->count(),
            'Submitted / Active' => $bids()->where('status', 'submitted')->count(),
            'Under Negotiation' => $bids()->where('status', 'under_negotiation')->count(),
            'Rejected / Expired' => $bids()->whereIn('status', ['rejected', 'expired'])->count(),
        ];
    }

    /**
     * @return array<string, int>
     */
    public function jobStatusDistribution(User $provider): array
    {
        return [
            'Assigned' => $this->assignments($provider)->where('status', 'assigned')->count(),
            'Accepted' => $this->assignments($provider)->where('status', 'accepted')->count(),
            'In Progress' => $this->assignments($provider)->whereIn('status', ['arrived', 'inspecting', 'quoted', 'in_progress'])->count(),
            'Completed' => $this->assignments($provider)->where('status', 'completed')->count(),
        ];
    }

    /**
     * Newest invitations the provider has not acted on yet.
     *
     * @return Collection<int, ProviderJobRequest>
     */
    public function incomingRequests(User $provider, int $limit = 6): Collection
    {
        return ProviderJobRequest::has('serviceRequest')
            ->with(['serviceRequest.category', 'serviceRequest.service', 'serviceRequest.customer'])
            ->where('provider_id', $provider->id)
            ->whereIn('status', ['sent', 'viewed'])
            ->whereDoesntHave('serviceRequest.jobAssignments', fn (Builder $q) => $q->where('provider_id', $provider->id))
            ->latest()
            ->take($limit)
            ->get();
    }

    /**
     * @return Collection<int, JobAssignment>
     */
    public function recentAssignments(User $provider, int $limit = 5): Collection
    {
        return JobAssignment::has('serviceRequest')
            ->with(['serviceRequest', 'technician'])
            ->where('provider_id', $provider->id)
            ->latest()
            ->take($limit)
            ->get();
    }

    private function assignments(User $provider): Builder
    {
        return JobAssignment::where('provider_id', $provider->id);
    }
}
