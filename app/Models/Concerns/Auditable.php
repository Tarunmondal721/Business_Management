<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;

trait Auditable
{
    public static function bootAuditable(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            static::$event(function ($model) use ($event) {
                $hidden = ['password', 'remember_token', 'updated_at', 'created_at'];
                $new = $event === 'updated' ? $model->getChanges() : $model->getAttributes();
                $new = array_diff_key($new, array_flip($hidden));

                if ($event === 'updated' && $new === []) {
                    return;
                }

                AuditLog::create([
                    'company_id' => $model->company_id ?? null,
                    'user_id' => auth()->id(),
                    'event' => $event,
                    'auditable_type' => class_basename($model),
                    'auditable_id' => $model->getKey(),
                    'old_values' => $event === 'updated' ? array_intersect_key($model->getPrevious(), $new) : null,
                    'new_values' => $new,
                    'ip_address' => request()->ip(),
                ]);
            });
        }
    }
}
