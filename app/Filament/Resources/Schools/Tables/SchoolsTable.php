<?php

declare(strict_types=1);

namespace App\Filament\Resources\Schools\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

/**
 * Filament Table: SchoolsTable
 *
 * กำหนดตารางแสดงรายชื่อโรงเรียนในหน้าผู้ดูแลระบบ พร้อมการค้นหา เรียงลำดับ และกรองข้อมูล
 */
class SchoolsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('รหัสโรงเรียน')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('ชื่อโรงเรียน')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('affiliation')
                    ->label('สังกัด')
                    ->searchable(),
                TextColumn::make('province')
                    ->label('จังหวัด')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label('เบอร์โทรศัพท์'),
                TextColumn::make('users_count')
                    ->label('จำนวนครู')
                    ->counts('users')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('เปิดใช้งาน')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label('วันที่สร้าง')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('province')
                    ->label('จังหวัด')
                    ->options(fn () => \App\Models\School::query()
                        ->whereNotNull('province')
                        ->distinct()
                        ->orderBy('province')
                        ->pluck('province', 'province')
                        ->toArray()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
    }
}
