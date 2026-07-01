<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\TrainingReportStatus;
use App\Models\TrainingReport;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Filament Widget: TrainingReportStatsWidget
 *
 * แสดงสรุปตัวเลขภาพรวมของรายงานผลการอบรมบนหน้าแดชบอร์ดหลัก ได้แก่ จำนวนรายงานทั้งหมด
 * จำนวนรายงานที่รอตรวจสอบ จำนวนที่อนุมัติแล้ว และจำนวนที่ถูกตีกลับ
 * ช่วยให้ผู้บริหาร/ผู้ดูแลระบบเห็นสถานะงานโดยรวมได้ทันทีโดยไม่ต้องเข้าไปดูตารางข้อมูล
 */
class TrainingReportStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $total = TrainingReport::query()->count();
        $pending = TrainingReport::query()->where('status', TrainingReportStatus::Submitted)->count();
        $approved = TrainingReport::query()->where('status', TrainingReportStatus::Approved)->count();
        $rejected = TrainingReport::query()->where('status', TrainingReportStatus::Rejected)->count();

        return [
            Stat::make('รายงานทั้งหมด', (string) $total)
                ->description('จำนวนรายงานผลการอบรมทั้งหมดในระบบ')
                ->icon('heroicon-o-document-text')
                ->color('gray'),

            Stat::make('รอตรวจสอบ', (string) $pending)
                ->description('รายงานที่รอการอนุมัติจากผู้ตรวจสอบ')
                ->icon('heroicon-o-clock')
                ->color('warning'),

            Stat::make('อนุมัติแล้ว', (string) $approved)
                ->description('รายงานที่ผ่านการอนุมัติเรียบร้อยแล้ว')
                ->icon('heroicon-o-check-circle')
                ->color('success'),

            Stat::make('ตีกลับ', (string) $rejected)
                ->description('รายงานที่ถูกตีกลับให้แก้ไข')
                ->icon('heroicon-o-x-circle')
                ->color('danger'),
        ];
    }
}
