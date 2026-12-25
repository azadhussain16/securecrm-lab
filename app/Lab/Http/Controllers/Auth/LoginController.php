<?php

namespace App\Lab\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Lab\Lab;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * SECURITY LAB – vulnerable login / logout.
 * Secure counterpart: App\Http\Controllers\Auth\LoginController.
 */
class LoginController extends Controller
{
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        // SCL-AUTH-03: no RateLimiter, no lockout.
        // SCL-ADD-03: failed attempts are not written to the audit log.
        $user = User::where('email', $credentials['email'])->first();

        if (Lab::active('auth_user_enumeration')) {
            // SCL-AUTH-02: distinct messages reveal whether the account exists.
            if (! $user) {
                throw ValidationException::withMessages(['email' => 'No account found with that email address.']);
            }
            if (! Hash::check($credentials['password'], $user->password)) {
                throw ValidationException::withMessages(['password' => 'Incorrect password.']);
            }
        } elseif (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        if (! $user->is_active || ($user->organization && ! $user->organization->isActive())) {
            throw ValidationException::withMessages(['email' => 'Your account is inactive. Please contact your administrator.']);
        }

        if (Lab::active('auth_session_fixation')) {
            // SCL-AUTH-05: the user is attached to the EXISTING session; the
            // session ID is never regenerated (Auth::login() would migrate it).
            $guard = Auth::guard('web');
            $request->session()->put($guard->getName(), $user->getAuthIdentifier());
            $guard->setUser($user);
        } else {
            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();
        }

        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->saveQuietly();
        AuditLogger::event('login', 'User logged in', $user);

        // SCL-ADD-01: post-login redirect target taken verbatim from user input.
        if (Lab::active('open_redirect') && $request->filled('redirect')) {
            return redirect()->away($request->input('redirect'));
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        AuditLogger::event('logout', 'User logged out');

        if (! Lab::active('auth_weak_logout')) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('success', 'You have been signed out.');
        }

        // SCL-AUTH-06: the browser is simply handed a fresh, empty session ID.
        // The old server-side session record (still authenticated) is never
        // destroyed, so a captured session cookie can be replayed after logout.
        $request->session()->flush();
        $request->session()->migrate(false);

        return redirect()->route('login')->with('success', 'You have been signed out.');
    }
}
