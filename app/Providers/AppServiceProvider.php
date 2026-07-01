<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Ai\OpenAiService;
use Illuminate\Support\ServiceProvider;

/**
 * Provider: AppServiceProvider
 *
 * ผูก (bind) service หลักของแอปพลิเคชันที่ต้องรับค่าคอนฟิกจากไฟล์ config/*.php
 * เข้าสู่ service container เพื่อให้สามารถ inject ผ่าน constructor ได้ทุกที่ในระบบ
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * ลงทะเบียน service ต่าง ๆ ของแอปพลิเคชันเข้าสู่ service container
     */
    public function register(): void
    {
        // ผูก OpenAiService ให้อ่านค่าคอนฟิกจาก config/openai.php โดยอัตโนมัติ
        // เมื่อถูก resolve จาก container ไม่ว่าจะ inject ผ่าน constructor หรือเรียกผ่าน app()
        $this->app->singleton(OpenAiService::class, function ($app): OpenAiService {
            return new OpenAiService(
                apiKey: (string) config('openai.api_key'),
                organization: config('openai.organization'),
                baseUrl: (string) config('openai.base_url'),
                defaultModel: (string) config('openai.model'),
                timeoutSeconds: (int) config('openai.timeout'),
                maxTokens: (int) config('openai.max_tokens'),
                temperature: (float) config('openai.temperature'),
                retryTimes: (int) config('openai.retry_times'),
                retryDelayMs: (int) config('openai.retry_delay_ms'),
            );
        });
    }

    /**
     * บูตค่าเริ่มต้นของแอปพลิเคชันหลังจากลงทะเบียน service ทั้งหมดเสร็จสิ้น
     */
    public function boot(): void
    {
        //
    }
}
