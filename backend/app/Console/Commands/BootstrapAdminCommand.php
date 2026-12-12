<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\BranchStatus;
use App\Enums\CompanyStatus;
use App\Enums\MembershipStatus;
use App\Enums\UserStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class BootstrapAdminCommand extends Command
{
    protected $signature = 'medcore:bootstrap-admin
        {--email= : Admin user email}
        {--name= : Admin user name}
        {--company= : Company name}
        {--branch= : Main branch name}
        {--password= : Admin password (omit for interactive prompt)}
        {--force : Force run in production}';

    protected $description = 'Bootstrap the initial admin user, company, branch, and system role';

    public function handle(): int
    {
        if ($this->laravel->environment('production') && ! $this->option('force')) {
            $this->error('This command cannot be run in production without --force.');

            return self::FAILURE;
        }

        if (! app()->runningInConsole()) {
            $this->error('This command can only be run from the console.');

            return self::FAILURE;
        }

        if (Company::query()->exists()) {
            $this->warn('A company already exists. Running in idempotent mode — skipping company creation.');
        }

        $email = $this->option('email') ?? $this->ask('Admin email address');
        $name = $this->option('name') ?? $this->ask('Admin name');
        $companyName = $this->option('company') ?? $this->ask('Company name');
        $branchName = $this->option('branch') ?? $this->ask('Main branch name');

        if (empty($email) || empty($name) || empty($companyName) || empty($branchName)) {
            $this->error('All fields are required.');

            return self::FAILURE;
        }

        $password = $this->option('password') ?? $this->secret('Admin password (minimum 8 characters)');
        if (strlen($password ?? '') < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        DB::beginTransaction();
        try {
            $company = Company::query()->firstOrCreate(
                ['code' => 'CMP-001'],
                [
                    'uuid' => (string) Str::uuid(),
                    'name' => $companyName,
                    'name_ar' => $companyName,
                    'status' => CompanyStatus::Active,
                    'country_code' => 'SA',
                    'timezone' => 'Asia/Riyadh',
                    'locale' => 'ar',
                    'currency' => 'SAR',
                ]
            );

            $branch = Branch::query()->firstOrCreate(
                ['company_id' => $company->id, 'code' => 'BR-001'],
                [
                    'uuid' => (string) Str::uuid(),
                    'name' => $branchName,
                    'name_ar' => $branchName,
                    'is_main' => true,
                    'status' => BranchStatus::Active,
                ]
            );

            $user = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'uuid' => (string) Str::uuid(),
                    'name' => $name,
                    'password' => Hash::make($password),
                    'status' => UserStatus::Active,
                    'locale' => 'ar',
                ]
            );

            $membership = CompanyMembership::query()->firstOrCreate(
                ['company_id' => $company->id, 'user_id' => $user->id],
                [
                    'status' => MembershipStatus::Active,
                    'is_owner' => true,
                    'joined_at' => now(),
                ]
            );

            $adminRole = Role::query()->firstOrCreate(
                ['company_id' => $company->id, 'slug' => 'admin'],
                [
                    'uuid' => (string) Str::uuid(),
                    'name' => 'System Admin',
                    'name_ar' => 'مدير النظام',
                    'description' => 'System administrator with all permissions',
                    'is_system' => true,
                ]
            );

            $allPermissions = Permission::query()->pluck('id');
            $adminRole->permissions()->syncWithoutDetaching($allPermissions);

            $membership->roles()->firstOrCreate([
                'role_id' => $adminRole->id,
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Failed to bootstrap admin: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Admin bootstrap completed successfully.');
        $this->warn('Company: '.$company->name);
        $this->warn('Admin user: '.$email);
        $this->warn('Branch: '.$branch->name);
        $this->warn('Role: '.$adminRole->name);

        return self::SUCCESS;
    }
}
