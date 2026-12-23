<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'n_gaji_admname' => fake()->name(),
            'i_gaji_admemail' => fake()->unique()->safeEmail(),
            'd_gaji_emailverif' => now(),
            'c_gaji_admpswd' => static::$password ??= Hash::make('password'),
            'd_gaji_retoken' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'd_gaji_emailverif' => null,
        ]);
    }
}
