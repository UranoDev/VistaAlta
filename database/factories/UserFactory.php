<?php

namespace Database\Factories;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Por omisión, una cuenta de la Mesa Directiva (rol Admin).
 *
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
            'remember_token' => Str::random(10),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole(Rol::Admin->value));
    }

    /** Un constructor registrado y con todo verificado. */
    public function constructor(): static
    {
        return $this->state(fn (): array => [
            'name' => fake()->firstName(),
            'apellido' => fake()->lastName(),
            'telefono' => '55'.fake()->numerify('########'),
            'declaro_constructor_en' => now(),
            'aceptado_en' => now(),
            'aviso_version' => '9 de octubre de 2026',
            'correo_verificado_en' => now(),
            'telefono_verificado_en' => now(),
        ])->afterCreating(fn (User $user) => $user->syncRoles([Rol::Constructor->value]));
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
}
