<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use App\Support\PasswordRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user()->load(['organization', 'teams', 'roles']);

        return view('profile.show', [
            'user' => $user,
            'tokens' => $user->tokens()->latest()->get(['id', 'name', 'last_used_at', 'created_at']),
            'logins' => \App\Models\AuditLog::where('user_id', $user->id)->whereIn('event', ['login', 'logout', 'login_failed', 'password_changed'])
                ->latest('created_at')->limit(10)->get(),
        ]);
    }

    /** Users may edit their own contact details only — not email, role or organization. */
    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:50'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:1000'],
        ]);

        $request->user()->update($data);

        return $this->respond($request, 'Profile updated.');
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => array_merge(PasswordRules::strong(), ['different:current_password']),
        ]);

        $user = $request->user();
        $user->forceFill([
            'password' => $request->input('password'),
            'password_changed_at' => now(),
        ])->save();

        // Invalidate the user's sessions on other devices.
        Auth::logoutOtherDevices($request->input('password'));
        $request->session()->regenerate();
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();

        AuditLogger::event('password_changed', 'User changed their password', $user);

        return $this->respond($request, 'Password changed. Other sessions have been signed out.');
    }
}
