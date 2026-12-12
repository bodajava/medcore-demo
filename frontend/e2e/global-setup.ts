import { execSync } from 'child_process';
import crypto from 'crypto';
import fs from 'fs';
import path from 'path';

export default function globalSetup() {
  const runId = crypto.randomUUID();
  const password = crypto.randomBytes(12).toString('hex') + 'A1!';
  const email = `e2e_${runId.substring(0, 8)}@medcore.local`;
  const namePrefix = `E2E_${runId.substring(0, 8)}`;

  const phpCode = `
    $runId = '${namePrefix}';

    $company = \\App\\Models\\Company::factory()->create([
        'name' => $runId . ' Clinic',
        'email' => 'contact@' . '${email}',
        'status' => 'active'
    ]);

    $branch = \\App\\Models\\Branch::factory()->create([
        'company_id' => $company->id,
        'name' => $runId . ' Branch',
        'status' => 'active'
    ]);

    $role = \\App\\Models\\Role::where('name', 'admin')->where('company_id', $company->id)->first();
    if (!$role) {
        $role = \\App\\Models\\Role::factory()->create(['name' => 'admin', 'company_id' => $company->id, 'is_system' => true]);
    }
    $role->permissions()->sync(\\App\\Models\\Permission::all()->pluck('id')->toArray());

    $user = \\App\\Models\\User::factory()->create([
        'name' => $runId . ' User',
        'email' => '${email}',
        'password' => \\Illuminate\\Support\\Facades\\Hash::make('${password}'),
        'status' => 'active',
    ]);

    $membership = \\App\\Models\\CompanyMembership::factory()->create([
        'user_id' => $user->id,
        'company_id' => $company->id,
        'status' => 'active',
        'is_owner' => true,
    ]);

    app(\\App\\Actions\\RBAC\\AssignRoleAction::class)->execute($user, $membership, $role);

    $doctorRole = \\App\\Models\\Role::where('name', 'doctor')->where('company_id', $company->id)->first();
    if (!$doctorRole) {
        $doctorRole = \\App\\Models\\Role::factory()->create(['name' => 'doctor', 'company_id' => $company->id]);
    }
    $doctorUser = \\App\\Models\\User::factory()->create([
        'name' => $runId . ' Doctor User',
        'email' => 'doc_' . '${email}',
        'password' => \\Illuminate\\Support\\Facades\\Hash::make('${password}'),
        'status' => 'active',
    ]);
    $docMembership = \\App\\Models\\CompanyMembership::factory()->create([
        'user_id' => $doctorUser->id,
        'company_id' => $company->id,
        'status' => 'active',
    ]);
    app(\\App\\Actions\\RBAC\\AssignRoleAction::class)->execute($doctorUser, $docMembership, $doctorRole);

    $doctorProfile = \\App\\Models\\Doctor::factory()->create([
        'company_id' => $company->id,
        'user_id' => $doctorUser->id,
        'name' => $runId . ' Doctor Profile',
        'status' => 'available'
    ]);

    $patient = \\App\\Models\\Patient::factory()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => $runId . ' Patient',
        'status' => 'active'
    ]);

    $appointment = \\App\\Models\\Appointment::factory()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'patient_id' => $patient->id,
        'doctor_id' => $doctorProfile->id,
        'appointment_date' => now()->addDay(),
        'status' => 'scheduled'
    ]);

    $warehouse = \\App\\Models\\Warehouse::factory()->create([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'name' => $runId . ' Warehouse',
        'status' => 'active',
    ]);

    $inventoryItem = \\App\\Models\\InventoryItem::factory()->create([
        'company_id' => $company->id,
        'name' => $runId . ' Inventory Item',
        'status' => 'active',
    ]);

    echo "===E2E_METADATA_START===" . json_encode([
        'company_id' => $company->id,
        'branch_id' => $branch->id,
        'user_id' => $user->id,
        'doctor_user_id' => $doctorUser->id,
        'doctor_profile_id' => $doctorProfile->id,
        'patient_id' => $patient->id,
        'appointment_id' => $appointment->id,
        'warehouse_id' => $warehouse->id,
        'inventory_item_id' => $inventoryItem->id,
        'role_id' => $role->id,
        'doctor_role_id' => $doctorRole->id,
    ]) . "===E2E_METADATA_END===";
  `;

  const output = execSync(`docker compose exec -T backend php -r "require __DIR__.'/vendor/autoload.php'; \\$app = require_once __DIR__.'/bootstrap/app.php'; \\$kernel = \\$app->make(Illuminate\\Contracts\\Console\\Kernel::class); \\$kernel->bootstrap(); eval(file_get_contents('php://stdin'));"`, { cwd: '../', input: phpCode }).toString();

  const match = output.match(/===E2E_METADATA_START===([^]*?)===E2E_METADATA_END===/g);
  if (!match) {
    throw new Error('Failed to extract metadata from tinker output: ' + output);
  }

  // Tinker echoes the input script, so find the output that actually starts with '{' (ignoring ANSI codes)
  let jsonStr = '';
  for (const m of match) {
      const inner = m.replace('===E2E_METADATA_START===', '').replace('===E2E_METADATA_END===', '').replace(/\x1B\[[0-9;]*[a-zA-Z]/g, '').trim();
      if (inner.startsWith('{')) {
          jsonStr = inner;
          break;
      }
  }

  if (!jsonStr) {
      throw new Error('Could not find actual JSON in tinker output: ' + output);
  }

  const metadata = JSON.parse(jsonStr);
  const configPath = path.join(__dirname, 'e2e_user.json');
  fs.writeFileSync(configPath, JSON.stringify({ email, password, runId: namePrefix, metadata }), { mode: 0o600 });
}
