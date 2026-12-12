<?php

namespace App\Services;

use App\Enums\EmailOtpPurpose;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Session state for the customer web portal's sign-in steps.
 *
 * Customers finish every login and sign-up with an emailed 6-digit code (as in the app), so between the
 * password step and the code step the account waits in the session; only its id is stored there.
 */
class CustomerLoginFlow
{
    public const PENDING_KEY = 'customer_auth.pending';

    public const RESET_KEY = 'customer_auth.reset';

    public function __construct(private EmailOtpService $emailOtps) {}

    /**
     * Email a code to the customer and remember them until they enter it.
     *
     * @param  'login'|'register'  $purpose
     */
    public function startVerification(Request $request, User $customer, string $purpose, bool $remember): void
    {
        $this->emailOtps->send($customer, EmailOtpPurpose::Verification);

        $request->session()->put(self::PENDING_KEY, [
            'user_id' => $customer->id,
            'purpose' => $purpose,
            'remember' => $remember,
        ]);
    }

    /**
     * The customer waiting to enter their code, if any.
     */
    public function pendingCustomer(Request $request): ?User
    {
        $userId = $request->session()->get(self::PENDING_KEY.'.user_id');

        return $userId ? User::where('role', UserRole::Customer)->find($userId) : null;
    }

    /**
     * Sign the verified customer in and clear the pending state.
     *
     * @return 'login'|'register'
     */
    public function complete(Request $request, User $customer): string
    {
        $pending = $request->session()->pull(self::PENDING_KEY, []);

        if (! $customer->hasVerifiedEmail()) {
            $customer->markEmailAsVerified();
        }

        Auth::guard('web')->login($customer, (bool) ($pending['remember'] ?? false));
        $request->session()->regenerate();

        return $pending['purpose'] ?? 'login';
    }

    /**
     * End every web session, remembered login and app token of the account.
     */
    public function signOutEverywhere(User $user): void
    {
        $user->tokens()->delete();
        $user->setRememberToken(Str::random(60));
        $user->save();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        }
    }
}
