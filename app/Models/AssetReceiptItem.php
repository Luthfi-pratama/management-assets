<?php

namespace App\Models;

use App\Enums\FunctionTestResult;
use App\Models\Concerns\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class AssetReceiptItem extends Model
{
    use HasAuditLog;

    protected $fillable = [
        'receipt_id',
        'asset_id',
        'requires_function_test',
        'function_test_result',
        'function_test_notes',
        'tested_by',
        'tested_at',
        'confirmed_by',
        'confirmed_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'requires_function_test' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requires_function_test' => 'boolean',
            'function_test_result' => FunctionTestResult::class,
            'tested_at' => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    protected function auditLogName(): string
    {
        return 'receipt';
    }

    public function isConfirmed(): bool
    {
        return $this->confirmed_at !== null;
    }

    public function canBeConfirmed(): bool
    {
        if ($this->isConfirmed()) {
            return false;
        }

        if ($this->requires_function_test) {
            return $this->function_test_result === FunctionTestResult::LULUS;
        }

        return true;
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(AssetReceipt::class, 'receipt_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function tester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tested_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->orderByDesc('id');
    }
}
