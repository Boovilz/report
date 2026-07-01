<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Enum: ExportStatus
 *
 * แทนสถานะของงานส่งออกไฟล์ (Word/PDF) แต่ละครั้ง ที่ประมวลผลผ่าน Laravel Queue
 */
enum ExportStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'รอดำเนินการ',
            self::Processing => 'กำลังสร้างไฟล์',
            self::Completed => 'สำเร็จ',
            self::Failed => 'ล้มเหลว',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Processing => 'info',
            self::Completed => 'success',
            self::Failed => 'danger',
        };
    }
}
