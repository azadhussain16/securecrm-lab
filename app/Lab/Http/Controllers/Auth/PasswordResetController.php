<?php

namespace App\Lab\Http\Controllers\Auth;

use App\Http\Controllers\Auth\PasswordResetController as SecurePasswordResetController;
use App\Http\Controllers\Controller;
use App\Lab\Lab;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * SECURITY LAB (SCL-AUTH-04, SCL-AUTH-02, SCL-AUTH-01, SCL-ADD-04) –
 * insecure password reset. Secure counterpart:
 * App\Http\Controllers\Auth\PasswordResetController.
 */
class PasswordResetController extends Controller
{
    public function email(Request $request)
    {
        if (! Lab::active('auth_insecure_reset')) {
            return app(SecurePasswordResetController::class)->email($request);
        }

        $request->validate(['email' => ['required', 'email', 'max:255']]);
        $email = Str::lower($request->input('email'));
        $user = User::where('email', $email)->first();

        if (! $user) {
            // SCL-AUTH-02: reveals that the account does not exist.
            return back()->withInput()->withErrors(['email' => "We can't find a user with that email address."]);
        }

        // Predictable token: derived from the email and the current hour.
        $token = substr(md5($email.date('YmdH')), 0, 12);

        // Stored in plain text, no expiry enforced.
        DB::table('password_reset_tokens')->updateOrInsert(['email' => $email], ['token' => $token, 'created_at' => now()]);

        // Link built from the attacker-controllable Host header.
        $link = $request->getSchemeAndHttpHost().'/reset-password/'.$token.'?email='.urlencode($email);

        // "Mail" is written to the application log, including the token (SCL-ADD-04).
        Log::info("Password reset requested for {$email}. Token: {$token}. Link: {$link}");

        return back()->with('status', 'We have emailed your password reset link.');
    }

    public function reset(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request)
    {
        if (! Lab::active('auth_insecure_reset')) {
            return app(SecurePasswordResetController::class)->update($request);
        }

        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            // SCL-AUTH-01: weak password rule.
            'password' => ['required', 'string', 'min:4', 'confirmed'],
        ]);

        $email = Str::lower($request->input('email'));
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        // Plain comparison, no expiry check, token is not deleted (reusable).
        if (! $record || $record->token !== $request->input('token')) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'This password reset token is invalid.']);
        }

        $user = User::where('email', $email)->firstOrFail();
        $user->forceFill(['password' => $request->input('password'), 'password_changed_at' => now()])->save();
        AuditLogger::event('password_reset', 'Password reset completed', $user);

        return redirect()->route('login')->with('success', 'Your password has been reset. Please sign in.');
    }
}
