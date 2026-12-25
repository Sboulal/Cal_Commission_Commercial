<?php

namespace App\Http\Controllers;

use App\Http\Requests\Sale\CancelSaleRequest;
use App\Http\Requests\Sale\StoreSaleRequest;
use App\Models\Sale;
use App\Models\SalesPeriod;
use App\Service\Commission\CancelOrAdjustSaleAction;
use App\Service\Commission\RecordSaleAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class SaleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Sale::with(['salesperson', 'product', 'period'])
            ->orderByDesc('sale_date')
            ->orderByDesc('id');

        if ($request->filled('salesperson_id')) {
            $query->where('salesperson_id', $request->integer('salesperson_id'));
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->integer('product_id'));
        }

        if ($request->filled('sales_period_id')) {
            $query->where('sales_period_id', $request->integer('sales_period_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return response()->json([
            'data' => $query->get(),
        ]);
    }

    public function store(StoreSaleRequest $request, RecordSaleAction $recordSale): RedirectResponse|JsonResponse
    {
        try {
            $userId = (int) ($request->user()?->id ?? 0);
            $sale = $recordSale->execute($request->validated(), $userId);

            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'message' => 'Vente enregistrée et commission calculée.',
                    'data' => $sale,
                ], 201);
            }

            return back()->with('success', 'Vente enregistrée et commission calculée.');
        } catch (RuntimeException $e) {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['sale_date' => $e->getMessage()])->withInput();
        }
    }

    public function cancel(CancelSaleRequest $request, Sale $sale, CancelOrAdjustSaleAction $cancelSale): RedirectResponse|JsonResponse
    {
        try {
            $adjustmentPeriod = $request->filled('adjustment_period_id')
                ? SalesPeriod::find($request->integer('adjustment_period_id'))
                : null;

            $userId = (int) ($request->user()?->id ?? 0);

            $updatedSale = $cancelSale->cancelSale(
                $sale,
                $request->string('cancel_reason')->toString(),
                $userId,
                $adjustmentPeriod
            );

            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'message' => 'Vente annulée avec succès.',
                    'data' => $updatedSale,
                ]);
            }

            return back()->with('success', 'Vente annulée avec succès.');
        } catch (RuntimeException|\InvalidArgumentException $e) {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['cancel_reason' => $e->getMessage()]);
        }
    }
}