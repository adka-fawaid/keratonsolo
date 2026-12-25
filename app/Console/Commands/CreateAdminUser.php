<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('admin:create {--username=} {--name=} {--email=}')]
#[Description('Create the first administrator account.')]
class CreateAdminUser extends Command
{
    public function handle(): int
    {
        $attributes = Validator::make([
            'username' => $this->option('username') ?: $this->ask('Username admin'),
            'name' => $this->option('name') ?: $this->ask('Nama admin'),
            'email' => $this->option('email') ?: null,
        ], [
            'username' => ['required', 'string', 'max:100', 'unique:users,username'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
        ])->validate();

        $password = $this->secret('Password admin (minimal 12 karakter)');
        if (! is_string($password) || strlen($password) < 12) {
            $this->error('Password harus berisi minimal 12 karakter.');

            return self::FAILURE;
        }

        $confirmation = $this->secret('Ulangi password admin');
        if (! is_string($confirmation) || ! hash_equals($password, $confirmation)) {
            $this->error('Konfirmasi password tidak cocok.');

            return self::FAILURE;
        }

        User::query()->create([
            'name' => $attributes['name'],
            'username' => $attributes['username'],
            'email' => $attributes['email'],
            'password' => $password,
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->info('Akun admin berhasil dibuat.');

        return self::SUCCESS;
    }
}
