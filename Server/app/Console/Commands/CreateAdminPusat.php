<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('aduma:create-admin-pusat')]
#[Description('Create the first Aduma central administrator')]
class CreateAdminPusat extends Command
{
    public function handle(): int
    {
        if (User::query()->where('role', UserRole::AdminPusat->value)->exists()) {
            $this->error('Admin Pusat sudah tersedia. Gunakan pengelolaan akun melalui API.');

            return self::FAILURE;
        }

        $data = [
            'nama_depan' => $this->ask('Nama depan Admin Pusat'),
            'nama_belakang' => $this->ask('Nama belakang Admin Pusat'),
            'nomor_induk' => $this->ask('Nomor induk Admin Pusat'),
            'password' => $this->ask('Password (minimal 8 karakter)'),
        ];
        $passwordConfirmation = $this->ask('Ulangi password');

        $validator = Validator::make($data, [
            'nama_depan' => ['required', 'string', 'max:255'],
            'nama_belakang' => ['nullable', 'string', 'max:255'],
            'nomor_induk' => ['required', 'string', 'max:255', 'unique:users,nomor_induk'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        if (! hash_equals($data['password'], (string) $passwordConfirmation)) {
            $this->error('Konfirmasi password tidak cocok.');

            return self::FAILURE;
        }

        User::query()->create([
            ...$validator->validated(),
            'role' => UserRole::AdminPusat->value,
        ]);

        $this->info('Akun Admin Pusat berhasil dibuat.');

        return self::SUCCESS;
    }
}
