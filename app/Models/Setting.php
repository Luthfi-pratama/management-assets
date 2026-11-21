<?php

namespace App\Models;

use App\Models\Concerns\HasAuditLog;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;

/**
 * Key/value configuration row. Read through {@see Settings}, never directly.
 */
class Setting extends Model
{
    use HasAuditLog;

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }

    protected function auditLogName(): string
    {
        return 'settings';
    }
}
