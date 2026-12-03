<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_starter_account_is_created_once_with_a_printed_random_password(): void
    {
        Artisan::call('db:seed', ['--force' => true]);
        preg_match('/Password:\s+(\S+)/', Artisan::output(), $m);

        $user = User::query()->sole();
        $this->assertSame(AdminUserSeeder::EMAIL, $user->email);
        $this->assertNotEmpty($m[1] ?? null);
        $this->assertTrue(Hash::check($m[1], $user->password));
        $this->assertTrue(Validator::make(['p' => $m[1]], ['p' => Password::defaults()])->passes());
        $this->assertTrue(Profile::query()->exists());

        Artisan::call('db:seed', ['--force' => true]);
        $this->assertSame(1, User::query()->count());
        $this->assertStringNotContainsString('Password:', Artisan::output());
    }

    public function test_starter_passwords_are_not_reused(): void
    {
        Artisan::call('db:seed', ['--class' => AdminUserSeeder::class, '--force' => true]);
        $first = User::query()->sole()->password;
        User::query()->delete();
        Artisan::call('db:seed', ['--class' => AdminUserSeeder::class, '--force' => true]);

        $this->assertNotSame($first, User::query()->sole()->password);
    }

    public function test_generated_password_always_meets_the_password_policy(): void
    {
        foreach (range(1, 200) as $_) {
            User::query()->delete();
            Artisan::call('db:seed', ['--class' => AdminUserSeeder::class, '--force' => true]);
            preg_match('/Password:\s+(\S+)/', Artisan::output(), $m);
            $this->assertTrue(Validator::make(['p' => $m[1]], ['p' => Password::defaults()])->passes(), $m[1]);
        }
    }
}
