<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_training_reports_table
 *
 * สร้างตาราง "training_reports" ซึ่งเป็นตารางหลัก (core entity) ของระบบ
 * ใช้เก็บ "รายงานผลการเข้ารับการอบรม" ของครูแต่ละคน ตั้งแต่ข้อมูลการอบรม
 * (หลักสูตร หน่วยงานผู้จัด วันที่ จำนวนชั่วโมง) ไปจนถึงเนื้อหารายงานที่ครูกรอกเอง
 * เนื้อหาที่ระบบ AI ร่างให้ (ai_generated_content) และสถานะการตรวจสอบ/อนุมัติ
 * โดยเจ้าหน้าที่/ผู้บริหารสถานศึกษา (Approval Workflow)
 */
return new class extends Migration
{
    /**
     * รันคำสั่งสร้างตาราง (migrate)
     */
    public function up(): void
    {
        Schema::create('training_reports', function (Blueprint $table): void {
            $table->id();

            // UUID สาธารณะสำหรับอ้างอิงรายงานจากภายนอก (เช่น ลิงก์ดาวน์โหลด) โดยไม่เปิดเผย id จริง
            $table->uuid('uuid')->unique()->comment('รหัสอ้างอิงสาธารณะของรายงาน');

            // ผู้เขียนรายงาน (ครูผู้เข้ารับการอบรม) หากผู้ใช้ถูกลบ ห้ามลบรายงานทิ้งตาม (restrict)
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete()
                ->comment('ครูผู้เข้ารับการอบรม/ผู้สร้างรายงาน');

            // โรงเรียนต้นสังกัด ณ ขณะที่สร้างรายงาน (เก็บ snapshot แยกจาก users.school_id
            // เผื่อกรณีครูย้ายโรงเรียนภายหลัง ข้อมูลในรายงานเก่ายังต้องคงเดิม)
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete()
                ->comment('โรงเรียนต้นสังกัด ณ วันที่สร้างรายงาน');

            // ----- ข้อมูลหลักสูตรอบรม -----
            $table->string('course_title')->comment('ชื่อหลักสูตร/โครงการอบรม');
            $table->string('organizer')->comment('หน่วยงานผู้จัดอบรม');

            // รูปแบบการอบรม: onsite = อบรมในสถานที่, online = อบรมออนไลน์, hybrid = ผสมผสาน
            $table->string('training_type', 20)->default('onsite')
                ->comment('รูปแบบการอบรม: onsite, online, hybrid');

            $table->string('location')->nullable()->comment('สถานที่จัดอบรม');
            $table->date('start_date')->comment('วันที่เริ่มอบรม');
            $table->date('end_date')->comment('วันที่สิ้นสุดอบรม');
            $table->decimal('total_hours', 6, 2)->comment('จำนวนชั่วโมงการอบรมรวม');

            // ----- เนื้อหาที่ครูกรอกเอง (input สำหรับให้ AI นำไปร่างรายงาน) -----
            $table->text('objectives')->comment('วัตถุประสงค์ของการเข้าอบรม');
            $table->text('content_summary')->comment('สรุปเนื้อหาการอบรมที่ได้รับ');
            $table->text('knowledge_gained')->comment('ความรู้/ทักษะที่ได้รับจากการอบรม');
            $table->text('application_plan')->comment('แนวทางการนำความรู้ไปประยุกต์ใช้ในการปฏิบัติงาน');

            // ----- เนื้อหาที่ AI ร่างให้ -----
            $table->longText('ai_generated_content')->nullable()
                ->comment('เนื้อหารายงานฉบับสมบูรณ์ที่ AI ร่างให้จากข้อมูลข้างต้น');

            // สถานะการประมวลผล AI: not_generated, processing, generated, failed
            $table->string('ai_status', 20)->default('not_generated')
                ->comment('สถานะการร่างเนื้อหาโดย AI');
            $table->timestamp('ai_generated_at')->nullable()->comment('เวลาที่ AI ร่างเนื้อหาสำเร็จล่าสุด');
            $table->text('ai_error_message')->nullable()->comment('ข้อความข้อผิดพลาดล่าสุดจากการเรียก AI (ถ้ามี)');

            // ----- สถานะการตรวจสอบ/อนุมัติรายงาน (Approval Workflow) -----
            // draft = ร่าง, submitted = ส่งตรวจแล้ว, approved = อนุมัติแล้ว, rejected = ตีกลับ
            $table->string('status', 20)->default('draft')->comment('สถานะรายงาน');
            $table->timestamp('submitted_at')->nullable()->comment('วันเวลาที่ส่งรายงานเพื่อตรวจสอบ');

            // ผู้ตรวจสอบ/อนุมัติรายงาน (ผู้บริหาร/เจ้าหน้าที่) เก็บ null ได้หากผู้ตรวจถูกลบบัญชี
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete()
                ->comment('ผู้ตรวจสอบ/อนุมัติรายงาน');
            $table->timestamp('reviewed_at')->nullable()->comment('วันเวลาที่ตรวจสอบ/อนุมัติ');
            $table->text('rejection_reason')->nullable()->comment('เหตุผลกรณีตีกลับรายงาน');

            $table->timestamps();
            $table->softDeletes();

            // ----- ดัชนีสำหรับ query ที่ใช้บ่อย -----
            $table->index('status');
            $table->index('ai_status');
            $table->index(['user_id', 'status']);
            $table->index(['start_date', 'end_date']);
        });
    }

    /**
     * ย้อนกลับการ migrate (rollback)
     */
    public function down(): void
    {
        Schema::dropIfExists('training_reports');
    }
};
