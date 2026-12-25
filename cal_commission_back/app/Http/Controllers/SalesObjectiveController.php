<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SalesObjective;
use App\Models\SalesPeriod;
use App\Models\Salesperson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SalesObjectiveController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = SalesObjective::with(['period', 'salesperson', 'product'])
            ->orderByDesc('sales_period_id')
            ->orderByDesc('id');

        if ($request->filled('sales_period_id')) {
            $query->where('sales_period_id', $request->integer('sales_period_id'));
        }

        if ($request->filled('salesperson_id')) {
            $query->where('salesperson_id', $request->integer('salesperson_id'));
        }

        if ($request->filled('metric_type')) {
            $query->where('metric_type', $request->string('metric_type')->toString());
        }

        $objectives = $query->get();

        // Précharger les ventes non annulées pour calculer l'atteinte réelle
        $sales = Sale::with('product')
            ->where('status', '!=', 'cancelled')
            ->get();

        $rows = $objectives->map(function (SalesObjective $obj) use ($sales) {
            $matchingSales = $sales->filter(function (Sale $s) use ($obj) {
                if ((int) $s->sales_period_id !== (int) $obj->sales_period_id) {
                    return false;
                }
                if ((int) $s->salesperson_id !== (int) $obj->salesperson_id) {
                    return false;
                }
                if ($obj->product_id && (int) $s->product_id !== (int) $obj->product_id) {
                    return false;
                }
                return true;
            });

            $achievedValue = match ($obj->metric_type) {
                'margin' => (float) $matchingSales->sum(function (Sale $s) {
                    $cost = (float) ($s->unit_cost_ht ?? $s->product?->reference_cost_ht ?? 0);
                    return ((float) $s->total_ht) - ($cost * (float) $s->quantity);
                }),
                'quantity', 'strategic_product' => (float) $matchingSales->sum(fn (Sale $s) => (float) $s->quantity),
                'new_clients' => (float) $matchingSales
                    ->pluck('client_name')
                    ->filter()
                    ->map(fn ($c) => mb_strtolower(trim((string) $c)))
                    ->unique()
                    ->count(),
                default => (float) $matchingSales->sum(fn (Sale $s) => (float) $s->total_ht),
            };

            $target = (float) $obj->target_value;
            $achievementRate = $target > 0 ? round(($achievedValue / $target) * 100, 1) : 0.0;
            $isReached = $target > 0 && $achievedValue >= $target;

            $bonusAmount = 0.0;
            if ($isReached) {
                $bonusVal = (float) $obj->bonus_value;
                $bonusAmount = $obj->bonus_type === 'percentage'
                    ? round(($achievedValue * $bonusVal) / 100, 2)
                    : round($bonusVal, 2);
            }

            $periodLabel = $obj->period?->label
                ?? (isset($obj->period?->year, $obj->period?->month)
                    ? sprintf('%04d-%02d', $obj->period->year, $obj->period->month)
                    : ('Période #' . $obj->sales_period_id));

            $spName = $obj->salesperson?->full_name
                ?? $obj->salesperson?->name
                ?? ('Commercial #' . $obj->salesperson_id);

            return [
                'id' => $obj->id,
                'sales_period_id' => $obj->sales_period_id,
                'period_label' => $periodLabel,
                'salesperson_id' => $obj->salesperson_id,
                'salesperson_name' => $spName,
                'product_id' => $obj->product_id,
                'product_name' => $obj->product?->name ?? null,
                'metric_type' => $obj->metric_type,
                'target_value' => round($target, 2),
                'achieved_value' => round($achievedValue, 2),
                'achievement_rate' => $achievementRate,
                'bonus_type' => $obj->bonus_type,
                'bonus_value' => round((float) $obj->bonus_value, 2),
                'bonus_amount' => $bonusAmount,
                'is_reached' => $isReached,
            ];
        });

        return response()->json([
            'data' => $rows,
            'lookups' => [
                'periods' => SalesPeriod::orderByDesc('year')->orderByDesc('month')->get(['id', 'label', 'year', 'month', 'status']),
                'salespeople' => Salesperson::orderBy('full_name')->get(['id', 'full_name', 'code']),
                'products' => Product::orderBy('name')->get(['id', 'name', 'sku']),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'sales_period_id' => ['required', 'integer', 'exists:sales_periods,id'],
            'salesperson_id' => ['required', 'integer', 'exists:salespeople,id'],
            'metric_type' => ['required', Rule::in(['revenue_ht', 'margin', 'quantity', 'strategic_product', 'new_clients'])],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'target_value' => ['required', 'numeric', 'min:0.01'],
            'bonus_type' => ['required', Rule::in(['fixed', 'percentage'])],
            'bonus_value' => ['required', 'numeric', 'min:0'],
        ]);

        $objective = SalesObjective::create([
            'sales_period_id' => $validated['sales_period_id'],
            'salesperson_id' => $validated['salesperson_id'],
            'metric_type' => $validated['metric_type'],
            'product_id' => $validated['product_id'] ?? null,
            'target_value' => $validated['target_value'],
            'bonus_type' => $validated['bonus_type'],
            'bonus_value' => $validated['bonus_value'],
        ]);

        return response()->json([
            'message' => 'Objectif et prime enregistrés avec succès.',
            'data' => $objective->load(['period', 'salesperson', 'product']),
        ], 201);
    }

    public function update(Request $request, SalesObjective $salesObjective): JsonResponse
    {
        $validated = $request->validate([
            'sales_period_id' => ['required', 'integer', 'exists:sales_periods,id'],
            'salesperson_id' => ['required', 'integer', 'exists:salespeople,id'],
            'metric_type' => ['required', Rule::in(['revenue_ht', 'margin', 'quantity', 'strategic_product', 'new_clients'])],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'target_value' => ['required', 'numeric', 'min:0.01'],
            'bonus_type' => ['required', Rule::in(['fixed', 'percentage'])],
            'bonus_value' => ['required', 'numeric', 'min:0'],
        ]);

        $salesObjective->update([
            'sales_period_id' => $validated['sales_period_id'],
            'salesperson_id' => $validated['salesperson_id'],
            'metric_type' => $validated['metric_type'],
            'product_id' => $validated['product_id'] ?? null,
            'target_value' => $validated['target_value'],
            'bonus_type' => $validated['bonus_type'],
            'bonus_value' => $validated['bonus_value'],
        ]);

        return response()->json([
            'message' => 'Objectif mis à jour avec succès.',
            'data' => $salesObjective->fresh(['period', 'salesperson', 'product']),
        ]);
    }

    public function destroy(SalesObjective $salesObjective): JsonResponse
    {
        $salesObjective->delete();

        return response()->json([
            'message' => 'Objectif supprimé avec succès.',
        ]);
    }
}