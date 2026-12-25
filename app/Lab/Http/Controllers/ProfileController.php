<?php

namespace App\Lab\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ProfileController as SecureProfileController;
use App\Lab\Lab;
use App\Services\AuditLogger;
use App\Support\Roles;
use Illuminate\Http\Request;

/**
 * SECURITY LAB – vulnerable profile endpoints.
 * Secure counterpart: App\Http\Controllers\ProfileController.
 */
class ProfileController extends Controller
{
    /**
     * SCL-AUTHZ-04: an optional "role" parameter is honoured.
     * SCL-CSRF-01: the route is registered without CSRF verification.
     */
    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:50'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'role' => ['sometimes', 'string'],
        ]);

        $user = $request->user();
        $user->update(collect($data)->except('role')->all());

        if (! empty($data['role']) && array_key_exists($data['role'], Roles::LABELS)) {
            $user->syncRoles([$data['role']]);
        }

        return $this->respond($request, 'Profile updated.');
    }

    /** SCL-AUTH-01: any password of 4+ characters is accepted. */
    public function password(Request $request)
    {
        if (! Lab::active('auth_weak_password_policy')) {
            return app(SecureProfileController::class)->password($request);
        }

        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:4', 'confirmed'],
        ]);

        $user = $request->user();
        $user->forceFill(['password' => $request->input('password'), 'password_changed_at' => now()])->save();
        AuditLogger::event('password_changed', 'User changed their password', $user);

        return $this->respond($request, 'Password changed.');
    }
}
