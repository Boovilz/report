<?php

declare(strict_types=1);

namespace App\Services\Ai\Data;

/**
 * Data Transfer Object: ChatCompletionResult
 *
 * ห่อหุ้มผลลัพธ์ที่ได้จากการเรียก OpenAI Chat Completions API ให้อยู่ในรูปแบบที่
 * อ่านง่ายและมีชนิดข้อมูลชัดเจน (type-safe) แทนการส่งต่อ array ดิบไปมาระหว่างชั้นต่าง ๆ
 */
final readonly class ChatCompletionResult
{
    public function __construct(
        // เนื้อหาข้อความที่ AI สร้างขึ้น (ผลลัพธ์หลักที่นำไปใช้งานต่อ)
        public string $content,
        // ชื่อโมเดลที่ใช้ประมวลผลจริง (OpenAI อาจคืนค่าโมเดลที่ต่างจากที่ร้องขอเล็กน้อย)
        public string $model,
        // จำนวน token ของฝั่งคำถาม/prompt
        public int $promptTokens,
        // จำนวน token ของฝั่งคำตอบ/completion
        public int $completionTokens,
        // จำนวน token รวมทั้งหมดที่ถูกใช้ในการเรียกครั้งนี้
        public int $totalTokens,
        // ระยะเวลาที่ใช้ในการเรียก API ทั้งหมด (มิลลิวินาที)
        public int $durationMs,
    ) {}
}
