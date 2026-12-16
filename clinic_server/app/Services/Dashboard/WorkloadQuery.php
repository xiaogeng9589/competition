<?php

namespace App\Services\Dashboard;

use App\Exceptions\InventoryException;
use App\Models\Fee\FeeItem;
use App\Models\Patient\ExecutionOrder;
use App\Models\Patient\PrescriptionOrder;
use App\Models\Patient\RegisterRecord;
use App\Services\Inventory\InventoryQueryService;
use Illuminate\Database\QueryException;

final class WorkloadQuery
{
    public function __construct(private readonly InventoryQueryService $inventory) {}

    private const WAITING_STATUSES = [1, 5];

    /** @return array{total:int, waiting:int, visited:int} */
    public function registrations(int $clinicId, string $date): array
    {
        $byStatus = RegisterRecord::query()
            ->where('clinic_id', $clinicId)
            ->where('visit_date', $date)
            ->where('status', '!=', 4)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $waiting = (int) $byStatus->only(self::WAITING_STATUSES)->sum();

        return [
            'total' => (int) $byStatus->sum(),
            'waiting' => $waiting,
            'visited' => (int) $byStatus->only([2, 3])->sum(),
        ];
    }

    public function futureWaiting(int $clinicId, string $date): int
    {
        return RegisterRecord::query()
            ->where('clinic_id', $clinicId)
            ->where('visit_date', '>', $date)
            ->whereIn('status', self::WAITING_STATUSES)
            ->count();
    }

    public function counts(object $user, int $clinicId): array
    {
        $unpaidFeeCount = FeeItem::query()
            ->where('clinic_id', $clinicId)
            ->where('status', FeeItem::STATUS_UNPAID)
            ->where(function ($q) {
                $q->whereNull('is_held')->orWhere('is_held', false);
            })
            ->count();

        $pendingPharmacyCount = PrescriptionOrder::query()
            ->where('clinic_id', $clinicId)
            ->whereIn('status', [
                PrescriptionOrder::STATUS_PENDING,
                PrescriptionOrder::STATUS_AUDITED,
                PrescriptionOrder::STATUS_DISPENSING,
                PrescriptionOrder::STATUS_READY,
            ])
            ->count();

        $pendingExecutionCount = ExecutionOrder::countActivePending($clinicId);

        try {
            $alerts = $this->inventory->alertCounts($user, $clinicId);
        } catch (InventoryException) {
            // Organization workspaces may have a dashboard but no inventory access.
            $alerts = ['low_stock_count' => 0, 'expiry_alert_count' => 0];
        } catch (QueryException $exception) {
            // Allow the workbench to load before inventory migrations have run.
            if (! in_array($exception->getCode(), ['42S02', '42P01'], true)
                && ! str_contains($exception->getMessage(), 'no such table:')) {
                throw $exception;
            }
            $alerts = ['low_stock_count' => 0, 'expiry_alert_count' => 0];
        }

        return [
            'unpaid_fee_count' => $unpaidFeeCount,
            'pending_pharmacy_count' => $pendingPharmacyCount,
            'pending_execution_count' => $pendingExecutionCount,
            ...$alerts,
        ];
    }
}
