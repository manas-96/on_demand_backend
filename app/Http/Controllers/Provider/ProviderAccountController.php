<?php

namespace App\Http\Controllers\Provider;

use App\Exceptions\ProviderActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\UpdateProviderPasswordRequest;
use App\Http\Requests\Provider\UpdateProviderProfileRequest;
use App\Http\Requests\Provider\UpgradeToCompanyRequest;
use App\Services\Provider\ProviderAccount;
use App\Services\Provider\ProviderRegistration;
use App\Services\Provider\ProviderTechnicians;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProviderAccountController extends Controller
{
    public function __construct(private ProviderAccount $account) {}

    public function show(Request $request): View
    {
        $user = $request->user();
        $providerProfile = $this->account->profile($user);
        $activeTab = $request->get('tab', 'profile');
        $doesJobs = $user->hasSelfTechnicianProfile();

        return view('provider.profile.index', compact('user', 'providerProfile', 'activeTab', 'doesJobs'));
    }

    public function update(UpdateProviderProfileRequest $request): RedirectResponse
    {
        $this->account->update($request->user(), $request->validated());

        return back()->with('success', 'Company profile and account details updated successfully.');
    }

    public function updatePassword(UpdateProviderPasswordRequest $request): RedirectResponse
    {
        $this->account->updatePassword($request->user(), $request->validated('password'));

        return redirect()->route('provider.profile.show', ['tab' => 'password'])
            ->with('success', 'Password updated successfully.');
    }

    /**
     * An independent pro starts hiring: switch the account to a company so they can add technicians.
     */
    public function upgradeToCompany(UpgradeToCompanyRequest $request, ProviderRegistration $registration): RedirectResponse
    {
        $registration->upgradeToCompany(
            $request->user()->providerProfile,
            $request->validated('company_name'),
            $request->validated('business_registration'),
            $request->documents(),
        );

        return redirect()->route('provider.technicians.index')
            ->with('success', 'Your account is now a company. You can add technicians to your team.');
    }

    /**
     * Switch "I also do jobs" on or off from the profile page.
     */
    public function updateSelfTechnician(Request $request, ProviderTechnicians $technicians): RedirectResponse
    {
        $validated = $request->validate(['enabled' => ['required', 'boolean']]);

        try {
            if ($validated['enabled']) {
                $technicians->enableSelf($request->user());
            } else {
                $technicians->disableSelf($request->user());
            }
        } catch (ProviderActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $validated['enabled']
            ? 'You can now assign jobs to yourself and work them in the mobile app.'
            : 'You will no longer be assigned jobs.');
    }
}
