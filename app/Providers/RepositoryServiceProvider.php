<?php

declare(strict_types=1);

namespace App\Providers;

use App\Repositories\Contracts\SchoolRepositoryInterface;
use App\Repositories\Contracts\TrainingReportRepositoryInterface;
use App\Repositories\SchoolRepository;
use App\Repositories\TrainingReportRepository;
use Illuminate\Support\ServiceProvider;

/**
 * Provider: RepositoryServiceProvider
 *
 * ผูก (bind) interface ของแต่ละ Repository เข้ากับ implementation จริงที่ใช้งาน
 * ในระบบ ณ ปัจจุบัน ทำให้ชั้น Service สามารถ inject ผ่าน interface ได้โดยไม่ผูกติด
 * กับ implementation ตายตัว (Dependency Inversion Principle)
 */
class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * รายการ binding ระหว่าง interface และ implementation ของ Repository แต่ละตัว
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        TrainingReportRepositoryInterface::class => TrainingReportRepository::class,
        SchoolRepositoryInterface::class => SchoolRepository::class,
    ];
}
