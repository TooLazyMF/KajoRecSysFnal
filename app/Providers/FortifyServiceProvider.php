<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Responses\LoginResponse;
use App\Models\User;
use App\Support\SensitiveLookup;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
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
        Fortify::confirmPasswordsUsing(
            fn (User $user, ?string $password): bool => is_string($password)
                && Hash::check($password, $user->getAuthPassword())
        );
        Fortify::authenticateUsing(function (Request $request): ?User {
            $credentials = $request->only(Fortify::username(), 'password');
            $provider = Auth::getProvider();
            $username = trim((string) $request->input(Fortify::username()));
            $user = filled($username)
                ? User::query()
                    ->where('email_lookup_hash', SensitiveLookup::hash('email', $username))
                    ->first()
                : null;

            // Teacher and counselor accounts may also sign in by their imported account name.
            if (! $user instanceof User && filled($request->input(Fortify::username()))) {
                $teacherMatches = User::query()
                    ->where('role', 'teacher')
                    ->where('name_lookup_hash', SensitiveLookup::hash('name', $username))
                    ->first();

                if ($teacherMatches instanceof User
                    && $provider->validateCredentials($teacherMatches, $credentials)
                    && $teacherMatches->is_active) {
                    return $teacherMatches;
                }
            }

            if (! $user instanceof User && filled($request->input(Fortify::username()))) {
                $counselorMatches = User::query()
                    ->where('role', 'guidance_counselor')
                    ->where('name_lookup_hash', SensitiveLookup::hash('name', $username))
                    ->first();

                if ($counselorMatches instanceof User
                    && $provider->validateCredentials($counselorMatches, $credentials)
                    && $counselorMatches->is_active) {
                    return $counselorMatches;
                }
            }

            if ($user instanceof User
                && $provider->validateCredentials($user, $credentials)
                && $user->is_active) {
                return $user;
            }

            return null;
        });
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => $this->redirectToLandingPanel($request, 'login'));
        // Keep the verification step in the main login experience so users do not
        // get sent to a separate page after signing in with an unverified account.
        Fortify::verifyEmailView(fn (Request $request) => redirect()->route('home')
            ->with('email_verification_modal', true));
        Fortify::twoFactorChallengeView(fn () => view('pages::auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('pages::auth.confirm-password'));
        Fortify::registerView(fn (Request $request) => $this->redirectToLandingPanel($request, 'register'));
        Fortify::resetPasswordView(fn () => view('pages::auth.reset-password'));
        Fortify::requestPasswordResetLinkView(fn () => view('pages::auth.forgot-password'));
    }

    private function redirectToLandingPanel(Request $request, string $panel): RedirectResponse
    {
        // The landing page replaces Fortify's standalone forms, so preserve their flashed form state.
        $errors = $request->session()->get('errors', []);

        if ($errors instanceof ViewErrorBag) {
            $errors = $errors->getBag('default');
        }

        return redirect()->route('home', ['panel' => $panel])
            ->withErrors($errors)
            ->withInput($request->session()->get('_old_input', []));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)
                ->by($throttleKey)
                ->response(function (Request $request, array $headers) {
                    return redirect()->back()
                        ->withErrors(['email' => 'Too many login attempts. Please wait a minute before trying again.'])
                        ->withInput($request->only(Fortify::username()));
                });
        });

        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');

            return Limit::perMinute(10)->by(
                ($credentialId ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });
    }
}
