<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_ai_generation_logs_table
 *
 * สร้างตาราง "ai_generation_logs" ใช้บันทึกประวัติการเรียกใช้ OpenAI API
 * ทุกครั้งที่มีการร่างเนื้อหารายงานผลการอบรมด้วย AI เพื่อวัตถุประสงค์ด้าน
 * การตรวจสอบย้อนหลัง (audit trail), การติดตามค่าใช้จ่าย (token usage/cost)
 * และการวิเคราะห์ประสิทธิภาพของ Prompt ที่ใช้งาน
 */
return new class extends Migration
{
    /**
     * รันคำสั่งสร้างตาราง (migrate)
     */
    public function up(): void
    {
        Schema::create('ai_generation_logs', function (Blueprint $table): void {
            $table->id();

            // รายงานที่ถูกร้องขอให้ AI ร่างเนื้อหา
            $table->foreignId('training_report_id')->constrained('training_reports')->cascadeOnDelete()
                ->comment('รายงานผลการอบรมที่เกี่ยวข้อง');

            // ผู้ที่กดสั่งให้ AI ร่างเนื้อหา
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete()
                ->comment('ผู้สั่งให้ระบบ AI ร่างเนื้อหา');

            $table->string('model', 100)->comment('ชื่อโมเดล AI ที่ใช้ เช่น gpt-4o-mini');
            $table->longText('prompt')->comment('ข้อความ Prompt ทั้งหมดที่ส่งไปยัง OpenAI API');
            $table->longText('response')->nullable()->comment('ข้อความผลลัพธ์ที่ได้รับกลับมา');

            // สถานะการเรียก API: success หรือ failed
            $table->string('status', 20)->comment('ผลลัพธ์การเรียก API: success, failed');
            $table->text('error_message')->nullable()->comment('รายละเอียดข้อผิดพลาด (ถ้ามี)');

            // ข้อมูลการใช้งาน token เพื่อคำนวณค่าใช้จ่าย
            $table->unsignedInteger('prompt_tokens')->nullable()->comment('จำนวน token ของ prompt');
            $table->unsignedInteger('completion_tokens')->nullable()->comment('จำนวน token ของผลลัพธ์');
            $table->unsignedInteger('total_tokens')->nullable()->comment('จำนวน token รวมทั้งหมด');

            // ระยะเวลาที่ใช้ในการเรียก API (มิลลิวินาที) ใช้ติดตามประสิทธิภาพ
            $table->unsignedInteger('duration_ms')->nullable()->comment('ระยะเวลาที่ใช้เรียก API (มิลลิวินาที)');

            $table->timestamps();

            $table->index('training_report_id');
            $table->index('status');
        });
    }

    /**
     * ย้อนกลับการ migrate (rollback)
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_generation_logs');
    }
};
