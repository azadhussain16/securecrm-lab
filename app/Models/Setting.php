<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Key/value settings. organization_id = null means a system-wide setting.
 */
class Setting extends Model
{
    protected $fillable = ['organization_id', 'key', 'value', 'type'];

    public static function get(string $key, mixed $default = null, ?int $organizationId = null): mixed
    {
        $setting = static::where('organization_id', $organizationId)->where('key', $key)->first();

        if (! $setting) {
            return $default;
        }

        return match ($setting->type) {
            'bool' => filter_var($setting->value, FILTER_VALIDATE_BOOLEAN),
            'int' => (int) $setting->value,
            'json' => json_decode($setting->value, true),
            default => $setting->value,
        };
    }

    public static function put(string $key, mixed $value, ?int $organizationId = null, string $type = 'string'): self
    {
        return static::updateOrCreate(
            ['organization_id' => $organizationId, 'key' => $key],
            ['value' => is_array($value) ? json_encode($value) : (is_bool($value) ? ($value ? '1' : '0') : $value), 'type' => $type],
        );
    }
}
