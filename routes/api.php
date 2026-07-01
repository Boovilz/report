<?php

declare(strict_types=1);

/**
 * ไฟล์เส้นทาง: routes/api.php
 *
 * รวมเส้นทาง REST API ทั้งหมดของระบบ AI Training Report สำหรับไคลเอนต์ภายนอก
 * (เช่น แอปพลิเคชันมือถือ หรือระบบอื่นที่ต้องการเชื่อมต่อ) ทุกเส้นทางต้องยืนยันตัวตน
 * ผ่าน Laravel Sanctum (auth:sanctum) ยกเว้นเส้นทางที่ระบุไว้เป็นอย่างอื่นอย่างชัดเจน
 */

use App\Http\Controllers\Api\SchoolController;
use App\Http\Controllers\Api\TrainingReportController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// คืนข้อมูลผู้ใช้งานปัจจุบันที่ยืนยันตัวตนแล้ว (ใช้ตรวจสอบ token ฝั่ง client)
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->prefix('v1')->name('api.')->group(function (): void {

    // ----- โรงเรียน (master data) -----
    Route::apiResource('schools', SchoolController::class)->except(['destroy']);

    // ----- รายงานผลการอบรม -----
    Route::apiResource('training-reports', TrainingReportController::class);

    Route::prefix('training-reports/{training_report}')->name('training-reports.')->group(function (): void {
        // ส่งรายงานเพื่อรอตรวจสอบ
        Route::post('submit', [TrainingReportController::class, 'submit'])->name('submit');

        // อนุมัติ/ตีกลับรายงาน (สำหรับผู้ตรวจสอบ/ผู้ดูแลระบบ)
        Route::post('approve', [TrainingReportController::class, 'approve'])->name('approve');
        Route::post('reject', [TrainingReportController::class, 'reject'])->name('reject');

        // สั่งให้ AI ร่างเนื้อหารายงานแบบเบื้องหลัง
        Route::post('generate-ai-content', [TrainingReportController::class, 'generateAiContent'])->name('generate-ai-content');

        // สั่งส่งออกไฟล์เอกสาร และดาวน์โหลดไฟล์ที่ส่งออกสำเร็จแล้ว
        Route::post('export', [TrainingReportController::class, 'export'])->name('export');
        Route::get('exports/{export}/download', [TrainingReportController::class, 'downloadExport'])->name('exports.download');
    });
});
