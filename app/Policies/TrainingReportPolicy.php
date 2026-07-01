<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\TrainingReport;
use App\Models\User;

/**
 * Policy: TrainingReportPolicy
 *
 * กำหนดกฎการเข้าถึง/แก้ไขข้อมูลรายงานผลการอบรม (Laravel Authorization)
 * หลักการ: ครู (teacher) จัดการได้เฉพาะรายงานของตนเองและเฉพาะตอนที่ยังแก้ไขได้
 * ผู้ตรวจสอบ (reviewer) และผู้ดูแลระบบ (admin) เข้าถึงรายงานได้ทั้งหมดเพื่อตรวจสอบ/อนุมัติ
 */
class TrainingReportPolicy
{
    /**
     * ผู้ใช้ทุกคนที่ล็อกอินแล้วสามารถดูรายการรายงานได้
     * (ขอบเขตข้อมูลที่เห็นจริง ๆ ถูกจำกัดผ่าน query scope ในชั้น Repository/Filament Resource)
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * ดูรายละเอียดรายงานได้ถ้าเป็นเจ้าของรายงาน หรือมีบทบาทผู้ตรวจสอบ/ผู้ดูแลระบบ
     */
    public function view(User $user, TrainingReport $trainingReport): bool
    {
        return $trainingReport->user_id === $user->id
            || $user->hasAnyRole([UserRole::Admin->value, UserRole::Reviewer->value]);
    }

    /**
     * ผู้ใช้ที่มีบทบาทครูหรือผู้ดูแลระบบสามารถสร้างรายงานใหม่ได้
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole([UserRole::Teacher->value, UserRole::Admin->value]);
    }

    /**
     * แก้ไขรายงานได้เฉพาะเจ้าของรายงานเดิม และรายงานต้องอยู่ในสถานะที่แก้ไขได้ (draft/rejected)
     * หรือผู้ดูแลระบบซึ่งแก้ไขได้ทุกสถานะ
     */
    public function update(User $user, TrainingReport $trainingReport): bool
    {
        if ($user->hasRole(UserRole::Admin->value)) {
            return true;
        }

        return $trainingReport->user_id === $user->id && $trainingReport->isEditable();
    }

    /**
     * ลบรายงานได้เฉพาะเจ้าของรายงานที่ยังเป็นสถานะร่าง หรือผู้ดูแลระบบ
     */
    public function delete(User $user, TrainingReport $trainingReport): bool
    {
        if ($user->hasRole(UserRole::Admin->value)) {
            return true;
        }

        return $trainingReport->user_id === $user->id && $trainingReport->isEditable();
    }

    /**
     * สั่งให้ AI ร่างเนื้อหารายงานได้เฉพาะเจ้าของรายงานที่ยังแก้ไขได้ หรือผู้ดูแลระบบ
     */
    public function generateAiContent(User $user, TrainingReport $trainingReport): bool
    {
        if ($user->hasRole(UserRole::Admin->value)) {
            return true;
        }

        return $trainingReport->user_id === $user->id && $trainingReport->isEditable();
    }

    /**
     * ส่งออกไฟล์ (Word/PDF) ได้ถ้าเป็นเจ้าของรายงาน หรือมีบทบาทผู้ตรวจสอบ/ผู้ดูแลระบบ
     */
    public function export(User $user, TrainingReport $trainingReport): bool
    {
        return $this->view($user, $trainingReport);
    }

    /**
     * ส่งรายงานเพื่อรอตรวจสอบได้เฉพาะเจ้าของรายงานที่ยังอยู่ในสถานะแก้ไขได้
     */
    public function submit(User $user, TrainingReport $trainingReport): bool
    {
        return $trainingReport->user_id === $user->id && $trainingReport->isEditable();
    }

    /**
     * อนุมัติ/ตีกลับรายงานได้เฉพาะผู้ตรวจสอบหรือผู้ดูแลระบบเท่านั้น
     */
    public function review(User $user, TrainingReport $trainingReport): bool
    {
        return $user->hasAnyRole([UserRole::Admin->value, UserRole::Reviewer->value]);
    }

    /**
     * กู้คืนรายงานที่ถูกลบได้เฉพาะผู้ดูแลระบบ
     */
    public function restore(User $user, TrainingReport $trainingReport): bool
    {
        return $user->hasRole(UserRole::Admin->value);
    }

    /**
     * ลบรายงานถาวรได้เฉพาะผู้ดูแลระบบ
     */
    public function forceDelete(User $user, TrainingReport $trainingReport): bool
    {
        return $user->hasRole(UserRole::Admin->value);
    }
}
