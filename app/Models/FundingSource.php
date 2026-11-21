<?php

namespace App\Models;

use App\Models\Concerns\HasAuditLog;
use Database\Factories\FundingSourceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FundingSource extends Model
{
    /** @use HasFactory<FundingSourceFactory> */
    use HasAuditLog, HasFactory;

    protected $fillable = [
        'code',
        'name',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
