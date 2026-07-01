<?php

declare(strict_types=1);

namespace App\Filament\Resources\ActivityLogs\Pages;

use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use Filament\Resources\Pages\ListRecords;

/**
 * Filament Page: ListActivityLogs
 *
 * หน้ารายการประวัติการใช้งานระบบทั้งหมด ไม่มีปุ่ม "สร้างใหม่" เนื่องจากข้อมูลถูกสร้าง
 * โดยระบบอัตโนมัติผ่าน Activity Log เท่านั้น
 */
class ListActivityLogs extends ListRecords
{
    protected static string $resource = ActivityLogResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
