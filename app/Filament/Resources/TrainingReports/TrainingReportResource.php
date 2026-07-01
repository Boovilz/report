<?php

declare(strict_types=1);

namespace App\Filament\Resources\TrainingReports;

use App\Enums\TrainingReportStatus;
use App\Filament\Resources\TrainingReports\Pages\CreateTrainingReport;
use App\Filament\Resources\TrainingReports\Pages\EditTrainingReport;
use App\Filament\Resources\TrainingReports\Pages\ListTrainingReports;
use App\Filament\Resources\TrainingReports\Pages\ViewTrainingReport;
use App\Filament\Resources\TrainingReports\RelationManagers\AiGenerationLogsRelationManager;
use App\Filament\Resources\TrainingReports\RelationManagers\ExportsRelationManager;
use App\Filament\Resources\TrainingReports\Schemas\TrainingReportForm;
use App\Filament\Resources\TrainingReports\Tables\TrainingReportsTable;
use App\Models\TrainingReport;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Filament Resource: TrainingReportResource
 *
 * หน้าจอผู้ดูแลระบบหลักของระบบ AI Training Report ใช้จัดการรายงานผลการอบรมทั้งหมด
 * รองรับการดู/แก้ไข/ลบ (soft delete) พร้อม Action เฉพาะทางธุรกิจ ได้แก่ สั่งร่างเนื้อหา
 * ด้วย AI, อนุมัติ/ตีกลับรายงาน และส่งออกไฟล์เอกสาร (Word/PDF) ผ่านแท็บที่เกี่ยวข้อง
 */
class TrainingReportResource extends Resource
{
    protected static ?string $model = TrainingReport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|\UnitEnum|null $navigationGroup = 'รายงานผลการอบรม';

    protected static ?string $navigationLabel = 'รายงานผลการอบรม';

    protected static ?string $modelLabel = 'รายงานผลการอบรม';

    protected static ?string $pluralModelLabel = 'รายงานผลการอบรม';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'course_title';

    /**
     * ฟิลด์ที่ใช้ค้นหาแบบ global search ในแถบค้นหาด้านบนของแผงควบคุม
     *
     * @return array<int, string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['course_title', 'organizer'];
    }

    /**
     * แสดงตัวเลขจำนวนรายงานที่ "รอตรวจสอบ" เป็น badge สีเตือนบนเมนู
     * เพื่อให้ผู้ตรวจสอบ/ผู้ดูแลระบบเห็นงานค้างได้ทันทีโดยไม่ต้องเปิดเข้าไปดู
     */
    public static function getNavigationBadge(): ?string
    {
        $pendingCount = static::getModel()::query()
            ->where('status', TrainingReportStatus::Submitted)
            ->count();

        return $pendingCount > 0 ? (string) $pendingCount : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return TrainingReportForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TrainingReportsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ExportsRelationManager::class,
            AiGenerationLogsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTrainingReports::route('/'),
            'create' => CreateTrainingReport::route('/create'),
            'view' => ViewTrainingReport::route('/{record}'),
            'edit' => EditTrainingReport::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
