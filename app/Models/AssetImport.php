<?php

namespace App\Models;

use App\Enums\AssetImportStatus;
use App\Models\Concerns\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetImport extends Model
{
    use HasAuditLog;

    protected $fillable = [
        'file_path',
        'original_name',
        'uploaded_by',
        'total_rows',
        'success_rows',
        'failed_rows',
        'errors',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_rows' => 'integer',
            'success_rows' => 'integer',
            'failed_rows' => 'integer',
            'errors' => 'array',
            'status' => AssetImportStatus::class,
        ];
    }

    protected function auditLogName(): string
    {
        return 'asset';
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
