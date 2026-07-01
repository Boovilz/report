<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\School;
use Illuminate\Database\Eloquent\Collection;

/**
 * Interface: SchoolRepositoryInterface
 *
 * สัญญา (contract) ของ Repository สำหรับเข้าถึงข้อมูลโรงเรียน
 */
interface SchoolRepositoryInterface
{
    /**
     * ค้นหาโรงเรียนด้วยรหัสหลัก (id) พร้อมโยนข้อผิดพลาดหากไม่พบ
     */
    public function findOrFail(int $id): School;

    /**
     * ดึงรายการโรงเรียนที่เปิดใช้งานอยู่ทั้งหมด เรียงตามชื่อ
     *
     * @return Collection<int, School>
     */
    public function getActive(): Collection;

    /**
     * สร้างข้อมูลโรงเรียนใหม่
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): School;

    /**
     * แก้ไขข้อมูลโรงเรียน
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(School $school, array $attributes): School;
}
