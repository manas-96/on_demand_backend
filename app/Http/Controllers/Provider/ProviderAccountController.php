<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\UpdateProviderPasswordRequest;
use App\Http\Requests\Provider\UpdateProviderProfileRequest;
use App\Services\Provider\ProviderAccount;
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

        return view('provider.profile.index', compact('user', 'providerProfile', 'activeTab'));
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
}
