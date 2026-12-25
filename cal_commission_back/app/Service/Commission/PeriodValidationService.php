<?php

namespace App\Services\Commission;

use App\Enums\PeriodStatus;
use App\Enums\SaleStatus;
use App\Models\Commission;
use App\Models\Sale;
use App\Models\SalesPeriod;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PeriodValidationService
{
    public function __construct(
        protected CommissionCalculatorService $calculator
    ) {}

    public function recalculateDraftPeriod(SalesPeriod $period): int
    {
        return DB::transaction(function () use ($period) {
            $lockedPeriod = SalesPeriod::query()
                ->whereKey($period->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPeriod->isValidated()) {
                throw new RuntimeException("La période {$lockedPeriod->label} est déjà validée et verrouillée.");
            }

            $sales = Sale::query()
                ->where('sales_period_id', $lockedPeriod->id)
                ->where('status', SaleStatus::RECORDED)
                ->with(['product', 'period', 'commission'])
                ->get();

            foreach ($sales as $sale) {
                $this->calculator->calculateForSale($sale);
            }

            return $sales->count();
        });
    }

    public function validatePeriod(SalesPeriod $period, int $validatedByUserId): SalesPeriod
    {
        return DB::transaction(function () use ($period, $validatedByUserId) {
            $lockedPeriod = SalesPeriod::query()
                ->whereKey($period->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPeriod->isValidated()) {
                throw new RuntimeException("La période {$lockedPeriod->label} est déjà validée.");
            }

            // Recalculer toutes les ventes enregistrées avant le verrouillage final
            $sales = Sale::query()
                ->where('sales_period_id', $lockedPeriod->id)
                ->where('status', SaleStatus::RECORDED)
                ->with(['product', 'period', 'commission'])
                ->get();

            foreach ($sales as $sale) {
                $this->calculator->calculateForSale($sale);
            }

            // Verrouiller toutes les commissions de la période
            Commission::query()
                ->where('sales_period_id', $lockedPeriod->id)
                ->update(['is_locked' => true]);

            $lockedPeriod->update([
                'status' => PeriodStatus::VALIDATED,
                'validated_by' => $validatedByUserId,
                'validated_at' => now(),
            ]);

            return $lockedPeriod->fresh();
        });
    }
}