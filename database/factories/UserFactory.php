<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected $model = \App\Models\User::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'age' => $this->faker->numberBetween(18, 60),
            'phone_number' => $this->faker->phoneNumber(),
            'address' => $this->faker->city(),
            'role' => 'user', // الافتراضي
            'password' => Hash::make('password123'), // كلمة مرور افتراضية
            'is_owner_request' => false,
        ];
    }

    // 🎯 لدعم الدور المختلف عند الاستدعاء
    public function role(string $role): static
    {
        return $this->state(function () use ($role) {
            return ['role' => $role];
        });
    }

    // ✨ اختصارات لكل نوع مباشرة
    public function admin(): static
    {
        return $this->role('admin');
    }

    public function chaletOwner(): static
    {
        return $this->role('chalet_owner');
    }

    public function partner(): static
    {
        return $this->role('partner');
    }

    public function normalUser(): static
    {
        return $this->role('user');
    }
}
