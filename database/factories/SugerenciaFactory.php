<?php

namespace Database\Factories;

use App\Models\Sugerencia;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sugerencia>
 */
class SugerenciaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'autor_id' => User::factory(),
            'campus_id' => fn (array $atributos) => User::find($atributos['autor_id'])?->campus_id,
            'tipo' => fake()->randomElement(Sugerencia::TIPOS),
            'categoria' => fake()->randomElement(Sugerencia::CATEGORIAS),
            'asunto' => fake()->sentence(4),
            'descripcion' => fake()->paragraph(),
        ];
    }
}
