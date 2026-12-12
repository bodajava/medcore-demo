<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BranchStatus;
use Database\Factories\BranchFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends Model
{
    /** @use HasFactory<BranchFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'company_id', 'code', 'name', 'name_ar', 'type',
        'email', 'phone', 'address', 'timezone', 'is_main', 'status',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'address' => 'json',
            'is_main' => 'boolean',
            'status' => BranchStatus::class,
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branchAccess(): HasMany
    {
        return $this->hasMany(BranchAccess::class, 'branch_id');
    }
}
