<?php

namespace App\Models;

use App\Enums\ReasonContext;
use App\Models\Concerns\HasAuditLog;
use Database\Factories\ReasonTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReasonTemplate extends Model
{
    /** @use HasFactory<ReasonTemplateFactory> */
    use HasAuditLog, HasFactory;

    protected $fillable = [
        'context',
        'text',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'context' => ReasonContext::class,
            'is_active' => 'boolean',
        ];
    }
}
