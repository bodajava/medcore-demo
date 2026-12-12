<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BranchAccessFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchAccess extends Model
{
    /** @use HasFactory<BranchAccessFactory> */
    use HasFactory;

    protected $table = 'branch_user';

    protected $fillable = [
        'branch_id', 'user_id', 'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
