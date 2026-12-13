<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Responses\LoginResponse;
use App\Http\Responses\PasswordResetLinkResponse;
use App\Http\Responses\RegisterResponse;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse as FailedContract;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse as SuccessfulContract;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

/**
 * Fortify — public login + forgot password.
 *
 * Registration lives in Fortify too (organiser / speaker accounts),
 * but the speaker PROFILE is created only through the verification
 * application flow — registering an account never makes anyone
 * "verified". No two-factor, no passkeys.
 *
 * Fortify's own routes are NOT used: Fortify::ignoreRoutes() runs
 * here and routes/web.php registers the auth routes explicitly
 * (with throttles on the reset routes, which Fortify ships without).
 *
 * Admins are REJECTED at /login: the admin logs in only at the
 * dedicated admin page under the ADMIN_PATH slug.
 */
class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Fortify::ignoreRoutes();

        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(RegisterResponseContract::class, RegisterResponse::class);
        $this->app->singleton(SuccessfulContract::class, PasswordResetLinkResponse::class);
        $this->app->singleton(FailedContract::class, PasswordResetLinkResponse::class);
    }

    public function boot(): void
    {
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::registerView(fn () => view('auth.register'));
        Fortify::requestPasswordResetLinkView('auth.forgot-password');
        Fortify::resetPasswordView('auth.reset-password');
        Fortify::confirmPasswordView('auth.confirm-password');
        Fortify::verifyEmailView('auth.verify-email');

        // Bengali verification mail (the framework default is English).
        \Illuminate\Auth\Notifications\VerifyEmail::toMailUsing(
            function ($notifiable, string $url) {
                return (new \Illuminate\Notifications\Messages\MailMessage)
                    ->subject('আলোচক — ইমেইল যাচাই করুন')
                    ->line('আসসালামু আলাইকুম,')
                    ->line('আপনার আলোচক অ্যাকাউন্টের ইমেইল যাচাই করতে নিচের বাটনে ক্লিক করুন। বুকিং অনুরোধ ও যাচাই আবেদনের আগে ইমেইল যাচাই করা দরকার।')
                    ->action('ইমেইল যাচাই করুন', $url)
                    ->line('আপনি এই অ্যাকাউন্ট খোলেননি হলে এই ইমেইল উপেক্ষা করুন — কোনো ব্যবস্থা নেওয়ার দরকার নেই।');
            }
        );

        // Bengali password-reset mail (framework default is English).
        \Illuminate\Auth\Notifications\ResetPassword::toMailUsing(
            function ($notifiable, string $token) {
                $url = url(route('password.reset', [
                    'token' => $token,
                    'email' => $notifiable->getEmailForPasswordReset(),
                ], false));

                return (new \Illuminate\Notifications\Messages\MailMessage)
                    ->subject('আলোচক — পাসওয়ার্ড বদলান')
                    ->line('আসসালামু আলাইকুম,')
                    ->line('আপনার আলোচক অ্যাকাউন্টের পাসওয়ার্ড বদলানোর অনুরোধ এসেছে। নিচের বাটনে ক্লিক করে নতুন পাসওয়ার্ড দিন।')
                    ->action('পাসওয়ার্ড বদলান', $url)
                    ->line('এই লিংকটি ৬০ মিনিট পর্যন্ত কাজ করবে। আপনি অনুরোধ না করে থাকলে এই ইমেইল উপেক্ষা করুন — আপনার পাসওয়ার্ড আগেরটাই থাকবে।');
            }
        );

        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', $request->input('email'))->first();

            if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
                return null;
            }

            if ($user->isDisabled()) {
                throw ValidationException::withMessages([
                    'email' => 'আপনার অ্যাকাউন্টটি নিষ্ক্রিয় করা হয়েছে — প্রয়োজনে অ্যাডমিনের সঙ্গে যোগাযোগ করুন।',
                ]);
            }

            if ($user->isAdmin()) {
                throw ValidationException::withMessages([
                    'email' => __('ui.auth.admin_separate_login'),
                ]);
            }

            return $user;
        });

        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request));
        });

        RateLimiter::for('password-reset', function (Request $request) {
            return Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request));
        });
    }
}
