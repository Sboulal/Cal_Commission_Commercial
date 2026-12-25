<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SalesPeriod;
use App\Service\Commission\CommissionCalculatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class ValidationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $periods = SalesPeriod::orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        $selectedPeriodId = $request->filled('sales_period_id')
            ? $request->integer('sales_period_id')
            : ($periods->first()?->id);

        $period = $selectedPeriodId
            ? $periods->firstWhere('id', $selectedPeriodId)
            : null;

        $rows = [];
        $totals = [
            'ca_ht' => 0.0,
            'commissions_calculees' => 0.0,
            'primes' => 0.0,
            'total_a_payer' => 0.0,
        ];

        if ($period) {
            $sales = Sale::with(['salesperson', 'product', 'commission'])
                ->where('sales_period_id', $period->id)
                ->where('status', '!=', 'cancelled')
                ->get();

            $extractCommissionAmount = static function ($commission): float {
                if (! $commission) {
                    return 0.0;
                }
                foreach (['amount', 'commission_amount', 'total_amount', 'value'] as $field) {
                    if (isset($commission->{$field}) && is_numeric($commission->{$field})) {
                        return (float) $commission->{$field};
                    }
                }
                return 0.0;
            };

            $bySp = $sales->groupBy('salesperson_id');

            foreach ($bySp as $spId => $spSales) {
                /** @var Sale $first */
                $first = $spSales->first();
                $spName = $first->salesperson?->full_name
                    ?? $first->salesperson?->name
                    ?? ('Commercial #' . $spId);

                $caHt = round((float) $spSales->sum(fn (Sale $s) => (float) $s->total_ht), 2);
                $commCalc = round((float) $spSales->sum(
                    fn (Sale $s) => $extractCommissionAmount($s->commission)
                ), 2);

                // Prime liée aux objectifs atteints sur la période si disponible
                $primes = 0.0;
                $totalPayable = round($commCalc + $primes, 2);

                $rows[] = [
                    'salesperson_id' => (int) $spId,
                    'salesperson_name' => $spName,
                    'sales_count' => $spSales->count(),
                    'ca_ht' => $caHt,
                    'commission_amount' => $commCalc,
                    'bonus_amount' => $primes,
                    'total_payable' => $totalPayable,
                    'status' => $period->isValidated() ? 'validated' : 'calculated',
                ];

                $totals['ca_ht'] += $caHt;
                $totals['commissions_calculees'] += $commCalc;
                $totals['primes'] += $primes;
                $totals['total_a_payer'] += $totalPayable;
            }
        }

        return response()->json([
            'periods' => $periods->map(function (SalesPeriod $p) {
                return [
                    'id' => $p->id,
                    'label' => $p->label ?? sprintf('%04d-%02d', $p->year, $p->month),
                    'year' => (int) $p->year,
                    'month' => (int) $p->month,
                    'status' => $p->status,
                    'is_validated' => $p->isValidated(),
                ];
            })->values(),
            'selected_period' => $period ? [
                'id' => $period->id,
                'label' => $period->label ?? sprintf('%04d-%02d', $period->year, $period->month),
                'status' => $period->status,
                'is_validated' => $period->isValidated(),
            ] : null,
            'rows' => $rows,
            'totals' => [
                'ca_ht' => round($totals['ca_ht'], 2),
                'commissions_calculees' => round($totals['commissions_calculees'], 2),
                'primes' => round($totals['primes'], 2),
                'total_a_payer' => round($totals['total_a_payer'], 2),
            ],
        ]);
    }

    public function recalculate(SalesPeriod $period, CommissionCalculatorService $calculator): JsonResponse
    {
        if ($period->isValidated()) {
            return response()->json([
                'message' => 'Cette période est déjà validée : les montants validés sont figés.',
            ], 422);
        }

        try {
            DB::transaction(function () use ($period, $calculator) {
                $sales = Sale::where('sales_period_id', $period->id)
                    ->where('status', '!=', 'cancelled')
                    ->get();

                foreach ($sales as $sale) {
                    $calculator->calculateForSale($sale);
                }
            });

            return response()->json([
                'message' => 'Calcul des commissions mis à jour pour la période.',
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function validatePeriod(Request $request, SalesPeriod $period): JsonResponse
    {
        if ($period->isValidated()) {
            return response()->json([
                'message' => 'Cette période est déjà validée.',
            ], 422);
        }

        DB::transaction(function () use ($request, $period) {
            $updateData = ['status' => 'validated'];

            if (Schema::hasColumn('sales_periods', 'validated_at')) {
                $updateData['validated_at'] = now();
            }
            if (Schema::hasColumn('sales_periods', 'validated_by') && $request->user()) {
                $updateData['validated_by'] = $request->user()->id;
            }

            $period->update($updateData);
        });

        return response()->json([
            'message' => 'Période validée avec succès. Les commissions sont désormais archivées.',
            'data' => $period->fresh(),
        ]);
    }
}