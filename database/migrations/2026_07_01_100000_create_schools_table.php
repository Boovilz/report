<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_schools_table
 *
 * สร้างตาราง "schools" สำหรับเก็บข้อมูลโรงเรียน/หน่วยงานต้นสังกัดของครูผู้ใช้งานระบบ
 * ตารางนี้เป็นข้อมูลหลัก (master data) ที่ผู้ใช้งาน (User/ครู) จะอ้างอิงถึง
 * เพื่อระบุว่าสังกัดโรงเรียนใด ใช้แสดงผลในรายงานผลการอบรมและใช้กรองข้อมูลในหน้าผู้ดูแลระบบ
 */
return new class extends Migration
{
    /**
     * รันคำสั่งสร้างตาราง (migrate)
     */
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table): void {
            // คีย์หลักแบบ auto-increment
            $table->id();

            // รหัสโรงเรียน (รหัส SMIS/รหัสกระทรวงศึกษาธิการ) ต้องไม่ซ้ำกัน
            $table->string('code', 20)->unique()->comment('รหัสโรงเรียน (10 หลัก)');

            // ชื่อโรงเรียน
            $table->string('name')->comment('ชื่อโรงเรียน/สถานศึกษา');

            // หน่วยงานต้นสังกัด เช่น สพฐ., สช., อปท., อาชีวศึกษา
            $table->string('affiliation')->nullable()->comment('หน่วยงานต้นสังกัด เช่น สพฐ., สช.');

            // เขตพื้นที่การศึกษาที่กำกับดูแล
            $table->string('education_service_area')->nullable()->comment('เขตพื้นที่การศึกษา');

            // ที่อยู่แบบเต็ม
            $table->text('address')->nullable()->comment('ที่อยู่ของโรงเรียน');

            // ข้อมูลการปกครองส่วนท้องถิ่น แยกเป็นรายฟิลด์เพื่อให้ค้นหา/กรองได้ง่าย
            $table->string('district')->nullable()->comment('อำเภอ/เขต');
            $table->string('province')->nullable()->comment('จังหวัด');
            $table->string('postal_code', 10)->nullable()->comment('รหัสไปรษณีย์');

            // ข้อมูลติดต่อ
            $table->string('phone', 30)->nullable()->comment('เบอร์โทรศัพท์');
            $table->string('email')->nullable()->comment('อีเมลติดต่อโรงเรียน');

            // สถานะการใช้งาน ใช้สำหรับปิดการใช้งานโรงเรียนโดยไม่ต้องลบข้อมูลจริง
            $table->boolean('is_active')->default(true)->comment('สถานะเปิด/ปิดการใช้งาน');

            // ประทับเวลาสร้าง/แก้ไข
            $table->timestamps();

            // Soft Delete: เก็บประวัติแม้ลบข้อมูล เพื่อรักษาความสัมพันธ์กับรายงานเก่า
            $table->softDeletes();

            // ดัชนีสำหรับการค้นหา/กรองที่ใช้บ่อยในหน้าผู้ดูแลระบบ
            $table->index(['province', 'district']);
            $table->index('is_active');
        });
    }

    /**
     * ย้อนกลับการ migrate (rollback)
     */
    public function down(): void
    {
        Schema::dropIfExists('schools');
    }
};
