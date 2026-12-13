<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/**
 * Public registration: organiser or speaker account.
 * A speaker account is NOT a verified profile — verification only
 * happens through the application flow (VerificationApplication).
 */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => $this->passwordRules(),
            'role' => ['required', Rule::in(['organiser', 'speaker'])],
            'phone' => ['nullable', 'string', 'max:20'],
            // Honeypot: invisible to people, bots fill it in.
            'website' => ['prohibited'],
        ], [
            'website.prohibited' => 'ফরমটি আবার যাচাই করে পাঠান।',
        ])->validate();

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
            'role' => $input['role'],
            // Phone is private: it is never shown publicly, only used
            // for booking contact after confirmation.
            'phone' => $input['phone'] ?? null,
        ]);
    }
}
