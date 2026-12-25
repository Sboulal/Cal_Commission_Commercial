<?php

namespace App\Http\Controllers;

use App\Models\CommissionRule;
use App\Models\Salesperson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SalespersonController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Salesperson::with('user')
            ->withCount('sales')
            ->orderBy('code')
            ->orderBy('id');

        if ($request->filled('search')) {
            $term = trim((string) $request->string('search'));
            $query->where(function ($q) use ($term) {
                $q->where('full_name', 'ilike', "%{$term}%")
                  ->orWhere('code', 'ilike', "%{$term}%")
                  ->orWhere('phone', 'ilike', "%{$term}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $salespeople = $query->get();
        $spRules = CommissionRule::where('is_active', true)
            ->where(function ($q) {
                $q->where('scope_type', 'salesperson')
                  ->orWhereNotNull('salesperson_id');
            })
            ->get();

        $rows = $salespeople->map(function (Salesperson $sp) use ($spRules) {
            $assignedRules = $spRules->filter(function (CommissionRule $r) use ($sp) {
                return (int) $r->salesperson_id === (int) $sp->id
                    || ($r->scope_type === 'salesperson' && (int) $r->scope_id === (int) $sp->id);
            })->pluck('name')->values()->all();

            return [
                'id' => $sp->id,
                'code' => $sp->code,
                'full_name' => $sp->full_name,
                'phone' => $sp->phone,
                'status' => $sp->status ?? 'active',
                'hired_at' => $sp->hired_at ? $sp->hired_at->format('Y-m-d') : null,
                'sales_count' => (int) ($sp->sales_count ?? 0),
                'user_email' => $sp->user?->email ?? null,
                'assigned_rules' => $assignedRules,
            ];
        });

        return response()->json([
            'data' => $rows,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:salespeople,code'],
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'hired_at' => ['required', 'date'],
        ]);

        $salesperson = Salesperson::create([
            'code' => strtoupper(trim($validated['code'])),
            'full_name' => trim($validated['full_name']),
            'phone' => isset($validated['phone']) ? trim($validated['phone']) : null,
            'status' => $validated['status'],
            'hired_at' => $validated['hired_at'],
        ]);

        return response()->json([
            'message' => 'Fiche commercial créée avec succès.',
            'data' => $salesperson,
        ], 201);
    }

    public function update(Request $request, Salesperson $salesperson): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('salespeople', 'code')->ignore($salesperson->id)],
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'hired_at' => ['required', 'date'],
        ]);

        $salesperson->update([
            'code' => strtoupper(trim($validated['code'])),
            'full_name' => trim($validated['full_name']),
            'phone' => isset($validated['phone']) ? trim($validated['phone']) : null,
            'status' => $validated['status'],
            'hired_at' => $validated['hired_at'],
        ]);

        return response()->json([
            'message' => 'Fiche commercial mise à jour avec succès.',
            'data' => $salesperson->fresh(),
        ]);
    }

    public function destroy(Salesperson $salesperson): JsonResponse
    {
        if ($salesperson->sales()->exists()) {
            $salesperson->update(['status' => 'inactive']);

            return response()->json([
                'message' => 'Commercial lié à des ventes : passé en statut inactif pour préserver l’historique.',
            ]);
        }

        $salesperson->delete();

        return response()->json([
            'message' => 'Commercial supprimé avec succès.',
        ]);
    }
}