<?php

namespace App\Enums;

enum EmailOtpPurpose: string
{
    case Verification = 'verification';
    case PasswordReset = 'password_reset';
}
