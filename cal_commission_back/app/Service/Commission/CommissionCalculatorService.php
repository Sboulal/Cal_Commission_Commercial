<?php

namespace App\Service\Commission;

use App\Models\Commission;
use App\Models\CommissionRule;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CommissionCalculatorService
{
    public function calculateForSale(Sale $sale): Commission
    {
        return DB::transaction(function () use ($sale) {
            $sale->loadMissing(['product', 'period', 'commission']);

            if ($sale->period->isValidated() || $sale->commission?->is_locked) {
                throw new RuntimeException("Impossible de recalculer une vente appartenant à une période validée.");
            }

            if ($sale->status === 'cancelled') {
                return Commission::updateOrCreate(
                    ['sale_id' => $sale->id],
                    [
                        'sales_period_id' => $sale->sales_period_id,
                        'salesperson_id' => $sale->salesperson_id,
                        'commission_rule_id' => null,
                        'basis_used' => 'revenue_ht',
                        'base_amount' => 0,
                        'rate_applied' => 0,
                        'commission_amount' => 0,
                        'is_locked' => false,
                    ]
                );
            }

            $rule = $this->resolveApplicableRule($sale);

            $basis = $rule?->calculation_basis ?? 'revenue_ht';
            $rateOrAmount = $rule
                ? (float) $rule->rate_or_amount
                : (float) ($sale->product->default_commission_rate ?? 0);

            $baseAmount = $this->calculateBaseAmount($sale, $basis);
            $commissionAmount = $this->computeCommissionAmount($basis, $baseAmount, $rateOrAmount);

            return Commission::updateOrCreate(
                ['sale_id' => $sale->id],
                [
                    'sales_period_id' => $sale->sales_period_id,
                    'salesperson_id' => $sale->salesperson_id,
                    'commission_rule_id' => $rule?->id,
                    'basis_used' => $basis,
                    'base_amount' => round($baseAmount, 2),
                    'rate_applied' => round($rateOrAmount, 4),
                    'commission_amount' => round($commissionAmount, 2),
                    'is_locked' => false,
                ]
            );
        });
    }

    protected function resolveApplicableRule(Sale $sale): ?CommissionRule
    {
        $saleDate = $sale->sale_date->toDateString();
        $product = $sale->product;

        $rules = CommissionRule::query()
            ->where('is_active', true)
            ->whereDate('starts_at', '<=', $saleDate)
            ->where(function ($q) use ($saleDate) {
                $q->whereNull('ends_at')
                    ->orWhereDate('ends_at', '>=', $saleDate);
            })
            ->where(function ($q) use ($sale, $product) {
                $q->where(function ($sub) use ($sale) {
                    $sub->where('scope_type', 'salesperson_product')
                        ->where('salesperson_id', $sale->salesperson_id)
                        ->where('scope_id', $sale->product_id);
                })
                ->orWhere(function ($sub) use ($sale) {
                    $sub->where('scope_type', 'product')
                        ->where('scope_id', $sale->product_id);
                })
                ->when($product?->product_family_id, function ($sub) use ($product) {
                    $sub->orWhere(function ($fam) use ($product) {
                        $fam->where('scope_type', 'family')
                            ->where('scope_id', $product->product_family_id);
                    });
                })
                ->orWhere('scope_type', 'global');
            })
            ->orderBy('priority')
            ->orderByDesc('id')
            ->get();

        $scopeRank = [
            'salesperson_product' => 1,
            'product' => 2,
            'family' => 3,
            'global' => 4,
        ];

        return $rules->sort(function ($a, $b) use ($scopeRank) {
            if ($a->priority !== $b->priority) {
                return $a->priority <=> $b->priority;
            }

            $scopeA = $a->scope_type instanceof \BackedEnum ? $a->scope_type->value : (string) $a->scope_type;
            $scopeB = $b->scope_type instanceof \BackedEnum ? $b->scope_type->value : (string) $b->scope_type;

            $rankA = $scopeRank[$scopeA] ?? 99;
            $rankB = $scopeRank[$scopeB] ?? 99;

            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }

            return $b->id <=> $a->id;
        })->first();
    }

protected function calculateBaseAmount(Sale $sale, string $basis): float
    {
        $qty = (float) $sale->quantity;
        $unitCostHt = (float) ($sale->unit_cost_ht ?? $sale->product->reference_cost_ht ?? 0);
        $unitMargin = (float) $sale->unit_price_ht - $unitCostHt;

        return match ($basis) {
            'revenue_ht' => (float) $sale->total_ht,
            'margin' => max(0.0, $unitMargin * $qty),
            'quantity' => $qty,
            default => (float) $sale->total_ht,
        };
    }
    protected function computeCommissionAmount(string $basis, float $baseAmount, float $rateOrAmount): float
    {
        return match ($basis) {
            'revenue_ht',
            'margin' => ($baseAmount * $rateOrAmount) / 100,
            'quantity' => $baseAmount * $rateOrAmount,
            default => ($baseAmount * $rateOrAmount) / 100,
        };
    }
}