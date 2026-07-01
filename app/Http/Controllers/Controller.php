<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

/**
 * Controller: Controller (Base)
 *
 * คลาสฐาน (base class) ของ Controller ทั้งหมดในระบบ ผนวก AuthorizesRequests
 * เพื่อให้ทุก Controller เรียกใช้เมธอด $this->authorize() สำหรับตรวจสอบสิทธิ์ผ่าน
 * Laravel Policy ได้โดยตรงโดยไม่ต้อง import/ผนวก trait ซ้ำในแต่ละคลาส
 */
abstract class Controller
{
    use AuthorizesRequests;
}
