<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    use AuthorizesRequests;

    /** Respond to AJAX requests with JSON and to classic form posts with a redirect. */
    protected function respond(Request $request, string $message, ?string $redirect = null, array $data = []): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(array_filter(['message' => $message, 'redirect' => $redirect] + $data, fn ($v) => $v !== null));
        }

        return ($redirect ? redirect($redirect) : back())->with('success', $message);
    }

    /** Apply a whitelisted sort column / direction from the query string. */
    protected function applySort($query, Request $request, array $allowed, string $default, string $defaultDir = 'desc')
    {
        $sort = in_array($request->query('sort'), $allowed, true) ? $request->query('sort') : $default;
        $dir = $request->query('dir') === 'asc' ? 'asc' : ($request->query('dir') === 'desc' ? 'desc' : $defaultDir);

        return $query->orderBy($sort, $dir);
    }
}
