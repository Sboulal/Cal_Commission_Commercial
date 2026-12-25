<?php

namespace App\Http\Controllers;

use App\Models\CommissionRule;
use App\Models\Product;
use App\Models\ProductFamily;
use App\Models\Salesperson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommissionRuleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = CommissionRule::with('salesperson')
            ->orderBy('priority')
            ->orderByDesc('id');

        if ($request->filled('scope_type')) {
            $query->where('scope_type', $request->string('scope_type')->toString());
        }

        if ($request->filled('calculation_basis')) {
            $query->where('calculation_basis', $request->string('calculation_basis')->toString());
        }

        if ($request->has('is_active') && $request->input('is_active') !== '') {
            $query->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        $rules = $query->get();

        $productNames = Product::pluck('name', 'id');
        $familyNames = ProductFamily::pluck('name', 'id');

        $enrichedRules = $rules->map(function (CommissionRule $rule) use ($productNames, $familyNames) {
            $scopeLabel = 'Global';
            if ($rule->scope_type === 'product' && $rule->scope_id) {
                $scopeLabel = 'Produit : ' . ($productNames[$rule->scope_id] ?? ('#' . $rule->scope_id));
            } elseif ($rule->scope_type === 'family' && $rule->scope_id) {
                $scopeLabel = 'Famille : ' . ($familyNames[$rule->scope_id] ?? ('#' . $rule->scope_id));
            } elseif ($rule->scope_type === 'salesperson') {
                $spName = $rule->salesperson?->full_name ?? $rule->salesperson?->name ?? ('#' . $rule->salesperson_id);
                $scopeLabel = 'Commercial : ' . $spName;
            }

            return [
                'id' => $rule->id,
                'name' => $rule->name,
                'scope_type' => $rule->scope_type,
                'scope_id' => $rule->scope_id,
                'scope_label' => $scopeLabel,
                'salesperson_id' => $rule->salesperson_id,
                'salesperson' => $rule->salesperson,
                'calculation_basis' => $rule->calculation_basis,
                'rate_or_amount' => (float) $rule->rate_or_amount,
                'priority' => (int) $rule->priority,
                'starts_at' => $rule->starts_at ? $rule->starts_at->format('Y-m-d') : null,
                'ends_at' => $rule->ends_at ? $rule->ends_at->format('Y-m-d') : null,
                'is_active' => (bool) $rule->is_active,
            ];
        });

        return response()->json([
            'data' => $enrichedRules,
            'lookups' => [
                'products' => Product::orderBy('name')->get(['id', 'name', 'sku']),
                'families' => ProductFamily::orderBy('name')->get(['id', 'name']),
                'salespeople' => Salesperson::orderBy('full_name')->get(['id', 'full_name', 'code']),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'scope_type' => ['required', Rule::in(['global', 'family', 'product', 'salesperson'])],
            'scope_id' => ['nullable', 'integer'],
            'salesperson_id' => ['nullable', 'integer', 'exists:salespeople,id'],
            'calculation_basis' => ['required', Rule::in(['revenue_ht', 'margin', 'quantity'])],
            'rate_or_amount' => ['required', 'numeric', 'min:0'],
            'priority' => ['required', 'integer', 'min:1', 'max:9999'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $scopeId = $validated['scope_type'] === 'global' ? null : ($validated['scope_id'] ?? null);
        $salespersonId = $validated['scope_type'] === 'salesperson'
            ? ($validated['salesperson_id'] ?? $scopeId)
            : ($validated['salesperson_id'] ?? null);

        if ($validated['scope_type'] === 'salesperson' && ! $scopeId && $salespersonId) {
            $scopeId = $salespersonId;
        }

        $rule = CommissionRule::create([
            'name' => trim($validated['name']),
            'scope_type' => $validated['scope_type'],
            'scope_id' => $scopeId,
            'salesperson_id' => $salespersonId,
            'calculation_basis' => $validated['calculation_basis'],
            'rate_or_amount' => $validated['rate_or_amount'],
            'priority' => $validated['priority'],
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'message' => 'Règle de commission créée avec succès.',
            'data' => $rule,
        ], 201);
    }

    public function update(Request $request, CommissionRule $commissionRule): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'scope_type' => ['required', Rule::in(['global', 'family', 'product', 'salesperson'])],
            'scope_id' => ['nullable', 'integer'],
            'salesperson_id' => ['nullable', 'integer', 'exists:salespeople,id'],
            'calculation_basis' => ['required', Rule::in(['revenue_ht', 'margin', 'quantity'])],
            'rate_or_amount' => ['required', 'numeric', 'min:0'],
            'priority' => ['required', 'integer', 'min:1', 'max:9999'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $scopeId = $validated['scope_type'] === 'global' ? null : ($validated['scope_id'] ?? null);
        $salespersonId = $validated['scope_type'] === 'salesperson'
            ? ($validated['salesperson_id'] ?? $scopeId)
            : ($validated['salesperson_id'] ?? null);

        if ($validated['scope_type'] === 'salesperson' && ! $scopeId && $salespersonId) {
            $scopeId = $salespersonId;
        }

        // Modification d'une règle : n'altère pas les commissions des périodes déjà validées
        $commissionRule->update([
            'name' => trim($validated['name']),
            'scope_type' => $validated['scope_type'],
            'scope_id' => $scopeId,
            'salesperson_id' => $salespersonId,
            'calculation_basis' => $validated['calculation_basis'],
            'rate_or_amount' => $validated['rate_or_amount'],
            'priority' => $validated['priority'],
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'] ?? null,
            'is_active' => $validated['is_active'] ?? $commissionRule->is_active,
        ]);

        return response()->json([
            'message' => 'Règle mise à jour (les périodes déjà validées restent conservées).',
            'data' => $commissionRule->fresh(),
        ]);
    }

    public function destroy(CommissionRule $commissionRule): JsonResponse
    {
        $commissionRule->delete();

        return response()->json([
            'message' => 'Règle supprimée avec succès.',
        ]);
    }
}