<?php

namespace App\Lab\Http\Controllers\Api\V0;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * SECURITY LAB – legacy authentication & public endpoints.
 */
class AuthController extends LegacyApiController
{
    /** SCL-AUTH-02 / SCL-AUTH-03 / SCL-API-05: enumeration-friendly, unthrottled, non-expiring tokens. */
    public function login(Request $request)
    {
        return $this->guarded(function () use ($request) {
            $user = User::where('email', (string) $request->input('email'))->first();

            if (! $user) {
                return response()->json(['error' => 'user_not_found', 'message' => 'No account exists for this email address.'], 404);
            }
            if (! Hash::check((string) $request->input('password'), $user->password)) {
                return response()->json(['error' => 'invalid_password', 'message' => 'The password is incorrect.'], 401);
            }
            if (! $user->is_active) {
                return response()->json(['error' => 'inactive', 'message' => 'This account is deactivated.'], 403);
            }

            $token = $user->createToken($request->input('device_name', 'legacy-client'));
            $token->accessToken->forceFill(['expires_at' => null])->save();

            return response()->json([
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => null,
                'user' => $user->load('roles')->toArray(),
            ]);
        });
    }

    /** SCL-API-01 / SCL-API-02: unauthenticated statistics including organization API keys. */
    public function stats()
    {
        return $this->guarded(function () {
            $orgs = Organization::withCount(['users', 'clients', 'leads', 'opportunities'])->orderBy('id')->get()
                ->map(fn ($o) => $o->makeVisible('api_key')->toArray());

            return response()->json([
                'generated_at' => now()->toIso8601String(),
                'organizations' => $orgs,
                'totals' => ['organizations' => $orgs->count(), 'users' => User::count()],
            ]);
        });
    }

    /** SCL-AUTH-02 / SCL-API-01: unauthenticated account existence check. */
    public function check(Request $request)
    {
        return $this->guarded(fn () => response()->json([
            'email' => (string) $request->query('email'),
            'exists' => User::where('email', (string) $request->query('email'))->exists(),
        ]));
    }
}
