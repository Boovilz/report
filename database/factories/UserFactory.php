<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Factory: UserFactory
 *
 * สร้างข้อมูลผู้ใช้งาน (ครู) จำลองสำหรับการทดสอบและ seed ข้อมูลตัวอย่าง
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
            'employee_id' => fake()->unique()->numerify('#################'),
            'position' => fake()->randomElement(['ครู', 'ครูชำนาญการ', 'ครูชำนาญการพิเศษ', 'ครูผู้ช่วย']),
            'academic_standing' => fake()->randomElement(['ไม่มีวิทยฐานะ', 'ชำนาญการ', 'ชำนาญการพิเศษ', 'เชี่ยวชาญ']),
            'phone' => fake()->numerify('08########'),
            'school_id' => School::factory(),
            'is_active' => true,
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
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
}
