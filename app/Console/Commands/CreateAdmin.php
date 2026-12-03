<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/** Interactive, so credentials never live in .env or shell history. */
class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = 'Create a dashboard login account';

    public function handle(): int
    {
        $name = text('Name', required: true, validate: ['name' => 'max:120']);
        $email = text('Email', required: true, validate: ['email' => 'email|max:255|unique:users,email']);
        $password = password('Password', required: true, hint: 'Min. 10 characters, upper & lower case and a number.');

        $validator = Validator::make(['password' => $password], ['password' => [Password::defaults()]]);
        if ($validator->fails()) {
            $this->components->error($validator->errors()->first('password'));

            return self::FAILURE;
        }
        if (password('Confirm password', required: true) !== $password) {
            $this->components->error('The passwords do not match.');

            return self::FAILURE;
        }

        User::query()->create(['name' => $name, 'email' => $email, 'password' => $password, 'role' => 'Administrator'])
            ->forceFill(['email_verified_at' => now()])->save();
        $this->components->info("Account {$email} created.");

        return self::SUCCESS;
    }
}
