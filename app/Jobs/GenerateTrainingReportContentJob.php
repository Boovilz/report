<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\AiGenerationStatus;
use App\Models\TrainingReport;
use App\Models\User;
use App\Services\Ai\TrainingReportAiGenerationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Job: GenerateTrainingReportContentJob
 *
 * งานเบื้องหลัง (queued job) สำหรับสั่งให้ระบบ AI ร่างเนื้อหารายงานผลการอบรม
 * ทำงานแบบ asynchronous ผ่าน Laravel Queue เนื่องจากการเรียก OpenAI API ใช้เวลา
 * หลายวินาทีถึงหลักสิบวินาที หากทำแบบ synchronous จะทำให้ผู้ใช้ต้องรอหน้าเว็บค้าง
 *
 * เมื่อ Job ทำงานเสร็จ (ไม่ว่าสำเร็จหรือล้มเหลว) สถานะ ai_status ของรายงานจะถูกอัปเดต
 * ให้สะท้อนผลลัพธ์ล่าสุดเสมอ ฝั่ง Filament ใช้ polling/refresh เพื่อแสดงผลแบบเกือบเรียลไทม์
 */
class GenerateTrainingReportContentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * จำนวนครั้งสูงสุดที่ยอมให้ Laravel Queue ลองประมวลผล Job นี้ใหม่หากล้มเหลว
     */
    public int $tries = 3;

    /**
     * ระยะเวลาสูงสุด (วินาที) ที่ยอมให้ Job นี้ทำงานก่อนถูกถือว่า timeout
     */
    public int $timeout = 120;

    /**
     * ระยะเวลาหน่วง (วินาที) ก่อนลองประมวลผลใหม่แต่ละครั้ง เพิ่มขึ้นแบบ exponential backoff
     * เพื่อลดโอกาสยิงคำขอซ้ำไปยัง OpenAI ถี่เกินไปในกรณีที่ปัญหายังไม่คลี่คลาย
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function __construct(
        private readonly TrainingReport $trainingReport,
        private readonly User $requestedBy,
    ) {}

    /**
     * ประมวลผลงาน: เรียก TrainingReportAiGenerationService เพื่อร่างเนื้อหาด้วย AI
     */
    public function handle(TrainingReportAiGenerationService $aiGenerationService): void
    {
        $aiGenerationService->generate($this->trainingReport, $this->requestedBy);
    }

    /**
     * ถูกเรียกอัตโนมัติเมื่อ Job ล้มเหลวครบทุกครั้งที่กำหนดใน $tries แล้ว
     * บันทึกสถานะ "failed" ให้รายงาน เพื่อให้ผู้ใช้เห็นว่าการร่างเนื้อหาไม่สำเร็จ
     * แทนที่จะค้างอยู่ที่สถานะ "processing" ตลอดไป
     */
    public function failed(Throwable $exception): void
    {
        $this->trainingReport->forceFill([
            'ai_status' => AiGenerationStatus::Failed,
            'ai_error_message' => 'การร่างเนื้อหาด้วย AI ล้มเหลวหลังพยายามซ้ำครบตามจำนวนที่กำหนด: '.$exception->getMessage(),
        ])->save();
    }
}
