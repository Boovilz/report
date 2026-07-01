<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\ExportFormat;
use App\Http\Controllers\Controller;
use App\Http\Requests\TrainingReport\ExportTrainingReportRequest;
use App\Http\Requests\TrainingReport\RejectTrainingReportRequest;
use App\Http\Requests\TrainingReport\StoreTrainingReportRequest;
use App\Http\Requests\TrainingReport\UpdateTrainingReportRequest;
use App\Http\Resources\TrainingReportExportResource;
use App\Http\Resources\TrainingReportResource;
use App\Models\TrainingReport;
use App\Models\TrainingReportExport;
use App\Repositories\Contracts\TrainingReportRepositoryInterface;
use App\Services\TrainingReport\TrainingReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

/**
 * Controller: TrainingReportController
 *
 * จุดเข้าใช้งาน REST API สำหรับจัดการรายงานผลการอบรม (สำหรับแอปพลิเคชันภายนอก/มือถือ)
 * ทำหน้าที่เพียง "ประสานงาน" ระหว่างคำขอ HTTP, การตรวจสอบสิทธิ์ (Policy ผ่าน Form Request),
 * และชั้น business logic (TrainingReportService) เท่านั้น ไม่มี logic ทางธุรกิจอยู่ในชั้นนี้เลย
 *
 * งานจัดการรายงานฝั่งผู้บริหาร/ผู้ดูแลระบบแบบเต็มรูปแบบ (ตาราง, ฟิลเตอร์, กราฟสรุป) อยู่ที่
 * Filament Admin Panel (app/Filament/Resources) ส่วน Controller นี้เน้นรองรับไคลเอนต์ภายนอก
 */
class TrainingReportController extends Controller
{
    public function __construct(
        private readonly TrainingReportService $trainingReportService,
        private readonly TrainingReportRepositoryInterface $trainingReportRepository,
    ) {}

    /**
     * แสดงรายการรายงานผลการอบรมของผู้ใช้งานที่ล็อกอินอยู่ (แบ่งหน้า)
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', TrainingReport::class);

        $reports = $this->trainingReportRepository->paginateForUser(
            user: $request->user(),
            filters: $request->only('status'),
            perPage: (int) $request->integer('per_page', 15),
        );

        return TrainingReportResource::collection($reports)->response();
    }

    /**
     * สร้างรายงานผลการอบรมฉบับใหม่ (สถานะเริ่มต้น: ร่าง)
     */
    public function store(StoreTrainingReportRequest $request): JsonResponse
    {
        $trainingReport = $this->trainingReportService->create(
            author: $request->user(),
            attributes: $request->validated(),
        );

        return TrainingReportResource::make($trainingReport)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * แสดงรายละเอียดรายงานผลการอบรมฉบับหนึ่ง
     */
    public function show(TrainingReport $trainingReport): JsonResponse
    {
        $this->authorize('view', $trainingReport);

        return TrainingReportResource::make(
            $trainingReport->load(['school', 'reviewer']),
        )->response();
    }

    /**
     * แก้ไขข้อมูลรายงานผลการอบรม
     */
    public function update(UpdateTrainingReportRequest $request, TrainingReport $trainingReport): JsonResponse
    {
        $trainingReport = $this->trainingReportService->update($trainingReport, $request->validated());

        return TrainingReportResource::make($trainingReport)->response();
    }

    /**
     * ลบรายงานผลการอบรม (soft delete)
     */
    public function destroy(TrainingReport $trainingReport): Response
    {
        $this->authorize('delete', $trainingReport);

        $this->trainingReportService->delete($trainingReport);

        return response()->noContent();
    }

    /**
     * ส่งรายงานเพื่อรอการตรวจสอบจากผู้บริหาร/เจ้าหน้าที่
     */
    public function submit(TrainingReport $trainingReport): JsonResponse
    {
        $this->authorize('submit', $trainingReport);

        $trainingReport = $this->trainingReportService->submit($trainingReport);

        return TrainingReportResource::make($trainingReport)->response();
    }

    /**
     * อนุมัติรายงานผลการอบรม
     */
    public function approve(TrainingReport $trainingReport, Request $request): JsonResponse
    {
        $this->authorize('review', $trainingReport);

        $trainingReport = $this->trainingReportService->approve($trainingReport, $request->user());

        return TrainingReportResource::make($trainingReport)->response();
    }

    /**
     * ตีกลับรายงานผลการอบรมพร้อมเหตุผล
     */
    public function reject(RejectTrainingReportRequest $request, TrainingReport $trainingReport): JsonResponse
    {
        $trainingReport = $this->trainingReportService->reject(
            $trainingReport,
            $request->user(),
            $request->validated('rejection_reason'),
        );

        return TrainingReportResource::make($trainingReport)->response();
    }

    /**
     * สั่งให้ระบบ AI ร่างเนื้อหารายงานฉบับนี้แบบเบื้องหลัง (queued)
     */
    public function generateAiContent(TrainingReport $trainingReport, Request $request): JsonResponse
    {
        $this->authorize('generateAiContent', $trainingReport);

        $trainingReport = $this->trainingReportService->requestAiGeneration($trainingReport, $request->user());

        return TrainingReportResource::make($trainingReport)
            ->response()
            ->setStatusCode(Response::HTTP_ACCEPTED);
    }

    /**
     * สั่งส่งออกรายงานฉบับนี้เป็นไฟล์เอกสาร (Word/PDF) แบบเบื้องหลัง (queued)
     */
    public function export(ExportTrainingReportRequest $request, TrainingReport $trainingReport): JsonResponse
    {
        $exportRecord = $this->trainingReportService->requestExport(
            trainingReport: $trainingReport,
            requestedBy: $request->user(),
            format: ExportFormat::from($request->validated('format')),
        );

        return TrainingReportExportResource::make($exportRecord)
            ->response()
            ->setStatusCode(Response::HTTP_ACCEPTED);
    }

    /**
     * ดาวน์โหลดไฟล์เอกสารที่ส่งออกสำเร็จแล้ว
     */
    public function downloadExport(TrainingReport $trainingReport, TrainingReportExport $export): Response
    {
        $this->authorize('view', $trainingReport);

        abort_unless($export->training_report_id === $trainingReport->id, Response::HTTP_NOT_FOUND);
        abort_unless($export->status->value === 'completed' && $export->file_path, Response::HTTP_CONFLICT, 'ไฟล์ยังไม่พร้อมให้ดาวน์โหลด');

        $downloadName = sprintf('%s.%s', $trainingReport->course_title, $export->format->extension());

        return Storage::disk($export->disk)->download($export->file_path, $downloadName);
    }
}
