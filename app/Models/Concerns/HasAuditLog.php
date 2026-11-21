<?php

namespace App\Models\Concerns;

use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Records create/update/delete of fillable attributes (before & after) in the audit log.
 *
 * Models can override {@see auditLogName()} and {@see auditExcept()}.
 */
trait HasAuditLog
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName($this->auditLogName())
            ->logFillable()
            ->logExcept($this->auditExcept())
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    protected function auditLogName(): string
    {
        return 'master';
    }

    /**
     * @return list<string>
     */
    protected function auditExcept(): array
    {
        return [];
    }
}
