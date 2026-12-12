import { execSync } from 'child_process';
import crypto from 'crypto';

export function createTestUser() {
  const password = crypto.randomBytes(12).toString('hex') + 'A1!';
  const email = `e2e_${crypto.randomBytes(4).toString('hex')}@medcore.local`;

  // Create user via tinker
  const phpCode = `
    $c = \\App\\Models\\Company::first() ?? \\App\\Models\\Company::factory()->create(['name' => 'Test Co']);
    \\App\\Models\\User::factory()->create(['name' => 'E2E', 'email' => '${email}', 'password' => \\Illuminate\\Support\\Facades\\Hash::make('${password}')]);
  `;

  execSync(`docker compose exec -e XDG_CONFIG_HOME=/tmp -T backend php artisan tinker --execute="${phpCode.replace(/\n/g, '')}"`, { cwd: '../' });

  return { email, password };
}

export function deleteTestUser(email: string) {
  const phpCode = `\\App\\Models\\User::where('email', '${email}')->delete();`;
  execSync(`docker compose exec -e XDG_CONFIG_HOME=/tmp -T backend php artisan tinker --execute="${phpCode}"`, { cwd: '../' });
}
