<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\DemoAccounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Secure baseline login / logout.
 */
class LoginController extends Controller
{
    public const MAX_ATTEMPTS = 5;

    public function show(): View
    {
        return view('auth.login', ['demoAccounts' => DemoAccounts::forLoginPage()]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            AuditLogger::event('login_locked', 'Login throttled for '.$credentials['email'], null, ['user_id' => null]);

            throw ValidationException::withMessages([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 300);
            $this->logFailure($credentials['email']);

            // Generic message: does not reveal whether the account exists.
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->is_active || ($user->organization && ! $user->organization->isActive())) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'Your account is inactive. Please contact your administrator.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
        $this->recordLogin($request, $user);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        AuditLogger::event('logout', 'User logged out');

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been signed out.');
    }

    protected function recordLogin(Request $request, User $user): void
    {
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->saveQuietly();
        AuditLogger::event('login', 'User logged in', $user);
    }

    protected function logFailure(string $email): void
    {
        $user = User::where('email', $email)->first();
        AuditLogger::event('login_failed', 'Failed login attempt for '.$email, null, [
            'user_id' => $user?->id,
            'organization_id' => $user?->organization_id,
        ]);
    }
}
