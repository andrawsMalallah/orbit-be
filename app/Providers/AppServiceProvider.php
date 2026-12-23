<?php

namespace App\Providers;

use App\Mail\BrevoTransport;
use App\Mail\ResetPasswordLink;
use App\Models\User;
use App\Services\FrontendUrlService;
use App\Services\SiteSettingService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('login', function (Request $request) {
            return [
                Limit::perMinute(5)->by('login-visitor:'.$this->visitorIp($request)),
                // Stops one account being guessed from many addresses at once. It is looser
                // than the visitor limit so a stranger can't easily lock the owner out.
                Limit::perMinute(10)->by('login-email:'.$this->emailKey($request)),
            ];
        });

        RateLimiter::for('contact', function (Request $request) {
            return Limit::perMinute(3)->by('contact-visitor:'.$this->visitorIp($request));
        });

        // Each "Forgot password?" can send an email, so it is limited more tightly than login.
        RateLimiter::for('password-reset', function (Request $request) {
            return [
                Limit::perMinute(3)->by('reset-visitor:'.$this->visitorIp($request)),
                Limit::perHour(10)->by('reset-email:'.$this->emailKey($request)),
            ];
        });

        Mail::extend('brevo', fn () => new BrevoTransport((string) config('services.brevo.key')));

        ResetPassword::toMailUsing(function (User $user, string $token) {
            return (new ResetPasswordLink(
                resetUrl: $this->resetPasswordUrl($user, $token),
                minutesValid: (int) config('auth.passwords.users.expire'),
                siteName: $this->app->make(SiteSettingService::class)->siteName(),
            ))->to($user->email);
        });
    }

    /** The reset page lives in the dashboard, on the first address in FRONTEND_URL. */
    private function resetPasswordUrl(User $user, string $token): string
    {
        $frontendUrl = $this->app->make(FrontendUrlService::class)->primary();

        return $frontendUrl.'/dashboard/reset-password?'.http_build_query([
            'token' => $token,
            'email' => $user->email,
        ]);
    }

    private function visitorIp(Request $request): string
    {
        $header = config('orbit.client_ip_header');
        $headerIp = $header ? $request->header($header) : null;

        return filter_var($headerIp, FILTER_VALIDATE_IP) ?: (string) $request->ip();
    }

    private function emailKey(Request $request): string
    {
        $email = $request->input('email');

        return hash('sha256', is_string($email) ? Str::lower(trim($email)) : '');
    }
}
