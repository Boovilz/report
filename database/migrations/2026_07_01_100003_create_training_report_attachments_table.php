<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_training_report_attachments_table
 *
 * สร้างตาราง "training_report_attachments" สำหรับเก็บไฟล์แนบประกอบรายงานผลการอบรม
 * เช่น เกียรติบัตร (certificate), ภาพถ่ายกิจกรรม, เอกสารประกอบอื่น ๆ
 * ไฟล์จริงจะถูกจัดเก็บผ่าน Laravel Filesystem (storage/app) ส่วนตารางนี้เก็บเพียง metadata
 */
return new class extends Migration
{
    /**
     * รันคำสั่งสร้างตาราง (migrate)
     */
    public function up(): void
    {
        Schema::create('training_report_attachments', function (Blueprint $table): void {
            $table->id();

            // รายงานที่ไฟล์นี้แนบอยู่ด้วย ลบรายงาน -> ลบไฟล์แนบทั้งหมดตาม (cascade)
            $table->foreignId('training_report_id')->constrained('training_reports')->cascadeOnDelete()
                ->comment('รายงานผลการอบรมที่ไฟล์นี้เป็นไฟล์แนบ');

            // ผู้ที่อัปโหลดไฟล์ (ปกติคือเจ้าของรายงาน)
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete()
                ->comment('ผู้อัปโหลดไฟล์แนบ');

            $table->string('file_name')->comment('ชื่อไฟล์ต้นฉบับที่ผู้ใช้อัปโหลด');
            $table->string('file_path')->comment('พาธของไฟล์ในระบบจัดเก็บ (storage disk)');
            $table->string('disk', 50)->default('local')->comment('ชื่อ filesystem disk ที่ใช้จัดเก็บไฟล์');
            $table->string('mime_type', 150)->nullable()->comment('ประเภทไฟล์ (MIME type)');
            $table->unsignedBigInteger('file_size')->comment('ขนาดไฟล์ (หน่วยเป็นไบต์)');

            $table->timestamps();
            $table->softDeletes();

            $table->index('training_report_id');
        });
    }

    /**
     * ย้อนกลับการ migrate (rollback)
     */
    public function down(): void
    {
        Schema::dropIfExists('training_report_attachments');
    }
};
