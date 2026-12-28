<?php

namespace App\Services;

use App\Models\Apply;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;

/**
 * แอดมินเปลี่ยนสถานะทั้งคอร์สพร้อมกัน: "ยืนยันแล้ว" → "ผ่านการอบรม"
 * เปลี่ยนเฉพาะใบสมัครที่ยืนยันแล้วและไม่ถูกยกเลิก สถานะอื่น (ยื่นใบสมัคร, ยุติกลางคัน, ยกเลิก ฯลฯ) ไม่ถูกแตะ
 */
class BulkApplyStatus
{
    const FROM = 'ยืนยันแล้ว';
    const TO = 'ผ่านการอบรม';

    /** ใบสมัครของคอร์สที่จะถูกเปลี่ยน */
    public function candidates(int $courseId): Builder
    {
        return Apply::query()
            ->where('course_id', $courseId)
            ->where('state', self::FROM)
            ->where(fn($q) => $q->whereNull('cancel')->orWhere('cancel', '!=', 1));
    }

    public function count(int $courseId): int
    {
        return $this->candidates($courseId)->count();
    }

    /**
     * @return int[] id ของใบสมัครที่ถูกเปลี่ยนเป็นผ่านการอบรม
     */
    public function markPassed(int $courseId, string $adminName, $adminId = null): array
    {
        $ids = $this->candidates($courseId)->pluck('id')->all();

        if ($ids) {
            // เงื่อนไขสถานะซ้ำตอนอัปเดต กันกรณีมีคนเปลี่ยนสถานะระหว่างที่รออยู่
            $ids = Apply::whereIn('id', $ids)
                ->where('state', self::FROM)
                ->pluck('id')
                ->all();

            Apply::whereIn('id', $ids)->where('state', self::FROM)->update([
                'state' => self::TO,
                'updated_by' => $adminName,
                'updated_at' => now(),
            ]);
        }

        // log ผู้ดำเนินการ + รายการที่เปลี่ยน (ไว้ตรวจสอบย้อนหลัง)
        Log::info('Bulk apply status: ' . self::FROM . ' -> ' . self::TO, [
            'course_id' => $courseId,
            'admin' => $adminName,
            'admin_id' => $adminId,
            'count' => count($ids),
            'apply_ids' => $ids,
        ]);

        return $ids;
    }
}
