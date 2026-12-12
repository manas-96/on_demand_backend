<?php

namespace App\Enums;

enum EmailOtpCheck: string
{
    case Valid = 'valid';
    case Expired = 'expired';
    case TooManyAttempts = 'too_many_attempts';
    case Invalid = 'invalid';

    /**
     * The message shown to the user for a failed check.
     */
    public function message(): string
    {
        return match ($this) {
            self::Valid => 'Code verified.',
            self::Expired => 'Verification code has expired. Please request a new code.',
            self::TooManyAttempts => 'Maximum verification attempts exceeded. Please request a new code.',
            self::Invalid => 'Invalid verification code. Please check and try again.',
        };
    }
}
