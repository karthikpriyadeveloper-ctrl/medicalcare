<?php

namespace App\Models\Concerns;

use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model): void {
            app(AuditLogger::class)->log(
                event: 'created',
                auditable: $model,
                description: class_basename($model).' #'.$model->getKey().' created',
                newValues: $model->getAttributes(),
            );
        });

        static::updated(function (Model $model): void {
            $changes = $model->getChanges();
            unset($changes['updated_at']);

            if ($changes === []) {
                return;
            }

            $old = [];
            foreach (array_keys($changes) as $key) {
                $old[$key] = $model->getOriginal($key);
            }

            app(AuditLogger::class)->log(
                event: 'updated',
                auditable: $model,
                description: class_basename($model).' #'.$model->getKey().' updated',
                oldValues: $old,
                newValues: $changes,
            );
        });

        static::deleted(function (Model $model): void {
            app(AuditLogger::class)->log(
                event: 'deleted',
                auditable: $model,
                description: class_basename($model).' #'.$model->getKey().' deleted',
                oldValues: $model->getOriginal(),
            );
        });
    }
}
