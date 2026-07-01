<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_training_report_exports_table
 *
 * สร้างตาราง "training_report_exports" ใช้บันทึกประวัติการส่งออกรายงาน
 * เป็นไฟล์ Word (.docx ผ่าน PHPWord) หรือ PDF (ผ่าน DomPDF) โดยงานส่งออกจะถูกประมวลผล
 * แบบเบื้องหลังผ่าน Laravel Queue (ExportTrainingReportJob) เนื่องจากการสร้างเอกสารใช้เวลา
 * ตารางนี้ทำหน้าที่เป็น "ใบเสร็จ" ของงานส่งออกแต่ละครั้ง เก็บสถานะและพาธไฟล์ผลลัพธ์
 */
return new class extends Migration
{
    /**
     * รันคำสั่งสร้างตาราง (migrate)
     */
    public function up(): void
    {
        Schema::create('training_report_exports', function (Blueprint $table): void {
            $table->id();

            // รายงานต้นทางที่ถูกส่งออก
            $table->foreignId('training_report_id')->constrained('training_reports')->cascadeOnDelete()
                ->comment('รายงานผลการอบรมต้นทางที่ถูกส่งออกเป็นไฟล์');

            // ผู้สั่งส่งออกไฟล์
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete()
                ->comment('ผู้สั่งส่งออกไฟล์');

            // รูปแบบไฟล์ที่ส่งออก: docx หรือ pdf
            $table->string('format', 10)->comment('รูปแบบไฟล์ที่ส่งออก: docx, pdf');

            // สถานะงานส่งออก: pending = รอประมวลผล, processing = กำลังสร้าง,
            // completed = สำเร็จ, failed = ล้มเหลว
            $table->string('status', 20)->default('pending')->comment('สถานะของงานส่งออก');

            $table->string('file_path')->nullable()->comment('พาธไฟล์ผลลัพธ์ในระบบจัดเก็บ');
            $table->string('disk', 50)->default('local')->comment('ชื่อ filesystem disk ที่ใช้จัดเก็บไฟล์ผลลัพธ์');
            $table->unsignedBigInteger('file_size')->nullable()->comment('ขนาดไฟล์ผลลัพธ์ (ไบต์)');
            $table->text('error_message')->nullable()->comment('ข้อความข้อผิดพลาดกรณีส่งออกล้มเหลว');
            $table->timestamp('completed_at')->nullable()->comment('เวลาที่ส่งออกสำเร็จ');

            $table->timestamps();

            $table->index(['training_report_id', 'format']);
            $table->index('status');
        });
    }

    /**
     * ย้อนกลับการ migrate (rollback)
     */
    public function down(): void
    {
        Schema::dropIfExists('training_report_exports');
    }
};
