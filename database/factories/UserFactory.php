<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'username' => fake()->unique()->userName(),
            'avatar_url' => null,
            'stack' => ['PHP', 'Laravel'],
            'city' => fake()->city(),
            'description' => fake()->sentence(),
            'registered_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
        ];
    }
}
