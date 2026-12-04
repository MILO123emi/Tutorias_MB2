<?php

namespace Database\Factories;

use App\Models\Facultad;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Facultad>
 */
class FacultadFactory extends Factory
{
    protected $model = Facultad::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $n = fake()->unique()->numberBetween(1, 99999);

        return [
            'codigo' => 'FAC-'.$n,
            'nombre' => 'Facultad '.$n,
        ];
    }
}
