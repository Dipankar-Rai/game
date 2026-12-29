<?php

namespace Database\Factories;

use App\Models\User;
use App\Services\WalletService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'date_of_birth' => '1990-01-01',
            'password' => 'password',
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(fn (User $user) => app(WalletService::class)->open($user));
    }
}
