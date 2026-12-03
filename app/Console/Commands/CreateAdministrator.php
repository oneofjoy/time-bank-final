<?php

namespace App\Console\Commands;

use App\Enums\AccountRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateAdministrator extends Command
{
    protected $signature = 'timebank:create-admin {username} {email} {--name=TimeBank Administrator}';

    protected $description = 'Create a new administrator after securely prompting for a password';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run this command interactively in a trusted terminal.');

            return self::INVALID;
        }

        $account = Validator::make([
            'username' => Str::lower(trim($this->argument('username'))),
            'email' => Str::lower(trim($this->argument('email'))),
            'name' => $this->option('name'),
        ], [
            'username' => ['required', 'regex:/\A[a-z0-9_]{3,30}\z/', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'name' => ['required', 'string', 'max:120'],
        ]);

        if ($account->fails()) {
            foreach ($account->errors()->all() as $message) {
                $this->error($message);
            }

            return self::INVALID;
        }

        $password = $this->secret('Administrator password (at least 16 characters)', false);
        $confirmation = $this->secret('Confirm password', false);
        if (! is_string($password) || mb_strlen($password) < 16 || strlen($password) > 72 || $password !== $confirmation) {
            $this->error('Enter matching passwords of at least 16 characters and at most 72 bytes.');

            return self::INVALID;
        }

        try {
            User::forceCreate($account->validated() + ['role' => AccountRole::Admin, 'password' => Hash::make($password)]);
        } catch (UniqueConstraintViolationException) {
            $this->error('The username or email is already in use.');

            return self::FAILURE;
        }

        $this->info('Administrator created.');

        return self::SUCCESS;
    }
}
