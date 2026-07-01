<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Enums\AiGenerationStatus;
use App\Exceptions\OpenAiException;
use App\Models\AiGenerationLog;
use App\Models\TrainingReport;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Service: TrainingReportAiGenerationService
 *
 * ประสานงาน (orchestrate) การร่างเนื้อหารายงานผลการอบรมด้วย AI ทั้งกระบวนการ:
 * 1. ประกอบ Prompt จากข้อมูลรายงาน (TrainingReportPromptBuilder)
 * 2. เรียก OpenAI API (OpenAiService)
 * 3. บันทึกผลลัพธ์/ข้อผิดพลาดลง ai_generation_logs เพื่อ audit trail
 * 4. อัปเดตสถานะและเนื้อหาที่ร่างได้กลับเข้าตาราง training_reports
 *
 * เป็นจุดเดียวที่ถูกเรียกจากทั้ง Queue Job (GenerateTrainingReportContentJob) และ
 * ช่องทางอื่นในอนาคต (เช่น Artisan command หรือ API) เพื่อไม่ให้ business logic
 * ของการร่างเนื้อหาด้วย AI กระจัดกระจายอยู่หลายที่
 */
class TrainingReportAiGenerationService
{
    public function __construct(
        private readonly OpenAiService $openAiService,
        private readonly TrainingReportPromptBuilder $promptBuilder,
    ) {}

    /**
     * ร่างเนื้อหารายงานผลการอบรมด้วย AI และบันทึกผลลัพธ์ลงฐานข้อมูล
     * เมธอดนี้ไม่โยนข้อผิดพลาดออกไปให้ผู้เรียกใช้ (จับ OpenAiException ไว้ภายใน)
     * เพราะต้องการให้ Job จบการทำงานแบบ "สำเร็จ" เสมอ โดยผลลัพธ์ความสำเร็จ/ล้มเหลว
     * ของการเรียก AI จะสะท้อนผ่านฟิลด์ ai_status ของรายงานแทน
     */
    public function generate(TrainingReport $trainingReport, User $requestedBy): TrainingReport
    {
        $trainingReport->forceFill(['ai_status' => AiGenerationStatus::Processing])->save();

        $systemPrompt = $this->promptBuilder->buildSystemPrompt();
        $userPrompt = $this->promptBuilder->buildUserPrompt($trainingReport);

        try {
            $result = $this->openAiService->generateChatCompletion($systemPrompt, $userPrompt);

            DB::transaction(function () use ($trainingReport, $requestedBy, $systemPrompt, $userPrompt, $result): void {
                $trainingReport->forceFill([
                    'ai_generated_content' => $result->content,
                    'ai_status' => AiGenerationStatus::Generated,
                    'ai_generated_at' => now(),
                    'ai_error_message' => null,
                ])->save();

                AiGenerationLog::query()->create([
                    'training_report_id' => $trainingReport->id,
                    'requested_by' => $requestedBy->id,
                    'model' => $result->model,
                    'prompt' => $systemPrompt."\n\n".$userPrompt,
                    'response' => $result->content,
                    'status' => 'success',
                    'prompt_tokens' => $result->promptTokens,
                    'completion_tokens' => $result->completionTokens,
                    'total_tokens' => $result->totalTokens,
                    'duration_ms' => $result->durationMs,
                ]);
            });
        } catch (OpenAiException $exception) {
            Log::warning('training_report_ai_generation_failed', [
                'training_report_id' => $trainingReport->id,
                'message' => $exception->getMessage(),
            ]);

            DB::transaction(function () use ($trainingReport, $requestedBy, $systemPrompt, $userPrompt, $exception): void {
                $trainingReport->forceFill([
                    'ai_status' => AiGenerationStatus::Failed,
                    'ai_error_message' => $exception->getMessage(),
                ])->save();

                AiGenerationLog::query()->create([
                    'training_report_id' => $trainingReport->id,
                    'requested_by' => $requestedBy->id,
                    'model' => config('openai.model'),
                    'prompt' => $systemPrompt."\n\n".$userPrompt,
                    'response' => null,
                    'status' => 'failed',
                    'error_message' => $exception->getMessage(),
                ]);
            });
        }

        return $trainingReport->refresh();
    }
}
