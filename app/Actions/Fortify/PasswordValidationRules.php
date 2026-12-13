<?php

namespace App\Actions\Fortify;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Validation\Rules\Password;

trait PasswordValidationRules
{
    /**
     * Get the validation rules used to validate passwords.
     *
     * @return array<int, Rule|array<mixed>|string>
     */
    protected function passwordRules(): array
    {
        // One rule everywhere a password is set (register, reset,
        // update): at least 8 characters, letters and numbers.
        // No uncompromised() check: it needs a network call to an
        // external API and could block password resets offline —
        // noted as pending in the audit fix report.
        return ['required', 'string', Password::min(8)->letters()->numbers(), 'confirmed'];
    }
}
