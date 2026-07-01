<?php

declare(strict_types=1);

namespace App\Filament\Resources\TrainingReports\Tables;

use App\Enums\AiGenerationStatus;
use App\Enums\ExportFormat;
use App\Enums\TrainingReportStatus;
use App\Models\TrainingReport;
use App\Services\TrainingReport\TrainingReportService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

/**
 * Filament Table: TrainingReportsTable
 *
 * กำหนดตารางแสดงรายการรายงานผลการอบรมในหน้าผู้ดูแลระบบ พร้อม Action พิเศษที่เชื่อมกับ
 * ชั้น business logic (TrainingReportService) ได้แก่ สั่งร่างเนื้อหาด้วย AI, อนุมัติ, ตีกลับ,
 * และส่งออกไฟล์เอกสาร (Word/PDF) ซึ่งทั้งหมดประมวลผลแบบเบื้องหลังผ่าน Laravel Queue
 */
class TrainingReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('course_title')
                    ->label('ชื่อหลักสูตร/โครงการอบรม')
                    ->searchable()
                    ->wrap()
                    ->weight('bold')
                    ->limit(50),
                TextColumn::make('user.name')
                    ->label('ผู้เขียนรายงาน')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('school.name')
                    ->label('โรงเรียน')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('training_type')
                    ->label('รูปแบบ')
                    ->badge(),
                TextColumn::make('total_hours')
                    ->label('ชั่วโมง')
                    ->numeric(decimalPlaces: 1)
                    ->sortable(),
                TextColumn::make('start_date')
                    ->label('วันที่อบรม')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('ai_status')
                    ->label('สถานะ AI')
                    ->badge(),
                TextColumn::make('status')
                    ->label('สถานะรายงาน')
                    ->badge(),
                TextColumn::make('submitted_at')
                    ->label('วันที่ส่งตรวจ')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('วันที่สร้าง')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('สถานะรายงาน')
                    ->options(TrainingReportStatus::class),
                SelectFilter::make('ai_status')
                    ->label('สถานะ AI')
                    ->options(AiGenerationStatus::class),
                SelectFilter::make('school_id')
                    ->label('โรงเรียน')
                    ->relationship('school', 'name')
                    ->searchable(),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                ActionGroup::make([
                    Action::make('generateAiContent')
                        ->label('สั่งร่างเนื้อหาด้วย AI')
                        ->icon(Heroicon::OutlinedSparkles)
                        ->color('info')
                        ->visible(fn (TrainingReport $record): bool => $record->isEditable()
                            && $record->ai_status !== AiGenerationStatus::Processing)
                        ->requiresConfirmation()
                        ->modalDescription('ระบบจะส่งข้อมูลรายงานนี้ไปยัง OpenAI เพื่อร่างเนื้อหาฉบับสมบูรณ์ อาจใช้เวลาสักครู่')
                        ->action(function (TrainingReport $record, TrainingReportService $service): void {
                            $service->requestAiGeneration($record, auth()->user());

                            Notification::make()
                                ->title('ส่งคำขอร่างเนื้อหาด้วย AI แล้ว')
                                ->body('ระบบกำลังประมวลผลเบื้องหลัง กรุณารีเฟรชหน้าอีกครั้งในอีกสักครู่')
                                ->success()
                                ->send();
                        }),

                    Action::make('approve')
                        ->label('อนุมัติรายงาน')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->visible(fn (TrainingReport $record): bool => $record->status === TrainingReportStatus::Submitted)
                        ->requiresConfirmation()
                        ->modalDescription('ยืนยันการอนุมัติรายงานฉบับนี้หรือไม่?')
                        ->action(function (TrainingReport $record, TrainingReportService $service): void {
                            $service->approve($record, auth()->user());

                            Notification::make()
                                ->title('อนุมัติรายงานเรียบร้อยแล้ว')
                                ->success()
                                ->send();
                        }),

                    Action::make('reject')
                        ->label('ตีกลับรายงาน')
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('danger')
                        ->visible(fn (TrainingReport $record): bool => $record->status === TrainingReportStatus::Submitted)
                        ->schema([
                            Textarea::make('rejection_reason')
                                ->label('เหตุผลในการตีกลับ')
                                ->required()
                                ->minLength(5)
                                ->rows(3),
                        ])
                        ->action(function (TrainingReport $record, array $data, TrainingReportService $service): void {
                            $service->reject($record, auth()->user(), $data['rejection_reason']);

                            Notification::make()
                                ->title('ตีกลับรายงานเรียบร้อยแล้ว')
                                ->warning()
                                ->send();
                        }),

                    Action::make('exportWord')
                        ->label('ส่งออกเป็น Word')
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->color('gray')
                        ->action(function (TrainingReport $record, TrainingReportService $service): void {
                            $service->requestExport($record, auth()->user(), ExportFormat::Docx);

                            Notification::make()
                                ->title('กำลังสร้างไฟล์ Word')
                                ->body('เมื่อสร้างเสร็จแล้วสามารถดาวน์โหลดได้จากแท็บ "ไฟล์ที่ส่งออก" ในหน้ารายละเอียดรายงาน')
                                ->success()
                                ->send();
                        }),

                    Action::make('exportPdf')
                        ->label('ส่งออกเป็น PDF')
                        ->icon(Heroicon::OutlinedDocument)
                        ->color('gray')
                        ->action(function (TrainingReport $record, TrainingReportService $service): void {
                            $service->requestExport($record, auth()->user(), ExportFormat::Pdf);

                            Notification::make()
                                ->title('กำลังสร้างไฟล์ PDF')
                                ->body('เมื่อสร้างเสร็จแล้วสามารถดาวน์โหลดได้จากแท็บ "ไฟล์ที่ส่งออก" ในหน้ารายละเอียดรายงาน')
                                ->success()
                                ->send();
                        }),
                ])
                    ->label('จัดการ')
                    ->icon(Heroicon::OutlinedEllipsisVertical),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
