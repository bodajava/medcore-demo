<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MedicationSectorType;
use Database\Factories\MedicationCatalogSectorAssignmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicationCatalogSectorAssignment extends Model
{
    /** @use HasFactory<MedicationCatalogSectorAssignmentFactory> */
    use HasFactory;

    protected $fillable = [
        'catalog_item_id', 'sector_type', 'enabled', 'restrictions',
    ];

    protected function casts(): array
    {
        return [
            'sector_type' => MedicationSectorType::class,
            'enabled' => 'boolean',
        ];
    }

    public function catalogItem(): BelongsTo
    {
        return $this->belongsTo(MedicationCatalogItem::class, 'catalog_item_id');
    }
}
