<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CompanyUserRoleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyUserRole extends Model
{
    /** @use HasFactory<CompanyUserRoleFactory> */
    use HasFactory;

    protected $table = 'company_user_role';

    protected $fillable = [
        'company_user_id', 'role_id',
    ];

    public function membership(): BelongsTo
    {
        return $this->belongsTo(CompanyMembership::class, 'company_user_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }
}
