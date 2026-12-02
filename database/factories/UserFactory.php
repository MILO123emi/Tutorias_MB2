<?php

namespace Database\Factories;

use App\Models\Campus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'rol' => 'ESTUDIANTE',
            'activo' => true,
            'campus_id' => Campus::where('nombre', 'San Isidro')->value('id'),
            'numero_cuenta' => fake()->unique()->numerify('#############'),
            'estado_cuenta' => 'APROBADA',
            'es_validador' => false,
            'es_admin_principal' => false,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function estudiante(): static
    {
        return $this->state(fn (array $attributes) => [
            'rol' => 'ESTUDIANTE',
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'rol' => 'ADMIN',
            'carrera_id' => null,
        ]);
    }

    public function suspendido(): static
    {
        return $this->state(fn (array $attributes) => [
            'activo' => false,
        ]);
    }

    public function pendiente(): static
    {
        return $this->state(['estado_cuenta' => 'PENDIENTE']);
    }

    public function rechazada(): static
    {
        return $this->state(['estado_cuenta' => 'RECHAZADA']);
    }

    public function validador(): static
    {
        return $this->state(['rol' => 'ESTUDIANTE', 'es_validador' => true]);
    }

    public function observador(): static
    {
        return $this->state(['rol' => 'OBSERVADOR']);
    }

    public function adminPrincipal(): static
    {
        return $this->state(['rol' => 'ADMIN', 'es_admin_principal' => true, 'campus_id' => null]);
    }
}
