<?php

declare(strict_types=1);

namespace App\Filament\Resources\ActivityLogs;

use App\Enums\UserRole;
use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Filament\Resources\ActivityLogs\Tables\ActivityLogsTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Models\Activity;

/**
 * Filament Resource: ActivityLogResource
 *
 * หน้าจอผู้ดูแลระบบสำหรับตรวจสอบประวัติการเปลี่ยนแปลงข้อมูล (Audit Trail) ของทั้งระบบ
 * แสดงข้อมูลจากตาราง activity_log ที่บันทึกโดย spatie/laravel-activitylog โดยอัตโนมัติ
 * เป็นหน้าจอแบบอ่านอย่างเดียว (read-only) ไม่อนุญาตให้เพิ่ม/แก้ไข/ลบข้อมูลประวัติ
 * เพื่อรักษาความน่าเชื่อถือของหลักฐานการตรวจสอบ (immutable audit trail)
 */
class ActivityLogResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|\UnitEnum|null $navigationGroup = 'ระบบ';

    protected static ?string $navigationLabel = 'ประวัติการใช้งานระบบ';

    protected static ?string $modelLabel = 'ประวัติการใช้งานระบบ';

    protected static ?string $pluralModelLabel = 'ประวัติการใช้งานระบบ';

    protected static ?int $navigationSort = 1;

    public static function table(Table $table): Table
    {
        return ActivityLogsTable::configure($table);
    }

    /**
     * ปิดสิทธิ์การสร้างข้อมูลผ่าน Filament เนื่องจากประวัติถูกสร้างโดยระบบอัตโนมัติเท่านั้น
     */
    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * จำกัดสิทธิ์การเข้าถึงเมนูนี้เฉพาะผู้ดูแลระบบเท่านั้น เนื่องจาก Activity model
     * เป็นของแพ็กเกจภายนอก (spatie/laravel-activitylog) จึงไม่มี Laravel Policy ให้ค้นพบอัตโนมัติ
     */
    public static function canViewAny(): bool
    {
        return Auth::user()?->hasRole(UserRole::Admin->value) ?? false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivityLogs::route('/'),
        ];
    }
}
