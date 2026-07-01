<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\TrainingReport;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Interface: TrainingReportRepositoryInterface
 *
 * สัญญา (contract) ของ Repository สำหรับเข้าถึงข้อมูลรายงานผลการอบรม
 * แยกชั้นการเข้าถึงข้อมูล (data access) ออกจากชั้น business logic (Service)
 * ทำให้สามารถสลับแหล่งข้อมูล หรือ mock ข้อมูลสำหรับทดสอบได้โดยไม่กระทบ Service
 */
interface TrainingReportRepositoryInterface
{
    /**
     * ค้นหารายงานผลการอบรมด้วยรหัสหลัก (id) พร้อมโยนข้อผิดพลาดหากไม่พบ
     */
    public function findOrFail(int $id): TrainingReport;

    /**
     * ค้นหารายงานผลการอบรมด้วยรหัสอ้างอิงสาธารณะ (uuid)
     */
    public function findByUuid(string $uuid): ?TrainingReport;

    /**
     * ดึงรายการรายงานทั้งหมดของผู้ใช้งานคนหนึ่ง เรียงจากล่าสุดไปเก่าสุด
     *
     * @return Collection<int, TrainingReport>
     */
    public function getForUser(User $user): Collection;

    /**
     * ดึงรายการรายงานแบบแบ่งหน้า (pagination) สำหรับผู้ใช้งานคนหนึ่ง
     * รองรับการกรองตามสถานะผ่าน $filters['status']
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginateForUser(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * สร้างรายงานผลการอบรมใหม่
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): TrainingReport;

    /**
     * แก้ไขข้อมูลรายงานผลการอบรม
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(TrainingReport $trainingReport, array $attributes): TrainingReport;

    /**
     * ลบรายงานผลการอบรม (soft delete)
     */
    public function delete(TrainingReport $trainingReport): bool;
}
