<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) config('gmao.admin_email');
        $password = (string) config('gmao.admin_password');

        if ($email === '' || strlen($password) < 12) {
            throw new RuntimeException('Définissez ADMIN_EMAIL et un ADMIN_PASSWORD d’au moins 12 caractères avant de lancer ce seeder.');
        }

        User::firstOrCreate(
            ['email' => $email],
            [
                'nom' => (string) config('gmao.admin_nom'),
                'prenom' => (string) config('gmao.admin_prenom'),
                'password' => $password,
                'role' => 'admin',
            ],
        );
    }
}
