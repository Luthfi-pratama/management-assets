<?php

namespace App\Models;

use App\Models\Concerns\HasAuditLog;
use Database\Factories\BmdCodeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BmdCode extends Model
{
    /** @use HasFactory<BmdCodeFactory> */
    use HasAuditLog, HasFactory;

    protected $fillable = [
        'code',
        'name',
        'default_useful_life_months',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_useful_life_months' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
