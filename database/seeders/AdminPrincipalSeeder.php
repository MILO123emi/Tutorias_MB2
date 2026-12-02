<?php

namespace Database\Seeders;

use App\Models\Campus;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminPrincipalSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('es_admin_principal', true)->exists() || ! env('ADMIN_PRINCIPAL_EMAIL') || ! env('ADMIN_PRINCIPAL_PASSWORD')) {
            return;
        }
        $nombreCampus = env('ADMIN_PRINCIPAL_CAMPUS');
        $campus = $nombreCampus ? Campus::where('nombre', $nombreCampus)->first() : null;
        if (! $campus) {
            $this->command?->warn('ADMIN_PRINCIPAL_CAMPUS no está definido o no existe; se usará San Isidro.');
            $campus = Campus::where('nombre', 'San Isidro')->firstOrFail();
        }
        $user = new User;
        $user->forceFill(['name' => 'Administrador principal', 'email' => env('ADMIN_PRINCIPAL_EMAIL'), 'password' => env('ADMIN_PRINCIPAL_PASSWORD'), 'rol' => 'ADMIN', 'campus_id' => $campus->id, 'email_verified_at' => now(), 'activo' => true, 'estado_cuenta' => 'APROBADA', 'es_admin_principal' => true])->save();
    }
}
