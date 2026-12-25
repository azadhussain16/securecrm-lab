<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    protected static bool $muted = false;

    /** Suppress audit writes (bulk seeding). */
    public static function muted(callable $callback): mixed
    {
        $previous = static::$muted;
        static::$muted = true;
        try {
            return $callback();
        } finally {
            static::$muted = $previous;
        }
    }

    public static function model(string $event, Model $model, array $old, array $new): void
    {
        if (static::$muted) {
            return;
        }

        static::write($event, [
            'organization_id' => $model->organization_id ?? ($model instanceof \App\Models\Organization ? $model->id : null),
            'auditable_type' => $model->getMorphClass(),
            'auditable_id' => $model->getKey(),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'description' => ucfirst($event).' '.class_basename($model).' #'.$model->getKey(),
        ]);
    }

    public static function event(string $event, string $description, ?User $user = null, array $extra = []): void
    {
        if (static::$muted) {
            return;
        }

        $user ??= Auth::user();

        static::write($event, array_merge([
            'organization_id' => $user?->organization_id,
            'user_id' => $user?->id,
            'description' => $description,
        ], $extra));
    }

    protected static function write(string $event, array $attributes): void
    {
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        AuditLog::create(array_merge([
            'user_id' => Auth::id(),
            'event' => $event,
            'url' => $request ? mb_substr($request->fullUrl(), 0, 2048) : null,
            'method' => $request?->method(),
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 512) : 'console',
            'created_at' => now(),
        ], $attributes));
    }
}
