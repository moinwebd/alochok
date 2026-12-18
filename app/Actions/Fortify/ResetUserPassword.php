<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

/**
 * Validate and reset a forgotten password.
 *
 * Uses the same strong rule as representative registration
 * (RepRegistrationController) and the admin profile page:
 * at least 8 characters, letters and numbers.
 */
class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        $user->forceFill([
            'password' => Hash::make($input['password']),
        ])->save();

        // A reset usually means the old password may be compromised:
        // cut every existing session for this user (the reset itself
        // happens as a guest, so there is no current session to keep;
        // Fortify separately rotates the remember token). Sessions
        // live in the database driver (SESSION_DRIVER=database), so
        // deleting the rows logs those devices out immediately —
        // especially important for the admin account.
        $sessionTable = config('session.table', 'sessions');
        if (Schema::hasTable($sessionTable)) {
            DB::table($sessionTable)->where('user_id', $user->id)->delete();
        }
    }
}
