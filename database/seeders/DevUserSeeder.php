<?php

namespace Database\Seeders;

use App\Casts\EncryptedEmail;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates a login for local development only.
 */
class DevUserSeeder extends Seeder
{
    public const EMAIL = 'dev@lucy.test';

    public const PASSWORD = 'Z72xmnNW2HTc';

    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->error('DevUserSeeder only runs when APP_ENV=local.');

            return;
        }

        $this->call(RoleSeeder::class);

        $user = User::firstOrCreate(
            ['email_hash' => EncryptedEmail::hash(self::EMAIL)],
            ['email' => self::EMAIL, 'name' => 'Dev User', 'password' => Hash::make(self::PASSWORD)],
        );

        $user->syncRoles(Role::SUPER_ADMIN);
    }
}
