<?php

namespace App\Console\Commands;

use App\Models\User;
use App\UserRole;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

#[Signature('pdtms:user:create {--name=} {--email=} {--role=} {--office=} {--password-stdin : Read the password from standard input}')]
#[Description('Create a PDTMS user account with a workflow role')]
class CreateSystemUser extends Command
{
    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Full name');
        $email = $this->option('email') ?: $this->ask('Email address');
        $role = $this->option('role') ?: $this->choice('Role', array_keys(UserRole::options()));
        $office = $this->option('office') ?? $this->ask('Office / department (optional)');

        if ($this->option('password-stdin')) {
            $passwordLine = fgets(STDIN);
            $password = $passwordLine === false ? '' : rtrim($passwordLine, "\r\n");
            $passwordConfirmation = $password;
        } else {
            $password = $this->secret('Password (minimum 12 characters)');
            $passwordConfirmation = $this->secret('Confirm password');
        }

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'office' => $office,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(array_keys(UserRole::options()))],
            'office' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        User::query()->create([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'office' => $office ?: null,
            'password' => $password,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $this->components->info("User account created for {$email}.");

        return self::SUCCESS;
    }
}
