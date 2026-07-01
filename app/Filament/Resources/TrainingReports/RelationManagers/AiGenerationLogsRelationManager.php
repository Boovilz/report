<?php

declare(strict_types=1);

namespace App\Filament\Resources\TrainingReports\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Filament Relation Manager: AiGenerationLogsRelationManager
 *
 * แสดงประวัติการเรียกใช้ OpenAI API เพื่อร่างเนื้อหาของรายงานฉบับนี้ทั้งหมด
 * ใช้เป็น audit trail สำหรับผู้ดูแลระบบตรวจสอบย้อนหลัง และติดตามปริมาณ token ที่ใช้ไป
 * เป็นแท็บย่อยแบบอ่านอย่างเดียว (read-only) ในหน้ารายละเอียดรายงาน
 */
class AiGenerationLogsRelationManager extends RelationManager
{
    protected static string $relationship = 'aiGenerationLogs';

    protected static ?string $title = 'ประวัติการร่างเนื้อหาด้วย AI';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('model')
                    ->label('โมเดล AI'),
                TextColumn::make('status')
                    ->label('ผลลัพธ์')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'success' ? 'success' : 'danger'),
                TextColumn::make('total_tokens')
                    ->label('จำนวน Token')
                    ->numeric(),
                TextColumn::make('duration_ms')
                    ->label('ระยะเวลา (ms)')
                    ->numeric(),
                TextColumn::make('requester.name')
                    ->label('ผู้สั่งร่างเนื้อหา'),
                TextColumn::make('created_at')
                    ->label('วันเวลา')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
