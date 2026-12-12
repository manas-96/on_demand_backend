<?php

namespace App\Http\Controllers\Customer;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Services\CustomerLoginFlow;
use App\Services\CustomerPortalPreview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class CustomerProfileController extends Controller
{
    public function edit(): View
    {
        // Notification preferences have no storage yet; they still come from the design preview.
        return view('customer.account.profile', CustomerPortalPreview::profile());
    }

    public function update(Request $request): RedirectResponse
    {
        $customer = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50', Rule::unique('users', 'phone')->where('role', UserRole::Customer->value)->ignore($customer->id)],
        ], [
            'phone.unique' => 'Another customer account already uses this phone number.',
        ]);

        $customer->update($validated);

        return back()->with('status', 'Profile saved.');
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
        ], [
            'avatar.max' => 'The photo must be 2 MB or smaller.',
        ]);

        $customer = $request->user();
        $this->deleteStoredAvatar($customer->avatar);

        $customer->update(['avatar' => $request->file('avatar')->store('avatars', 'public')]);

        return back()->with('status', 'Photo updated.');
    }

    public function destroyAvatar(Request $request): RedirectResponse
    {
        $customer = $request->user();
        $this->deleteStoredAvatar($customer->avatar);

        $customer->update(['avatar' => null]);

        return back()->with('status', 'Photo removed.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'Your current password is incorrect.',
            'password.different' => 'Choose a password different from your current one.',
        ]);

        $request->user()->update(['password' => Hash::make($validated['password'])]);

        return back()->with('status', 'Password updated.');
    }

    /**
     * Sign out of the web portal and the mobile app on every device, this one included.
     */
    public function logoutEverywhere(Request $request, CustomerLoginFlow $loginFlow): RedirectResponse
    {
        $loginFlow->signOutEverywhere($request->user());

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('customer.login')->with('status', 'You have been logged out on all devices.');
    }

    /**
     * Only files we stored are deleted; an avatar saved as an external URL is left alone.
     */
    private function deleteStoredAvatar(?string $avatar): void
    {
        if ($avatar && ! Str::startsWith($avatar, ['http://', 'https://'])) {
            Storage::disk('public')->delete($avatar);
        }
    }
}
