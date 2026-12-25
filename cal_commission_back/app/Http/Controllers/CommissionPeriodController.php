<?php

namespace App\Http\Controllers;

use App\Models\SalesPeriod;
use App\Service\Commission\PeriodValidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class CommissionPeriodController extends Controller
{
    public function recalculate(SalesPeriod $period, PeriodValidationService $validationService): RedirectResponse|JsonResponse
    {
        try {
            $count = $validationService->recalculateDraftPeriod($period);
            $message = "Recalcul effectué sur {$count} vente(s) pour la période {$period->label}.";

            return request()->wantsJson()
                ? response()->json(['message' => $message])
                : back()->with('success', $message);
        } catch (RuntimeException $e) {
            return request()->wantsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withErrors(['period' => $e->getMessage()]);
        }
    }

    public function validatePeriod(Request $request, SalesPeriod $period, PeriodValidationService $validationService): RedirectResponse|JsonResponse
    {
        try {
            $validatedPeriod = $validationService->validatePeriod($period, (int) $request->user()->id);
            $message = "Période {$validatedPeriod->label} validée et verrouillée.";

            return $request->wantsJson()
                ? response()->json(['message' => $message, 'data' => $validatedPeriod])
                : back()->with('success', $message);
        } catch (RuntimeException $e) {
            return $request->wantsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withErrors(['period' => $e->getMessage()]);
        }
    }
}