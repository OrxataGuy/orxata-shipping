<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Http\Responses\LogoutResponse;
use App\Http\Responses\PasswordResetFailedResponse;
use App\Http\Responses\PasswordResetLinkResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetResponse;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, PasswordResetLinkResponse::class);
        $this->app->bind(FailedPasswordResetResponse::class, PasswordResetFailedResponse::class);
        $this->app->bind(LogoutResponseContract::class, LogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/Login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/ResetPassword', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/VerifyEmail', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/TwoFactorChallenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/ConfirmPassword'));
    }

    /**
     * Configure rate limiting. The IP is only reliable if TRUSTED_PROXIES is right.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by($this->emailKey($request).'|'.$request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);

        // Counted per account being accessed, so changing IP does not give more attempts.
        RateLimiter::for('two-factor', function (Request $request) {
            $account = $request->session()->get('login.id', $request->ip());

            return [
                Limit::perMinute(5)->by('minute|'.$account),
                Limit::perHour(20)->by('hour|'.$account),
            ];
        });

        RateLimiter::for('register', fn (Request $request) => [
            Limit::perHour(10)->by($request->ip()),
            Limit::perHour(3)->by($this->emailKey($request)),
        ]);

        RateLimiter::for('forgot-password', fn (Request $request) => [
            Limit::perHour(10)->by($request->ip()),
            Limit::perHour(3)->by($this->emailKey($request)),
        ]);

        RateLimiter::for('reset-password', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        // Every resend is an email to an address that nobody has confirmed yet.
        RateLimiter::for('verification', fn (Request $request) => Limit::perHour(10)->by($request->user()?->id));

        // Changing the email says if it is taken, so it must not be possible to try many.
        RateLimiter::for('profile', fn (Request $request) => Limit::perHour(10)->by($request->user()?->id));
    }

    /**
     * The email in the form, always written the same way.
     */
    private function emailKey(Request $request): string
    {
        $email = $request->input(Fortify::username());

        return is_string($email) ? Str::transliterate(Str::lower($email)) : '';
    }
}
