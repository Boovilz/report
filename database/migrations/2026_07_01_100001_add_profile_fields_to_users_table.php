<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_profile_fields_to_users_table
 *
 * เพิ่มคอลัมน์ข้อมูลส่วนตัว/ข้อมูลราชการของครูผู้ใช้งานเข้าไปในตาราง "users" ที่มาพร้อม Laravel
 * ได้แก่ เลขประจำตัวข้าราชการครู ตำแหน่ง วิทยฐานะ เบอร์โทร โรงเรียนที่สังกัด (FK -> schools)
 * และ Soft Delete เพื่อรองรับการ "ปิดใช้งานบัญชี" โดยไม่ลบข้อมูลถาวร
 *
 * บทบาท (role/permission) ของผู้ใช้จะถูกจัดการผ่านแพ็กเกจ spatie/laravel-permission
 * (ตาราง roles, permissions, model_has_roles) จึงไม่มีการเก็บคอลัมน์ role แบบ enum ที่นี่
 */
return new class extends Migration
{
    /**
     * รันคำสั่งแก้ไขตาราง (migrate)
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // เลขประจำตัวผู้ใช้งาน/เลขประจำตัวข้าราชการครู ใช้อ้างอิงในเอกสารราชการ
            $table->string('employee_id', 30)->nullable()->unique()->after('name')
                ->comment('เลขประจำตัวข้าราชการครู/เลขประจำตัวผู้ใช้งาน');

            // ตำแหน่งทางราชการ เช่น ครู, ครูชำนาญการ
            $table->string('position')->nullable()->after('employee_id')
                ->comment('ตำแหน่ง เช่น ครู, ครูชำนาญการพิเศษ');

            // วิทยฐานะ เช่น ไม่มีวิทยฐานะ, ชำนาญการ, ชำนาญการพิเศษ, เชี่ยวชาญ
            $table->string('academic_standing')->nullable()->after('position')
                ->comment('วิทยฐานะ');

            // เบอร์โทรศัพท์ติดต่อ
            $table->string('phone', 30)->nullable()->after('academic_standing')
                ->comment('เบอร์โทรศัพท์ติดต่อ');

            // โรงเรียนที่สังกัด อ้างอิงตาราง schools แบบ nullable
            // เพื่อไม่ให้การลบโรงเรียนกระทบผู้ใช้งาน (ตั้งเป็น null เมื่อโรงเรียนถูกลบ)
            $table->foreignId('school_id')->nullable()->after('phone')
                ->constrained('schools')->nullOnDelete()
                ->comment('โรงเรียนที่สังกัด');

            // สถานะเปิด/ปิดการใช้งานบัญชี ควบคุมโดยผู้ดูแลระบบ
            $table->boolean('is_active')->default(true)->after('school_id')
                ->comment('สถานะเปิด/ปิดใช้งานบัญชีผู้ใช้');

            // Soft Delete: ให้สามารถ "ลบ" ผู้ใช้งานได้โดยไม่สูญเสียประวัติรายงานที่เคยสร้างไว้
            $table->softDeletes();
        });
    }

    /**
     * ย้อนกลับการ migrate (rollback)
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('school_id');
            $table->dropSoftDeletes();
            $table->dropColumn([
                'employee_id',
                'position',
                'academic_standing',
                'phone',
                'is_active',
            ]);
        });
    }
};
