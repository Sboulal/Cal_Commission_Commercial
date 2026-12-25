<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SalesObjective;
use App\Models\SalesPeriod;
use App\Models\Salesperson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user && $user->role === 'admin';

        // Si commercial : forcer le périmètre à son propre profil commercial
        $effectiveSalespersonId = null;
        if (! $isAdmin) {
            $effectiveSalespersonId = $user?->salesperson_id ? (int) $user->salesperson_id : -1;
        } elseif ($request->filled('salesperson_id')) {
            $effectiveSalespersonId = $request->integer('salesperson_id');
        }

        $salesQuery = Sale::with(['salesperson', 'product', 'period', 'commission'])
            ->where('status', '!=', 'cancelled');

        // Filtre période (format YYYY-MM, ex: 2026-12)
        if ($request->filled('period')) {
            $periodStr = (string) $request->string('period');
            if (preg_match('/^(\d{4})-(\d{2})$/', $periodStr, $m)) {
                $year = (int) $m[1];
                $month = (int) $m[2];

                $salesQuery->whereHas('period', function ($q) use ($year, $month) {
                    $q->where('year', $year)->where('month', $month);
                });
            }
        }

        if ($effectiveSalespersonId !== null) {
            $salesQuery->where('salesperson_id', $effectiveSalespersonId);
        }

        if ($request->filled('product_id')) {
            $salesQuery->where('product_id', $request->integer('product_id'));
        }

        $sales = $salesQuery->get();

        $chiffreAffaires = (float) $sales->sum(fn (Sale $s) => (float) $s->total_ht);

        $margeRealisee = (float) $sales->sum(function (Sale $s) {
            $unitCost = (float) ($s->unit_cost_ht ?? $s->product?->reference_cost_ht ?? 0);
            $qty = (float) $s->quantity;
            return ((float) $s->total_ht) - ($unitCost * $qty);
        });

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

        $commissionsCalculees = (float) $sales->sum(
            fn (Sale $s) => $extractCommissionAmount($s->commission)
        );

        $commissionsValidees = (float) $sales->sum(function (Sale $s) use ($extractCommissionAmount) {
            $isValidated = $s->period?->isValidated()
                || in_array((string) ($s->commission?->status ?? ''), ['validated', 'approved', 'paid'], true);

            return $isValidated ? $extractCommissionAmount($s->commission) : 0.0;
        });

        // Objectifs (filtrés par le même commercial si non-admin)
        $objectivesQuery = SalesObjective::query();
        if ($effectiveSalespersonId !== null) {
            $objectivesQuery->where('salesperson_id', $effectiveSalespersonId);
        }
        if ($request->filled('product_id')) {
            $objectivesQuery->where('product_id', $request->integer('product_id'));
        }
        if ($request->filled('period')) {
            $periodStr = (string) $request->string('period');
            if (preg_match('/^(\d{4})-(\d{2})$/', $periodStr, $m)) {
                $periodModel = SalesPeriod::where('year', (int) $m[1])
                    ->where('month', (int) $m[2])
                    ->first();
                if ($periodModel) {
                    $objectivesQuery->where('sales_period_id', $periodModel->id);
                }
            }
        }

        $objectives = $objectivesQuery->get();
        $totalTarget = (float) $objectives->sum(fn (SalesObjective $o) => (float) $o->target_value);
        $tauxObjectif = $totalTarget > 0 ? round(($chiffreAffaires / $totalTarget) * 100, 1) : 0.0;

        // Par produit
        $byProduct = $sales
            ->groupBy('product_id')
            ->map(function ($group) use ($extractCommissionAmount) {
                /** @var Sale $first */
                $first = $group->first();
                return [
                    'product_name' => $first->product?->name ?? ('Produit #' . $first->product_id),
                    'quantity' => (float) $group->sum(fn (Sale $s) => (float) $s->quantity),
                    'ca' => round((float) $group->sum(fn (Sale $s) => (float) $s->total_ht), 2),
                    'commission' => round((float) $group->sum(fn (Sale $s) => $extractCommissionAmount($s->commission)), 2),
                ];
            })
            ->values()
            ->all();

        // Par commercial
        $bySalesperson = $sales
            ->groupBy('salesperson_id')
            ->map(function ($group, $spId) use ($objectives, $extractCommissionAmount) {
                /** @var Sale $first */
                $first = $group->first();
                $spCa = (float) $group->sum(fn (Sale $s) => (float) $s->total_ht);

                $spTarget = (float) $objectives
                    ->where('salesperson_id', (int) $spId)
                    ->sum(fn (SalesObjective $o) => (float) $o->target_value);

                $spAchievement = $spTarget > 0 ? round(($spCa / $spTarget) * 100, 1) : 0.0;

                $spCalc = (float) $group->sum(fn (Sale $s) => $extractCommissionAmount($s->commission));
                $spVal = (float) $group->sum(function (Sale $s) use ($extractCommissionAmount) {
                    $isValidated = $s->period?->isValidated()
                        || in_array((string) ($s->commission?->status ?? ''), ['validated', 'approved', 'paid'], true);

                    return $isValidated ? $extractCommissionAmount($s->commission) : 0.0;
                });

                $allValidated = $group->count() > 0 && $group->every(function (Sale $s) {
                    return $s->period?->isValidated()
                        || in_array((string) ($s->commission?->status ?? ''), ['validated', 'approved', 'paid'], true);
                });

                return [
                    'salesperson_id' => (int) $spId,
                    'salesperson_name' => $first->salesperson?->full_name
                        ?? $first->salesperson?->name
                        ?? ('Commercial #' . $spId),
                    'ca' => round($spCa, 2),
                    'objective_target' => round($spTarget, 2),
                    'achievement_rate' => $spAchievement,
                    'commission_calculated' => round($spCalc, 2),
                    'commission_validated' => round($spVal, 2),
                    'status' => $allValidated ? 'Validée' : 'En attente',
                ];
            })
            ->values()
            ->all();

        // Ne renvoyer la liste des commerciaux qu'à l'admin
        $salespeopleList = $isAdmin
            ? Salesperson::query()
                ->get()
                ->map(fn ($sp) => [
                    'id' => $sp->id,
                    'name' => $sp->full_name ?? $sp->name ?? ('Commercial #' . $sp->id),
                ])
                ->all()
            : [];

        $productsList = Product::query()
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name ?? ('Produit #' . $p->id),
            ])
            ->all();

        return response()->json([
            'is_admin' => $isAdmin,
            'summary' => [
                'chiffre_affaires' => round($chiffreAffaires, 2),
                'marge_realisee' => round($margeRealisee, 2),
                'commissions_calculees' => round($commissionsCalculees, 2),
                'commissions_validees' => round($commissionsValidees, 2),
                'taux_objectif' => $tauxObjectif,
            ],
            'by_product' => $byProduct,
            'by_salesperson' => $bySalesperson,
            'salespeople' => $salespeopleList,
            'products' => $productsList,
        ]);
    }
}