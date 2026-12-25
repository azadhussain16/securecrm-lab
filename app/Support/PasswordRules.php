<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

class PasswordRules
{
    /** Secure baseline password policy. */
    public static function strong(bool $confirmed = true): array
    {
        $rules = ['required', 'string', 'max:128', Password::min(10)->mixedCase()->numbers()->symbols()];

        if ($confirmed) {
            $rules[] = 'confirmed';
        }

        return $rules;
    }
}
