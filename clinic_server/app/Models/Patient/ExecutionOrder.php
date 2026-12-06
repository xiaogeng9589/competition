<?php

namespace App\Models\Patient;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class ExecutionOrder extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['completed_at' => 'datetime'];

    public static function courseDays(mixed $maxDays): int
    {
        $days = (int) ($maxDays ?? 1);

        return $days > 0 ? $days : 1;
    }

    public static function isWithinCourseWindow(mixed $createdAt, mixed $maxDays, ?Carbon $asOfDate = null): bool
    {
        if (! $createdAt) {
            return false;
        }

        $today = ($asOfDate ? $asOfDate->copy() : today())->startOfDay();
        $createdDate = Carbon::parse($createdAt)->startOfDay();
        $validUntil = $createdDate->copy()->addDays(self::courseDays($maxDays) - 1);

        return $validUntil->greaterThanOrEqualTo($today);
    }

    /**
     * 仍在有效执行期内的未完成执行单 ID 列表（当日开立 + 仍在疗程天数内的跨日单）。
     *
     * @return array<int, int>
     */
    public static function activePendingIds(int $clinicId, ?Carbon $asOfDate = null): array
    {
        $today = ($asOfDate ? $asOfDate->copy() : today())->startOfDay();

        return static::query()
            ->where('clinic_id', $clinicId)
            ->whereNull('completed_at')
            ->withMax('items', 'days')
            ->get(['id', 'created_at'])
            ->filter(fn (self $order) => self::isWithinCourseWindow(
                $order->created_at,
                $order->items_max_days,
                $today
            ))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public static function countActivePending(int $clinicId, ?Carbon $asOfDate = null): int
    {
        return count(self::activePendingIds($clinicId, $asOfDate));
    }

    public function patient()
    {
        return $this->belongsTo(PatientInfo::class)->withTrashed();
    }

    public function items()
    {
        return $this->hasMany(ExecutionOrderItem::class, 'order_id');
    }

    public function records()
    {
        return $this->hasMany(ExecutionRecord::class, 'order_id')->orderByDesc('id');
    }
}
