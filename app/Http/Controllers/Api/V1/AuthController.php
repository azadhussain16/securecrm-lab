<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use OpenApi\Attributes as OA;

class AuthController extends ApiController
{
    /** Token lifetime in minutes when sanctum.expiration is not configured. */
    public const DEFAULT_TOKEN_TTL = 480;

    #[OA\Post(
        path: '/api/v1/auth/login',
        summary: 'Issue an API token',
        tags: ['Authentication'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['email', 'password'],
            properties: [
                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'sales@acme.test'),
                new OA\Property(property: 'password', type: 'string', format: 'password', example: 'Demo@12345'),
                new OA\Property(property: 'device_name', type: 'string', example: 'burp-suite'),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Token issued', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'token', type: 'string'),
                new OA\Property(property: 'token_type', type: 'string', example: 'Bearer'),
                new OA\Property(property: 'expires_at', type: 'string', format: 'date-time'),
                new OA\Property(property: 'user', ref: '#/components/schemas/User'),
            ])),
            new OA\Response(response: 401, description: 'Invalid credentials', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Account inactive', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
            new OA\Response(response: 429, description: 'Too many attempts'),
        ],
    )]
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $throttleKey = 'api-login|'.Str::lower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return response()->json(['message' => 'Too many login attempts. Please try again later.'], 429);
        }

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 300);
            AuditLogger::event('api_login_failed', 'Failed API login attempt for '.$data['email'], null, [
                'user_id' => $user?->id,
                'organization_id' => $user?->organization_id,
            ]);

            return response()->json(['message' => 'These credentials do not match our records.'], 401);
        }

        if (! $user->is_active || ($user->organization && ! $user->organization->isActive())) {
            return response()->json(['message' => 'Your account is inactive. Please contact your administrator.'], 403);
        }

        RateLimiter::clear($throttleKey);

        $expiresAt = now()->addMinutes((int) (config('sanctum.expiration') ?: self::DEFAULT_TOKEN_TTL));
        $token = $user->createToken($data['device_name'] ?? 'api', ['*'], $expiresAt);

        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->saveQuietly();
        AuditLogger::event('api_login', 'API token issued ('.($data['device_name'] ?? 'api').')', $user);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
            'user' => new UserResource($user->load('organization')),
        ]);
    }

    #[OA\Post(
        path: '/api/v1/auth/logout',
        summary: 'Revoke the current API token',
        security: [['bearerAuth' => []]],
        tags: ['Authentication'],
        responses: [
            new OA\Response(response: 200, description: 'Token revoked'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ],
    )]
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
        AuditLogger::event('api_logout', 'API token revoked');

        return response()->json(['message' => 'Token revoked.']);
    }

    #[OA\Get(
        path: '/api/v1/auth/me',
        summary: 'The authenticated user',
        security: [['bearerAuth' => []]],
        tags: ['Authentication'],
        responses: [
            new OA\Response(response: 200, description: 'Current user', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', ref: '#/components/schemas/User'),
            ])),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ],
    )]
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load(['organization', 'teams']));
    }
}
