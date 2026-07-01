<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

/**
 * Enum: TrainingReportStatus
 *
 * แทนสถานะ "วงจรชีวิต" ของรายงานผลการอบรม (Approval Workflow) ตั้งแต่ครูเริ่มร่างรายงาน
 * จนกระทั่งผู้บริหาร/เจ้าหน้าที่ตรวจสอบและอนุมัติ หรือ ตีกลับให้แก้ไข
 *
 * Draft      -> ครูกำลังร่างรายงาน ยังไม่ส่งตรวจ แก้ไขได้อิสระ
 * Submitted  -> ครูส่งรายงานเพื่อรอการตรวจสอบแล้ว ห้ามแก้ไขเนื้อหาอีก
 * Approved   -> ผู้ตรวจสอบอนุมัติรายงานแล้ว ถือเป็นฉบับสมบูรณ์
 * Rejected   -> ผู้ตรวจสอบตีกลับ ต้องแก้ไขแล้วส่งใหม่ (กลับไปเป็น draft ได้)
 */
enum TrainingReportStatus: string implements HasColor, HasIcon, HasLabel
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';

    /**
     * ป้ายชื่อภาษาไทยสำหรับแสดงผลใน UI (Filament ใช้ interface นี้อัตโนมัติ)
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'ร่าง',
            self::Submitted => 'รอตรวจสอบ',
            self::Approved => 'อนุมัติแล้ว',
            self::Rejected => 'ตีกลับ',
        };
    }

    /**
     * สีของ Badge ที่ใช้แสดงสถานะในตาราง/หน้ารายละเอียด
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Submitted => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }

    /**
     * ไอคอนประกอบสถานะ
     */
    public function getIcon(): ?string
    {
        return match ($this) {
            self::Draft => 'heroicon-o-pencil',
            self::Submitted => 'heroicon-o-clock',
            self::Approved => 'heroicon-o-check-circle',
            self::Rejected => 'heroicon-o-x-circle',
        };
    }

    /**
     * ตรวจสอบว่าสถานะปัจจุบันอนุญาตให้แก้ไขเนื้อหารายงานได้หรือไม่
     * (แก้ไขได้เฉพาะตอนร่าง หรือ ถูกตีกลับเท่านั้น)
     */
    public function isEditable(): bool
    {
        return match ($this) {
            self::Draft, self::Rejected => true,
            self::Submitted, self::Approved => false,
        };
    }
}
