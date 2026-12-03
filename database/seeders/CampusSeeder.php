<?php

namespace Database\Seeders;

use App\Models\Campus;
use Illuminate\Database\Seeder;

class CampusSeeder extends Seeder
{
    public function run(): void
    {
        foreach (require database_path('seeders/campus.php') as $datos) {
            Campus::updateOrCreate(['nombre' => $datos['nombre']], $datos);
        }
    }
}
