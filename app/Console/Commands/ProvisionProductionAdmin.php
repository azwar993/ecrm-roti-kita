<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

#[Signature('rotikita:provision-admin')]
#[Description('Create the configured production admin account once.')]
class ProvisionProductionAdmin extends Command
{
    public function handle(): int
    {
        if (! $this->laravel->environment('production')) {
            $this->error('Command hanya dapat dijalankan saat APP_ENV=production. Tidak ada perubahan yang dilakukan.');

            return self::FAILURE;
        }

        $name = trim((string) config('rotikita.production_admin.name'));
        $email = mb_strtolower(trim((string) config('rotikita.production_admin.email')));
        $password = config('rotikita.production_admin.password');

        if ($name === '' || mb_strlen($name) > 255 || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ! is_string($password) || mb_strlen($password) < 16) {
            $this->error('Konfigurasi nama, email, atau password admin production tidak valid. Password harus minimal 16 karakter. Tidak ada perubahan yang dilakukan.');

            return self::FAILURE;
        }

        try {
            $result = DB::transaction(function () use ($name, $email, $password): string {
                $existingEmail = User::query()
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->lockForUpdate()
                    ->first();

                if ($existingEmail && ! $existingEmail->isAdmin()) {
                    return 'email_conflict';
                }

                if ($existingEmail) {
                    return $existingEmail->is_active ? 'already_active' : 'inactive_admin';
                }

                $existingAdmin = User::query()
                    ->where('role', 'admin')
                    ->lockForUpdate()
                    ->first();

                if ($existingAdmin) {
                    return $existingAdmin->is_active ? 'already_active' : 'inactive_admin';
                }

                $user = new User([
                    'name' => $name,
                    'email' => $email,
                    'password' => $password,
                ]);
                $user->role = 'admin';
                $user->is_active = true;
                $user->save();

                return 'created';
            }, 3);
        } catch (Throwable) {
            $this->error('Provisioning gagal karena masalah database. Detail sensitif tidak dicatat. Periksa status akun sebelum mencoba ulang.');

            return self::FAILURE;
        }

        return match ($result) {
            'created' => $this->provisioned(),
            'already_active' => $this->alreadyProvisioned(),
            'inactive_admin' => $this->inactiveAdminExists(),
            'email_conflict' => $this->emailConflict(),
        };
    }

    private function provisioned(): int
    {
        $this->info('Akun admin production berhasil dibuat. Kredensial tidak ditampilkan.');

        return self::SUCCESS;
    }

    private function alreadyProvisioned(): int
    {
        $this->info('Akun admin aktif sudah ada. Tidak ada perubahan yang dilakukan.');

        return self::SUCCESS;
    }

    private function inactiveAdminExists(): int
    {
        $this->error('Akun admin sudah ada tetapi tidak aktif. Command tidak mengaktifkan atau mengubah akun.');

        return self::FAILURE;
    }

    private function emailConflict(): int
    {
        $this->error('Email konfigurasi sudah digunakan akun non-admin. Tidak ada perubahan yang dilakukan.');

        return self::FAILURE;
    }
}
