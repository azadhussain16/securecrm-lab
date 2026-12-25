<?php

namespace App\Models\Concerns;

use App\Services\AuditLogger;

/**
 * Writes created / updated / deleted events to the audit log.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn ($model) => AuditLogger::model('created', $model, [], $model->auditValues($model->getAttributes())));

        static::updated(function ($model) {
            $changes = $model->auditValues($model->getChanges());
            unset($changes['updated_at']);
            if ($changes === []) {
                return;
            }
            $old = array_intersect_key($model->auditValues($model->getOriginal()), $changes);
            AuditLogger::model('updated', $model, $old, $changes);
        });

        static::deleted(fn ($model) => AuditLogger::model('deleted', $model, $model->auditValues($model->getOriginal()), []));
    }

    public function auditValues(array $values): array
    {
        $hidden = array_merge($this->getHidden(), ['password', 'remember_token', 'api_key']);

        return array_diff_key($values, array_flip($hidden));
    }
}
