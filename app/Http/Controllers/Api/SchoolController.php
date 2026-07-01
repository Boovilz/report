<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\School\StoreSchoolRequest;
use App\Http\Requests\School\UpdateSchoolRequest;
use App\Http\Resources\SchoolResource;
use App\Models\School;
use App\Repositories\Contracts\SchoolRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Controller: SchoolController
 *
 * จุดเข้าใช้งาน REST API สำหรับดูและจัดการข้อมูลโรงเรียน (master data)
 * ใช้ตอนเลือกโรงเรียนสังกัดในฟอร์มลงทะเบียน/สร้างรายงาน และตอนผู้ดูแลระบบจัดการรายชื่อโรงเรียน
 */
class SchoolController extends Controller
{
    public function __construct(
        private readonly SchoolRepositoryInterface $schoolRepository,
    ) {}

    /**
     * แสดงรายการโรงเรียนที่เปิดใช้งานอยู่ทั้งหมด
     */
    public function index(): JsonResponse
    {
        $this->authorize('viewAny', School::class);

        return SchoolResource::collection($this->schoolRepository->getActive())->response();
    }

    /**
     * สร้างข้อมูลโรงเรียนใหม่ (เฉพาะผู้ดูแลระบบ)
     */
    public function store(StoreSchoolRequest $request): JsonResponse
    {
        $school = $this->schoolRepository->create($request->validated());

        return SchoolResource::make($school)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * แสดงรายละเอียดโรงเรียนหนึ่งแห่ง
     */
    public function show(School $school): JsonResponse
    {
        $this->authorize('view', $school);

        return SchoolResource::make($school)->response();
    }

    /**
     * แก้ไขข้อมูลโรงเรียน (เฉพาะผู้ดูแลระบบ)
     */
    public function update(UpdateSchoolRequest $request, School $school): JsonResponse
    {
        $school = $this->schoolRepository->update($school, $request->validated());

        return SchoolResource::make($school)->response();
    }
}
