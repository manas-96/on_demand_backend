<?php

namespace App\Http\Controllers\Provider;

use App\Exceptions\ProviderActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\SendPartnerOfferRequest;
use App\Services\Provider\PartnerOffers;
use App\Services\Provider\ProviderRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Partner jobs on the provider web panel: companies offer jobs to independent pros; pros answer on Job Offers.
 */
class PartnerOfferController extends Controller
{
    public function __construct(
        private readonly PartnerOffers $offers,
        private readonly ProviderRequests $requests,
    ) {}

    public function store(SendPartnerOfferRequest $request, int $id): RedirectResponse
    {
        $jobRequest = $this->requests->findJobRequest($request->user(), $id);

        try {
            $sent = $this->offers->send($request->user(), $jobRequest->serviceRequest, $request->validated('pro_ids'), $request->terms());
        } catch (ProviderActionException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', $sent->count() === 1 ? 'Offer sent.' : "Offer sent to {$sent->count()} pros. The first to accept gets the job.");
    }

    public function withdraw(Request $request, int $offer): RedirectResponse
    {
        try {
            $this->offers->withdraw($request->user(), $offer);
        } catch (ProviderActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Offer withdrawn.');
    }

    public function inbox(Request $request): View
    {
        return view('provider.job-offers.index', [
            'offers' => $this->offers->inbox($request->user()),
            'canWorkJobs' => $request->user()->canWorkJobs(),
        ]);
    }

    public function accept(Request $request, int $offer): RedirectResponse
    {
        try {
            $this->offers->accept($request->user(), $offer);
        } catch (ProviderActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Job accepted. Open it in the technician app to start.');
    }

    public function decline(Request $request, int $offer): RedirectResponse
    {
        try {
            $this->offers->decline($request->user(), $offer);
        } catch (ProviderActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Offer declined.');
    }
}
