<?php

declare(strict_types=1);

namespace App\Filament\Resources\TrainingReports\RelationManagers;

use App\Models\TrainingReportExport;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

/**
 * Filament Relation Manager: ExportsRelationManager
 *
 * แสดงประวัติการส่งออกไฟล์เอกสาร (Word/PDF) ทั้งหมดของรายงานผลการอบรมฉบับนี้
 * พร้อมปุ่มดาวน์โหลดสำหรับไฟล์ที่สร้างสำเร็จแล้ว เป็นแท็บย่อยในหน้ารายละเอียดรายงาน
 * ไม่อนุญาตให้เพิ่ม/แก้ไข/ลบข้อมูลตรงจากหน้านี้ เนื่องจากงานส่งออกถูกสร้างผ่าน Action เท่านั้น
 */
class ExportsRelationManager extends RelationManager
{
    protected static string $relationship = 'exports';

    protected static ?string $title = 'ไฟล์ที่ส่งออก';

    /**
     * Relation Manager นี้ใช้แสดงข้อมูลอย่างเดียว จึงไม่จำเป็นต้องมีฟอร์มเพิ่ม/แก้ไข
     */
    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('format')
                    ->label('รูปแบบไฟล์')
                    ->badge(),
                TextColumn::make('status')
                    ->label('สถานะ')
                    ->badge(),
                TextColumn::make('requester.name')
                    ->label('ผู้สั่งส่งออก'),
                TextColumn::make('file_size')
                    ->label('ขนาดไฟล์')
                    ->formatStateUsing(fn (?int $state): string => $state ? number_format($state / 1024, 1).' KB' : '-'),
                TextColumn::make('created_at')
                    ->label('วันที่สั่งส่งออก')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('download')
                    ->label('ดาวน์โหลด')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('success')
                    ->visible(fn (TrainingReportExport $record): bool => $record->status->value === 'completed' && filled($record->file_path))
                    ->action(fn (TrainingReportExport $record) => Storage::disk($record->disk)->download(
                        $record->file_path,
                        $record->trainingReport->course_title.'.'.$record->format->extension(),
                    )),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
