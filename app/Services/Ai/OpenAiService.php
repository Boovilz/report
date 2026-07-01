<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Exceptions\OpenAiException;
use App\Services\Ai\Data\ChatCompletionResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Service: OpenAiService
 *
 * ชั้นบริการที่ทำหน้าที่สื่อสารกับ OpenAI Chat Completions API โดยตรง
 * ใช้ Laravel HTTP Client (Illuminate\Support\Facades\Http) เพื่อควบคุมการ retry,
 * timeout และการจัดการข้อผิดพลาดได้อย่างเต็มที่ โดยไม่ผูกติดกับ SDK ภายนอกที่อาจ
 * ไม่รองรับเวอร์ชัน PHP/Laravel ล่าสุด
 *
 * Service นี้ไม่รับรู้ domain ของ "รายงานผลการอบรม" เลย ทำหน้าที่เพียงส่ง prompt
 * ไปยัง OpenAI และคืนผลลัพธ์กลับมาเท่านั้น (Single Responsibility Principle)
 * ส่วนการประกอบ prompt และนำผลลัพธ์ไปใช้งานเป็นหน้าที่ของ TrainingReportAiGenerationService
 */
class OpenAiService
{
    public function __construct(
        private readonly string $apiKey,
        private readonly ?string $organization,
        private readonly string $baseUrl,
        private readonly string $defaultModel,
        private readonly int $timeoutSeconds,
        private readonly int $maxTokens,
        private readonly float $temperature,
        private readonly int $retryTimes,
        private readonly int $retryDelayMs,
    ) {}

    /**
     * เรียก OpenAI Chat Completions API เพื่อสร้างข้อความจาก System Prompt และ User Prompt
     * ที่กำหนด แล้วคืนผลลัพธ์เป็น ChatCompletionResult
     *
     * @throws OpenAiException เมื่อ API key ไม่ได้ตั้งค่า, เครือข่ายมีปัญหา, หรือ OpenAI ตอบกลับผิดปกติ
     */
    public function generateChatCompletion(string $systemPrompt, string $userPrompt): ChatCompletionResult
    {
        if (blank($this->apiKey)) {
            throw new OpenAiException('ยังไม่ได้ตั้งค่า OPENAI_API_KEY กรุณาตั้งค่าในไฟล์ .env ก่อนใช้งานฟีเจอร์นี้');
        }

        $startedAt = microtime(true);

        try {
            $response = Http::baseUrl($this->baseUrl)
                ->withToken($this->apiKey)
                ->when($this->organization, fn ($http) => $http->withHeaders([
                    'OpenAI-Organization' => $this->organization,
                ]))
                ->timeout($this->timeoutSeconds)
                ->retry($this->retryTimes, $this->retryDelayMs, throw: false)
                ->post('/chat/completions', [
                    'model' => $this->defaultModel,
                    'temperature' => $this->temperature,
                    'max_tokens' => $this->maxTokens,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                ]);
        } catch (ConnectionException $exception) {
            throw new OpenAiException(
                'ไม่สามารถเชื่อมต่อกับ OpenAI API ได้ กรุณาตรวจสอบการเชื่อมต่ออินเทอร์เน็ต',
                previous: $exception,
            );
        } catch (Throwable $exception) {
            throw new OpenAiException(
                'เกิดข้อผิดพลาดที่ไม่คาดคิดขณะเรียก OpenAI API: '.$exception->getMessage(),
                previous: $exception,
            );
        }

        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

        if ($response->failed()) {
            $errorMessage = $response->json('error.message') ?? $response->body();

            throw new OpenAiException(
                "OpenAI API ตอบกลับด้วยข้อผิดพลาด (HTTP {$response->status()}): {$errorMessage}",
            );
        }

        $content = $response->json('choices.0.message.content');

        if (blank($content)) {
            throw new OpenAiException('OpenAI API ตอบกลับสำเร็จ แต่ไม่พบเนื้อหาข้อความในผลลัพธ์');
        }

        return new ChatCompletionResult(
            content: trim($content),
            model: $response->json('model', $this->defaultModel),
            promptTokens: (int) $response->json('usage.prompt_tokens', 0),
            completionTokens: (int) $response->json('usage.completion_tokens', 0),
            totalTokens: (int) $response->json('usage.total_tokens', 0),
            durationMs: $durationMs,
        );
    }
}
