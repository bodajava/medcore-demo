<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CompanyStatus;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'code', 'name', 'name_ar', 'legal_name', 'tax_number',
        'registration_number', 'email', 'phone', 'country_code',
        'timezone', 'locale', 'currency', 'status', 'settings',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'settings' => 'json',
            'status' => CompanyStatus::class,
        ];
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(CompanyMembership::class, 'company_id');
    }

    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }
}
