<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory: SchoolFactory
 *
 * สร้างข้อมูลโรงเรียนจำลองสำหรับการทดสอบและ seed ข้อมูลตัวอย่าง
 *
 * @extends Factory<School>
 */
class SchoolFactory extends Factory
{
    protected $model = School::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('##########'),
            'name' => 'โรงเรียน'.fake()->unique()->lastName().'วิทยา',
            'affiliation' => fake()->randomElement(['สพฐ.', 'สช.', 'อปท.', 'อาชีวศึกษา']),
            'education_service_area' => 'สำนักงานเขตพื้นที่การศึกษาประถมศึกษา'.fake()->city().' เขต 1',
            'address' => fake()->address(),
            'district' => fake()->city(),
            'province' => fake()->randomElement([
                'กรุงเทพมหานคร', 'เชียงใหม่', 'ขอนแก่น', 'นครราชสีมา', 'สงขลา', 'ชลบุรี',
            ]),
            'postal_code' => fake()->numerify('#####'),
            'phone' => fake()->numerify('0#-####-####'),
            'email' => fake()->unique()->safeEmail(),
            'is_active' => true,
        ];
    }
}
