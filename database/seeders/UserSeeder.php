<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Akun bawaan untuk mencoba aplikasi.
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'Admin Rapma FM',
                'email' => 'admin@rapma.test',
                'role' => 'admin',
                'no_hp' => '081200000001',
            ],
            [
                'name' => 'Developer Rapma FM',
                'email' => 'developer@rapma.test',
                'role' => 'developer',
                'no_hp' => '081200000002',
            ],
            [
                'name' => 'Peminjam Demo',
                'email' => 'peminjam@rapma.test',
                'role' => 'peminjam',
                'no_hp' => '081200000003',
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                $user + [
                    'password' => 'password',
                    'email_verified_at' => now(),
                    'must_change_password' => true,
                ]
            );
        }
    }
}
