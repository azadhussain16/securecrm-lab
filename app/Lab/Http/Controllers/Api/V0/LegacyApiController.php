<?php

namespace App\Lab\Http\Controllers\Api\V0;

use App\Lab\Lab;
use Closure;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * SECURITY LAB – base controller for the legacy v0 API.
 *
 * SCL-API-06: exceptions are rendered with internals (class, message, SQL,
 * file, line, trace) while the verbose_errors toggle is on.
 */
abstract class LegacyApiController
{
    protected function guarded(Closure $callback): mixed
    {
        try {
            return $callback();
        } catch (ValidationException $e) {
            return response()->json(['error' => 'validation_failed', 'messages' => $e->errors()], 422);
        } catch (Throwable $e) {
            return $this->renderError($e);
        }
    }

    protected function renderError(Throwable $e): JsonResponse
    {
        $status = $e instanceof ModelNotFoundException ? 404 : (method_exists($e, 'getStatusCode') ? $e->getStatusCode() : 500);

        if (! Lab::active('verbose_errors')) {
            return response()->json(['error' => $status === 404 ? 'not_found' : 'server_error'], $status);
        }

        // VULNERABLE: internal details disclosed to the client.
        return response()->json([
            'error' => class_basename($e),
            'exception' => get_class($e),
            'message' => $e->getMessage(),
            'sql' => method_exists($e, 'getSql') ? $e->getSql() : null,
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => collect($e->getTrace())->take(10)->map(fn ($f) => ($f['file'] ?? '?').':'.($f['line'] ?? '?').' '.($f['class'] ?? '').($f['type'] ?? '').($f['function'] ?? ''))->all(),
            'php' => PHP_VERSION,
            'framework' => 'Laravel '.app()->version(),
        ], $status);
    }
}
