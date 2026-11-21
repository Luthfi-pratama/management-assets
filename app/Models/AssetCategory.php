<?php

namespace App\Models;

use App\Models\Concerns\HasAuditLog;
use Database\Factories\AssetCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetCategory extends Model
{
    /** @use HasFactory<AssetCategoryFactory> */
    use HasAuditLog, HasFactory;

    protected $fillable = [
        'code',
        'name',
        'inventory_prefix',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [

        ];
    }

    public function subcategories(): HasMany
    {
        return $this->hasMany(AssetSubcategory::class, 'category_id');
    }
}
