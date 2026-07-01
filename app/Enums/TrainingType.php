<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Enum: TrainingType
 *
 * แทนรูปแบบการจัดอบรม ใช้ระบุว่าการอบรมที่ครูเข้าร่วมจัดในรูปแบบใด
 */
enum TrainingType: string implements HasLabel
{
    case Onsite = 'onsite';
    case Online = 'online';
    case Hybrid = 'hybrid';

    public function getLabel(): string
    {
        return match ($this) {
            self::Onsite => 'อบรมในสถานที่ (Onsite)',
            self::Online => 'อบรมออนไลน์ (Online)',
            self::Hybrid => 'อบรมแบบผสมผสาน (Hybrid)',
        };
    }
}
