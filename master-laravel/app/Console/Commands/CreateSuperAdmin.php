<?php

namespace App\Console\Commands;

use App\Enums\PortalRole;
use App\Models\User;
use App\Services\UserService;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

#[Signature('portal:create-super-admin')]
#[Description('Create a portal Super Admin. The password is asked for and never shown.')]
class CreateSuperAdmin extends Command
{
    public function handle(UserService $users): int
    {
        // The password is only read from a prompt, so it cannot end up in shell history.
        if (! $this->input->isInteractive()) {
            $this->components->error('Run this command in an interactive terminal.');

            return self::FAILURE;
        }

        $this->callSilently('db:seed', ['--class' => RoleSeeder::class, '--force' => true]);

        $data = [
            'name' => trim((string) $this->ask('Name')),
            'email' => Str::lower(trim((string) $this->ask('Email'))),
            'password' => $this->secret('Password (at least 12 characters)'),
            'password_confirmation' => $this->secret('Repeat the password'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        $user = $users->create($validator->safe()->only(['name', 'email', 'password']), PortalRole::SuperAdmin);

        $this->components->info("Super Admin {$user->email} created. Sign in at ".route('portal.login'));

        return self::SUCCESS;
    }
}
