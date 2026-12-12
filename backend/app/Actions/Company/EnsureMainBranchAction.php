<?php

declare(strict_types=1);

namespace App\Actions\Company;

use App\Models\Branch;
use App\Models\Company;
use Illuminate\Support\Facades\DB;

class EnsureMainBranchAction
{
    public function execute(Company $company, Branch $branch): void
    {
        DB::transaction(function () use ($company, $branch) {
            if ($branch->company_id !== $company->id) {
                throw new \InvalidArgumentException('Branch does not belong to this company.');
            }

            if ($branch->is_main) {
                return;
            }

            Branch::query()
                ->where('company_id', $company->id)
                ->where('is_main', true)
                ->where('id', '!=', $branch->id)
                ->update(['is_main' => false]);

            $branch->is_main = true;
            $branch->save();
        });
    }
}
