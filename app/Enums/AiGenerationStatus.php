<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

/**
 * Enum: AiGenerationStatus
 *
 * แทนสถานะการร่างเนื้อหารายงานผลการอบรมโดย AI (OpenAI) ของแต่ละรายงาน
 * เนื่องจากการเรียก OpenAI API ใช้เวลาและทำงานผ่าน Laravel Queue (asynchronous)
 * จึงจำเป็นต้องมีสถานะกลางเพื่อให้ผู้ใช้ทราบความคืบหน้าแบบเรียลไทม์ผ่าน Filament
 */
enum AiGenerationStatus: string implements HasColor, HasIcon, HasLabel
{
    case NotGenerated = 'not_generated';
    case Processing = 'processing';
    case Generated = 'generated';
    case Failed = 'failed';

    public function getLabel(): string
    {
        return match ($this) {
            self::NotGenerated => 'ยังไม่ได้ร่าง',
            self::Processing => 'กำลังร่างด้วย AI',
            self::Generated => 'ร่างสำเร็จ',
            self::Failed => 'ร่างไม่สำเร็จ',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::NotGenerated => 'gray',
            self::Processing => 'info',
            self::Generated => 'success',
            self::Failed => 'danger',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::NotGenerated => 'heroicon-o-minus-circle',
            self::Processing => 'heroicon-o-arrow-path',
            self::Generated => 'heroicon-o-sparkles',
            self::Failed => 'heroicon-o-exclamation-triangle',
        };
    }
}
