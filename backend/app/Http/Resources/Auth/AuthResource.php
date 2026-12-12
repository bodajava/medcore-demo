<?php

declare(strict_types=1);

namespace App\Http\Resources\Auth;

use App\Models\Branch;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuthResource extends JsonResource
{
    public function __construct(
        mixed $resource,
        private readonly array $companies,
        private readonly ?Company $activeCompany,
        private readonly array $branches,
        private readonly ?Branch $activeBranch,
        private readonly array $permissions,
    ) {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'user' => new UserResource($this->resource),
            'roles' => collect($this->resource->memberships)
                ->flatMap(fn ($membership) => $membership->roles)
                ->map(fn ($assignment) => $assignment->role)
                ->filter()
                ->pluck('slug')
                ->unique()
                ->values()
                ->all(),
            'companies' => collect($this->companies)->map(fn (Company $c) => [
                'uuid' => $c->uuid,
                'code' => $c->code,
                'name' => $c->name,
                'name_ar' => $c->name_ar,
                'status' => $c->status?->value,
            ]),
            'active_company' => $this->activeCompany ? [
                'uuid' => $this->activeCompany->uuid,
                'code' => $this->activeCompany->code,
                'name' => $this->activeCompany->name,
                'name_ar' => $this->activeCompany->name_ar,
                'status' => $this->activeCompany->status?->value,
            ] : null,
            'branches' => collect($this->branches)->map(fn (Branch $b) => [
                'uuid' => $b->uuid,
                'code' => $b->code,
                'name' => $b->name,
                'name_ar' => $b->name_ar,
                'is_main' => $b->is_main,
                'status' => $b->status?->value,
            ]),
            'active_branch' => $this->activeBranch ? [
                'uuid' => $this->activeBranch->uuid,
                'code' => $this->activeBranch->code,
                'name' => $this->activeBranch->name,
                'is_main' => $this->activeBranch->is_main,
            ] : null,
            'permissions' => $this->permissions,
        ];
    }
}
