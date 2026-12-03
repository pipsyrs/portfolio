<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Starter login. Runs only on an empty users table and prints a one-time random
 * password, so no credential is stored in code or .env.
 */
class AdminUserSeeder extends Seeder
{
    public const EMAIL = 'admin@example.com';

    public function run(): void
    {
        if (User::query()->exists()) {
            return;
        }

        // Str::password() guarantees one letter, not both cases; retry until it meets Password::defaults().
        do {
            $password = Str::password(20);
        } while (! preg_match('/[a-z]/', $password) || ! preg_match('/[A-Z]/', $password) || ! preg_match('/\d/', $password));

        User::query()->create([
            'name' => 'Admin',
            'email' => self::EMAIL,
            'password' => $password,
            'role' => 'Administrator',
        ])->forceFill(['email_verified_at' => now()])->save();

        $this->command?->newLine();
        $this->command?->warn('  Starter account created -shown only once, change it in Account Setting:');
        $this->command?->line('  Email:    '.self::EMAIL);
        $this->command?->line('  Password: '.$password);
        $this->command?->newLine();
    }
}
