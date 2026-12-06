<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class UserCreate extends Command
{
    protected $signature = 'wids:user-create
                            {email : Email untuk login}
                            {--name= : Nama tampilan}
                            {--role=admin : admin atau viewer}';

    protected $description = 'Buat akun dasbor (admin atau viewer).';

    public function handle(): int
    {
        $role = $this->option('role');
        if (!in_array($role, ['admin', 'viewer'], true)) {
            $this->error('Role harus admin atau viewer.');
            return self::FAILURE;
        }

        if (User::where('email', $this->argument('email'))->exists()) {
            $this->error('Email sudah terdaftar.');
            return self::FAILURE;
        }

        $password = (string) $this->secret('Kata sandi (minimal 8 karakter)');
        if (strlen($password) < 8) {
            $this->error('Kata sandi terlalu pendek.');
            return self::FAILURE;
        }
        if ($password !== (string) $this->secret('Ulangi kata sandi')) {
            $this->error('Kata sandi tidak sama.');
            return self::FAILURE;
        }

        $user = new User();
        $user->forceFill([
            'name'     => $this->option('name') ?: $this->argument('email'),
            'email'    => $this->argument('email'),
            'password' => $password, // di-hash otomatis oleh cast 'hashed'
            'role'     => $role,
        ])->save();

        $this->info("Akun {$user->email} ({$role}) dibuat.");

        return self::SUCCESS;
    }
}
