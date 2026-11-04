<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'curelog:make-admin {email : Email akun yang sudah terdaftar}';

    protected $description = 'Jadikan akun yang sudah terdaftar sebagai admin/apoteker';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('Akun dengan email itu tidak ditemukan. Daftarkan akunnya lebih dulu.');

            return self::FAILURE;
        }

        // Diset langsung karena is_admin sengaja tidak bisa diisi lewat form.
        $user->forceFill(['is_admin' => true])->save();

        $this->info($user->name.' sekarang menjadi admin.');

        return self::SUCCESS;
    }
}
