<?php

namespace App\Service\Commission;

use App\Enums\SaleStatus;
use App\Models\CommissionAdjustment;
use App\Models\Sale;
use App\Models\SalesObjective;
use App\Models\SalesPeriod;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ObjectiveEvaluatorService
{
    public function evaluateForPeriod(SalesPeriod $period, int $userId): int
    {
        if ($period->isValidated()) {
            throw new RuntimeException("Impossible d'évaluer les objectifs sur une période déjà validée.");
        }

        return DB::transaction(function () use ($period, $userId) {
            // Supprimer les primes d'objectifs précédemment simulées sur ce brouillon
            CommissionAdjustment::query()
                ->where('sales_period_id', $period->id)
                ->where('type', 'objective_bonus')
                ->delete();

            $objectives = SalesObjective::query()
                ->where('sales_period_id', $period->id)
                ->get();

            $bonusesCreated = 0;

            foreach ($objectives as $objective) {
                $achieved = $this->computeAchievedMetric($period, $objective);

                if ($achieved >= (float) $objective->target_value) {
                    $bonusAmount = $this->computeBonusAmount($objective, $achieved);

                    if ($bonusAmount > 0) {
                        CommissionAdjustment::create([
                            'sales_period_id' => $period->id,
                            'salesperson_id' => $objective->salesperson_id,
                            'sale_id' => null,
                            'sales_objective_id' => $objective->id,
                            'type' => 'objective_bonus',
                            'amount' => round($bonusAmount, 2),
                            'reason' => "Objectif atteint ({$objective->metric_type} : {$achieved} / {$objective->target_value})",
                            'created_by' => $userId,
                        ]);
                        $bonusesCreated++;
                    }
                }
            }

            return $bonusesCreated;
        });
    }

    protected function computeAchievedMetric(SalesPeriod $period, SalesObjective $objective): float
    {
        $query = Sale::query()
            ->where('sales_period_id', $period->id)
            ->where('salesperson_id', $objective->salesperson_id)
            ->where('status', SaleStatus::RECORDED)
            ->when($objective->product_id, fn ($q) => $q->where('product_id', $objective->product_id));

        return match ($objective->metric_type) {
            'revenue_ht' => (float) $query->sum('total_ht'),
            'quantity' => (float) $query->sum('quantity'),
            'margin' => (float) $query->get()->sum(function (Sale $sale) {
                $cost = (float) ($sale->unit_cost_ht ?? $sale->product->reference_cost_ht ?? 0);
                return max(0, ((float) $sale->unit_price_ht - $cost) * (float) $sale->quantity);
            }),
            default => 0.0,
        };
    }

    protected function computeBonusAmount(SalesObjective $objective, float $achieved): float
    {
        return match ($objective->bonus_type) {
            'fixed' => (float) $objective->bonus_value,
            'percentage_of_revenue' => ($achieved * (float) $objective->bonus_value) / 100,
            default => 0.0,
        };
    }
}