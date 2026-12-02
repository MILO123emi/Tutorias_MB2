<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminPrincipalSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('es_admin_principal', true)->exists() || ! env('ADMIN_PRINCIPAL_EMAIL') || ! env('ADMIN_PRINCIPAL_PASSWORD')) {
            return;
        }
        $user = new User;
        $user->forceFill(['name' => 'Administrador principal', 'email' => env('ADMIN_PRINCIPAL_EMAIL'), 'password' => env('ADMIN_PRINCIPAL_PASSWORD'), 'rol' => 'ADMIN', 'campus_id' => null, 'email_verified_at' => now(), 'activo' => true, 'estado_cuenta' => 'APROBADA', 'es_admin_principal' => true])->save();
    }
}
