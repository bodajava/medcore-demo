import { execSync } from 'child_process';
import fs from 'fs';
import path from 'path';

export default function globalTeardown() {
  const userPath = path.join(__dirname, 'e2e_user.json');
  if (fs.existsSync(userPath)) {
    try {
      const config = JSON.parse(fs.readFileSync(userPath, 'utf8'));
      if (config.metadata) {
        const m = config.metadata;
        const phpCode = `
          $failed = false;
          function safeDelete($model, $id) {
              global $failed;
              if (!$id) return;
              $record = $model::withTrashed()->find($id);
              if ($record) {
                  $record->forceDelete();
              }
              if ($model::withTrashed()->find($id)) {
                  echo "Residue left for $model $id\\n";
                  $failed = true;
              }
          }

          safeDelete(\\App\\Models\\Appointment::class, ${m.appointment_id});
          \\App\\Models\\PurchaseRequisition::where('company_id', ${m.company_id})->delete();
          safeDelete(\\App\\Models\\InventoryItem::class, ${m.inventory_item_id});
          safeDelete(\\App\\Models\\Warehouse::class, ${m.warehouse_id});
          safeDelete(\\App\\Models\\Patient::class, ${m.patient_id});
          safeDelete(\\App\\Models\\Doctor::class, ${m.doctor_profile_id});

          // Users and memberships
          $doctorUser = \\App\\Models\\User::withTrashed()->find(${m.doctor_user_id});
          if ($doctorUser) {
              \\App\\Models\\CompanyMembership::where('user_id', $doctorUser->id)->delete();
              $doctorUser->forceDelete();
          }

          $user = \\App\\Models\\User::withTrashed()->find(${m.user_id});
          if ($user) {
              \\App\\Models\\CompanyMembership::where('user_id', $user->id)->delete();
              $user->forceDelete();
          }

          safeDelete(\\App\\Models\\Role::class, ${m.doctor_role_id});
          safeDelete(\\App\\Models\\Role::class, ${m.role_id});
          safeDelete(\\App\\Models\\Branch::class, ${m.branch_id});
          safeDelete(\\App\\Models\\Company::class, ${m.company_id});

          if ($failed) {
              throw new Exception('Residue verification failed');
          }
          echo "CLEANUP_SUCCESS\\n";
        `;
        const out = execSync(`docker compose exec -e XDG_CONFIG_HOME=/tmp -T backend php artisan tinker`, { cwd: '../', input: phpCode }).toString();
        if (!out.includes('CLEANUP_SUCCESS')) {
            throw new Error('Cleanup failed or residue left: ' + out);
        }
      }
    } catch (e: unknown) {
      const err = e instanceof Error ? e.message : String(e);
      throw new Error("Teardown failed: " + err);
    } finally {
      // Always delete credentials and storageState
      fs.unlinkSync(userPath);
      const storageState = path.join(process.cwd(), 'playwright', '.auth', 'user.json');
      if (fs.existsSync(storageState)) {
          fs.unlinkSync(storageState);
      }
    }
  }
}
