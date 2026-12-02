<?php

namespace App\Services;

use App\Enums\EmailOtpCheck;
use App\Enums\EmailOtpPurpose;
use App\Models\EmailOtp;
use App\Models\User;
use App\Notifications\ResetPasswordOtpNotification;
use App\Notifications\VerifyEmailOtpNotification;
use Illuminate\Support\Facades\Log;

/**
 * Issues and checks the 6-digit email codes used for sign-up, customer login and password reset.
 * Shared by the mobile API and the customer web portal so both follow the same rules.
 */
class EmailOtpService
{
    public const EXPIRES_IN_MINUTES = 10;

    public const RESEND_COOLDOWN_SECONDS = 60;

    public const MAX_ATTEMPTS = 5;

    /**
     * Replace any open code for the account with a fresh one and email it.
     */
    public function send(User $user, EmailOtpPurpose $purpose): void
    {
        $otp = (string) random_int(100000, 999999);

        EmailOtp::forUser($user)->delete();

        EmailOtp::create([
            'email' => $user->email,
            'role' => $user->role->value,
            'otp' => $otp,
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::EXPIRES_IN_MINUTES),
        ]);

        if (app()->environment('local')) {
            Log::info("{$purpose->value} OTP for {$user->email} ({$user->role->value}): {$otp}");
        }

        try {
            $user->notify($purpose === EmailOtpPurpose::PasswordReset
                ? new ResetPasswordOtpNotification($otp)
                : new VerifyEmailOtpNotification($otp));
        } catch (\Throwable $e) {
            Log::error("Failed to send {$purpose->value} OTP email to {$user->email}: {$e->getMessage()}");
        }
    }

    /**
     * Seconds left before another code may be sent (0 when a new one is allowed).
     */
    public function secondsUntilResend(User $user): int
    {
        $existing = EmailOtp::forUser($user)->first();

        if (! $existing?->created_at) {
            return 0;
        }

        return max(0, self::RESEND_COOLDOWN_SECONDS - (int) $existing->created_at->diffInSeconds(now()));
    }

    /**
     * Check a submitted code. A valid, expired or exhausted code is consumed; a wrong one costs an attempt.
     */
    public function check(User $user, string $code): EmailOtpCheck
    {
        $otpRecord = EmailOtp::forUser($user)->first();

        if (! $otpRecord || now()->isAfter($otpRecord->expires_at)) {
            $otpRecord?->delete();

            return EmailOtpCheck::Expired;
        }

        if ($otpRecord->attempts >= self::MAX_ATTEMPTS) {
            $otpRecord->delete();

            return EmailOtpCheck::TooManyAttempts;
        }

        if (! hash_equals($otpRecord->otp, $code)) {
            $otpRecord->increment('attempts');

            return EmailOtpCheck::Invalid;
        }

        $otpRecord->delete();

        return EmailOtpCheck::Valid;
    }

    /**
     * Mask an email for display, e.g. "jordan.lee@example.com" → "jo•••@example.com".
     */
    public static function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($local, 0, 2).'•••@'.$domain;
    }
}
