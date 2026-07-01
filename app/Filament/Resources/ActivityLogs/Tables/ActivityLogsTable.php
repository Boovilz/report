<?php

declare(strict_types=1);

namespace App\Filament\Resources\ActivityLogs\Tables;

use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Filament Table: ActivityLogsTable
 *
 * กำหนดตารางแสดงประวัติการเปลี่ยนแปลงข้อมูล (Audit Trail) พร้อมตัวกรองตามประเภทข้อมูล
 * และเหตุการณ์ (สร้าง/แก้ไข/ลบ) และปุ่มดูรายละเอียดการเปลี่ยนแปลงแบบเต็ม (ค่าก่อน/หลัง)
 */
class ActivityLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('วันเวลา')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
                TextColumn::make('log_name')
                    ->label('หมวดข้อมูล')
                    ->badge(),
                TextColumn::make('event')
                    ->label('เหตุการณ์')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'created' => 'success',
                        'updated' => 'warning',
                        'deleted' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('subject_type')
                    ->label('ประเภทข้อมูล')
                    ->formatStateUsing(fn (?string $state): string => $state ? class_basename($state) : '-'),
                TextColumn::make('description')
                    ->label('รายละเอียด')
                    ->wrap(),
                TextColumn::make('causer.name')
                    ->label('ผู้ดำเนินการ')
                    ->default('ระบบ'),
            ])
            ->filters([
                SelectFilter::make('event')
                    ->label('เหตุการณ์')
                    ->options([
                        'created' => 'สร้างใหม่',
                        'updated' => 'แก้ไข',
                        'deleted' => 'ลบ',
                    ]),
                SelectFilter::make('log_name')
                    ->label('หมวดข้อมูล')
                    ->options([
                        'user' => 'ผู้ใช้งาน',
                        'school' => 'โรงเรียน',
                        'training_report' => 'รายงานผลการอบรม',
                    ]),
            ])
            ->recordActions([
                ViewAction::make()
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('วันเวลา')
                            ->dateTime('d/m/Y H:i:s'),
                        TextEntry::make('causer.name')
                            ->label('ผู้ดำเนินการ')
                            ->default('ระบบ'),
                        TextEntry::make('description')
                            ->label('รายละเอียด'),
                        TextEntry::make('properties')
                            ->label('ข้อมูลก่อน/หลังการเปลี่ยนแปลง')
                            ->formatStateUsing(fn ($state) => json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))
                            ->columnSpanFull(),
                    ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
