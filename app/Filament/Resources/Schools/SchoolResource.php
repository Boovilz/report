<?php

declare(strict_types=1);

namespace App\Filament\Resources\Schools;

use App\Filament\Resources\Schools\Pages\CreateSchool;
use App\Filament\Resources\Schools\Pages\EditSchool;
use App\Filament\Resources\Schools\Pages\ListSchools;
use App\Filament\Resources\Schools\Schemas\SchoolForm;
use App\Filament\Resources\Schools\Tables\SchoolsTable;
use App\Models\School;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Filament Resource: SchoolResource
 *
 * หน้าจอผู้ดูแลระบบสำหรับจัดการข้อมูลโรงเรียน (master data) ในเมนู "โรงเรียน"
 * ครอบคลุมการเพิ่ม/แก้ไข/ลบ (soft delete) และการค้นหา/กรองรายชื่อโรงเรียน
 * การตรวจสอบสิทธิ์เข้าถึงเมนูนี้ผูกกับ App\Policies\SchoolPolicy โดยอัตโนมัติ (Filament policy auto-discovery)
 */
class SchoolResource extends Resource
{
    protected static ?string $model = School::class;

    /**
     * ไอคอนเมนูในแถบนำทางด้านซ้าย
     */
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    /**
     * กลุ่มเมนูในแถบนำทาง จัดหมวดหมู่ให้ผู้ดูแลระบบหาเมนูที่เกี่ยวข้องได้ง่าย
     */
    protected static string|\UnitEnum|null $navigationGroup = 'ข้อมูลหลัก';

    /**
     * ป้ายชื่อเมนูภาษาไทย
     */
    protected static ?string $navigationLabel = 'โรงเรียน';

    protected static ?string $modelLabel = 'โรงเรียน';

    protected static ?string $pluralModelLabel = 'โรงเรียน';

    /**
     * ลำดับการแสดงผลเมนูในกลุ่มนำทาง (เลขน้อยแสดงก่อน)
     */
    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return SchoolForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SchoolsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSchools::route('/'),
            'create' => CreateSchool::route('/create'),
            'edit' => EditSchool::route('/{record}/edit'),
        ];
    }

    /**
     * รวมข้อมูลที่ถูกลบแบบ soft delete เข้ามาในขอบเขตการค้นหาของ Resource
     * เพื่อให้ผู้ดูแลระบบสามารถกู้คืน (restore) รายการที่ถูกลบผ่านตัวกรอง TrashedFilter ได้
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
