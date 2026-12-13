<?php

namespace Database\Factories;

use App\Enums\Language;
use App\Enums\SignupType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'mobile' => fake()->unique()->numerify('9#########'),
            'mobile_verified_at' => date('Y-m-d H:i:s'),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password-123',
            'language_id' => Language::En->value,
            'signup_type_id' => SignupType::Driver->value,
        ];
    }
}
