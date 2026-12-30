<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateSuperAdminCommand extends Command
{
    protected $signature = 'app:superadmin {email} {--name=Developer} {--password=}';

    protected $description = 'Buat atau perbarui akun superadmin tunggal (maksimal 1 per aplikasi)';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $name = trim((string) $this->option('name'));
        $password = (string) ($this->option('password') ?: $this->secret('Password superadmin (min 8 karakter)'));

        if (mb_strlen($password) < 8) {
            $this->error('Password minimal 8 karakter.');

            return self::FAILURE;
        }

        $existingSuperAdmin = User::query()
            ->where('role', UserRole::SuperAdmin->value)
            ->first();

        if ($existingSuperAdmin && strtolower($existingSuperAdmin->email) !== $email) {
            $this->error("Sudah ada superadmin aktif/terdaftar ({$existingSuperAdmin->email}). Hanya boleh 1 superadmin.");

            return self::FAILURE;
        }

        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'role' => UserRole::SuperAdmin,
                'password' => Hash::make($password),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $this->info("SuperAdmin siap: {$user->email} (ID: {$user->id})");

        return self::SUCCESS;
    }
}