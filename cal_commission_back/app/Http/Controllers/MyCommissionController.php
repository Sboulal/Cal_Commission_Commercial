<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SalesPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MyCommissionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $salespersonId = $request->filled('salesperson_id') && $user?->role === 'admin'
            ? $request->integer('salesperson_id')
            : $user?->salesperson_id;

        $periods = SalesPeriod::orderByDesc('year')
            ->orderByDesc('month')
            ->get()
            ->map(fn (SalesPeriod $p) => [
                'id' => $p->id,
                'label' => $p->label ?? sprintf('%04d-%02d', $p->year, $p->month),
                'status' => $p->status,
                'is_validated' => $p->isValidated(),
            ])
            ->values();

        if (! $salespersonId) {
            return response()->json([
                'periods' => $periods,
                'summary' => [
                    'ca_ht' => 0.0,
                    'commissions_total' => 0.0,
                    'commissions_validated' => 0.0,
                    'commissions_pending' => 0.0,
                ],
                'items' => [],
                'message' => 'Aucun profil commercial lié à ce compte.',
            ]);
        }

        $query = Sale::with(['product', 'period', 'commission'])
            ->where('salesperson_id', $salespersonId)
            ->where('status', '!=', 'cancelled')
            ->orderByDesc('sale_date')
            ->orderByDesc('id');

        if ($request->filled('sales_period_id')) {
            $query->where('sales_period_id', $request->integer('sales_period_id'));
        }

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

        $sales = $query->get();

        $items = $sales->map(function (Sale $sale) use ($extractCommissionAmount) {
            $commAmount = round($extractCommissionAmount($sale->commission), 2);
            $isValidated = (bool) ($sale->period?->isValidated())
                || in_array((string) ($sale->commission?->status ?? ''), ['validated', 'approved', 'paid'], true);

            $status = $sale->commission?->status
                ?? ($isValidated ? 'validated' : 'calculated');

            return [
                'id' => $sale->id,
                'sale_date' => $sale->sale_date?->format('Y-m-d') ?? (string) $sale->sale_date,
                'invoice_ref' => $sale->invoice_ref,
                'client_name' => $sale->client_name,
                'product_name' => $sale->product?->name ?? ('Produit #' . $sale->product_id),
                'period_label' => $sale->period?->label
                    ?? (isset($sale->period?->year, $sale->period?->month)
                        ? sprintf('%04d-%02d', $sale->period->year, $sale->period->month)
                        : ('Période #' . $sale->sales_period_id)),
                'quantity' => (float) $sale->quantity,
                'total_ht' => round((float) $sale->total_ht, 2),
                'commission_amount' => $commAmount,
                'is_validated' => $isValidated,
                'status' => $status,
            ];
        });

        if ($request->filled('validation_status')) {
            $filterStatus = $request->string('validation_status')->toString();
            if ($filterStatus === 'validated') {
                $items = $items->filter(fn ($row) => $row['is_validated']);
            } elseif ($filterStatus === 'pending') {
                $items = $items->filter(fn ($row) => ! $row['is_validated']);
            }
        }

        $itemsList = $items->values();

        $caHt = round((float) $itemsList->sum('total_ht'), 2);
        $commTotal = round((float) $itemsList->sum('commission_amount'), 2);
        $commValidated = round((float) $itemsList->where('is_validated', true)->sum('commission_amount'), 2);
        $commPending = round(max(0, $commTotal - $commValidated), 2);

        return response()->json([
            'periods' => $periods,
            'summary' => [
                'ca_ht' => $caHt,
                'commissions_total' => $commTotal,
                'commissions_validated' => $commValidated,
                'commissions_pending' => $commPending,
            ],
            'items' => $itemsList,
        ]);
    }
}