<?php

namespace App\Service\Commission;

use App\Enums\SaleStatus;
use App\Models\CommissionAdjustment;
use App\Models\Sale;
use App\Models\SalesPeriod;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CancelOrAdjustSaleAction
{
    public function cancelSale(Sale $sale, string $reason, int $userId, ?SalesPeriod $adjustmentPeriod = null): Sale
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new InvalidArgumentException("Le motif d'annulation est obligatoire.");
        }

        return DB::transaction(function () use ($sale, $reason, $userId, $adjustmentPeriod) {
            $sale->loadMissing(['period', 'commission']);

            if ($sale->status === SaleStatus::CANCELLED) {
                return $sale;
            }

            $originalCommissionAmount = (float) ($sale->commission?->commission_amount ?? 0);

            $sale->update([
                'status' => SaleStatus::CANCELLED,
                'cancel_reason' => $reason,
            ]);

            // Si la période d'origine n'est pas encore validée, on met simplement la commission à 0
            if (! $sale->period->isValidated()) {
                if ($sale->commission) {
                    $sale->commission->update([
                        'commission_amount' => 0,
                    ]);
                }

                return $sale->fresh();
            }

            // Si la période est déjà validée : on garde l'historique intact et on crée un ajustement négatif
            $targetPeriod = $adjustmentPeriod ?? $sale->period;

            if ($originalCommissionAmount !== 0.0) {
                CommissionAdjustment::create([
                    'sales_period_id' => $targetPeriod->id,
                    'salesperson_id' => $sale->salesperson_id,
                    'sale_id' => $sale->id,
                    'sales_objective_id' => null,
                    'type' => 'cancellation_reversal',
                    'amount' => -abs($originalCommissionAmount),
                    'reason' => "Annulation vente #{$sale->id} ({$sale->period->label}) : {$reason}",
                    'created_by' => $userId,
                ]);
            }

            return $sale->fresh();
        });
    }
}