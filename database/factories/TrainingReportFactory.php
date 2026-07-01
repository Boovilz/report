<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AiGenerationStatus;
use App\Enums\TrainingReportStatus;
use App\Enums\TrainingType;
use App\Models\School;
use App\Models\TrainingReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Factory: TrainingReportFactory
 *
 * สร้างข้อมูลรายงานผลการอบรมจำลองสำหรับการทดสอบและ seed ข้อมูลตัวอย่าง
 *
 * @extends Factory<TrainingReport>
 */
class TrainingReportFactory extends Factory
{
    protected $model = TrainingReport::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('-6 months', 'now');
        $endDate = (clone $startDate)->modify('+'.fake()->numberBetween(0, 4).' days');

        return [
            'uuid' => (string) Str::uuid(),
            'user_id' => User::factory(),
            'school_id' => School::factory(),
            'course_title' => 'หลักสูตรการพัฒนา'.fake()->randomElement([
                'การจัดการเรียนรู้เชิงรุก (Active Learning)',
                'การใช้เทคโนโลยีดิจิทัลเพื่อการศึกษา',
                'การวัดและประเมินผลการเรียนรู้',
                'การจัดการชั้นเรียนในศตวรรษที่ 21',
            ]),
            'organizer' => fake()->randomElement([
                'สำนักงานคณะกรรมการการศึกษาขั้นพื้นฐาน',
                'คุรุสภา',
                'มหาวิทยาลัยศรีนครินทรวิโรฒ',
                'สำนักงานเขตพื้นที่การศึกษา',
            ]),
            'training_type' => fake()->randomElement(TrainingType::cases()),
            'location' => fake()->city(),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_hours' => fake()->randomFloat(2, 3, 40),
            'objectives' => fake()->paragraph(3),
            'content_summary' => fake()->paragraph(5),
            'knowledge_gained' => fake()->paragraph(4),
            'application_plan' => fake()->paragraph(3),
            'ai_generated_content' => null,
            'ai_status' => AiGenerationStatus::NotGenerated,
            'status' => TrainingReportStatus::Draft,
        ];
    }

    /**
     * สถานะ: รายงานที่ AI ร่างเนื้อหาเสร็จสมบูรณ์แล้ว
     */
    public function aiGenerated(): static
    {
        return $this->state(fn (array $attributes): array => [
            'ai_generated_content' => fake()->paragraphs(6, true),
            'ai_status' => AiGenerationStatus::Generated,
            'ai_generated_at' => now(),
        ]);
    }

    /**
     * สถานะ: รายงานที่ส่งตรวจสอบแล้ว
     */
    public function submitted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TrainingReportStatus::Submitted,
            'submitted_at' => now(),
        ]);
    }

    /**
     * สถานะ: รายงานที่ได้รับการอนุมัติแล้ว
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TrainingReportStatus::Approved,
            'submitted_at' => now()->subDays(2),
            'reviewed_at' => now(),
        ]);
    }
}
