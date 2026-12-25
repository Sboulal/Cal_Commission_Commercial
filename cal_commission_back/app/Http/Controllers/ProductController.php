<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductFamily;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::with('family')->orderByDesc('id');

        if ($request->filled('search')) {
            $term = trim((string) $request->string('search'));
            $query->where(function ($q) use ($term) {
                $q->where('name', 'ilike', "%{$term}%")
                  ->orWhere('sku', 'ilike', "%{$term}%");
            });
        }

        if ($request->filled('product_family_id')) {
            $query->where('product_family_id', $request->integer('product_family_id'));
        }

        if ($request->filled('rotation_level')) {
            $query->where('rotation_level', $request->string('rotation_level')->toString());
        }

        if ($request->filled('margin_level')) {
            $query->where('margin_level', $request->string('margin_level')->toString());
        }

        $products = $query->get()->map(function (Product $p) {
            $price = (float) $p->reference_price_ht;
            $cost = (float) ($p->reference_cost_ht ?? 0);
            $marginAmount = round($price - $cost, 2);
            $marginPercent = $price > 0 ? round(($marginAmount / $price) * 100, 1) : 0.0;

            return [
                'id' => $p->id,
                'product_family_id' => $p->product_family_id,
                'family' => $p->family,
                'sku' => $p->sku,
                'name' => $p->name,
                'reference_price_ht' => $price,
                'reference_cost_ht' => $cost,
                'margin_amount' => $marginAmount,
                'margin_percent' => $marginPercent,
                'rotation_level' => $p->rotation_level,
                'margin_level' => $p->margin_level,
                'default_commission_rate' => (float) $p->default_commission_rate,
                'is_active' => (bool) $p->is_active,
            ];
        });

        $families = ProductFamily::orderBy('name')->get();

        return response()->json([
            'data' => $products,
            'families' => $families,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_family_id' => ['nullable', 'integer', 'exists:product_families,id'],
            'sku' => ['required', 'string', 'max:100', 'unique:products,sku'],
            'name' => ['required', 'string', 'max:255'],
            'reference_price_ht' => ['required', 'numeric', 'min:0'],
            'reference_cost_ht' => ['nullable', 'numeric', 'min:0'],
            'rotation_level' => ['required', Rule::in(['high', 'medium', 'low'])],
            'margin_level' => ['required', Rule::in(['high', 'medium', 'low'])],
            'default_commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $product = Product::create([
            'product_family_id' => $validated['product_family_id'] ?? null,
            'sku' => strtoupper(trim($validated['sku'])),
            'name' => trim($validated['name']),
            'reference_price_ht' => $validated['reference_price_ht'],
            'reference_cost_ht' => $validated['reference_cost_ht'] ?? 0,
            'rotation_level' => $validated['rotation_level'],
            'margin_level' => $validated['margin_level'],
            'default_commission_rate' => $validated['default_commission_rate'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'message' => 'Produit créé avec succès.',
            'data' => $product->load('family'),
        ], 201);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'product_family_id' => ['nullable', 'integer', 'exists:product_families,id'],
            'sku' => ['required', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($product->id)],
            'name' => ['required', 'string', 'max:255'],
            'reference_price_ht' => ['required', 'numeric', 'min:0'],
            'reference_cost_ht' => ['nullable', 'numeric', 'min:0'],
            'rotation_level' => ['required', Rule::in(['high', 'medium', 'low'])],
            'margin_level' => ['required', Rule::in(['high', 'medium', 'low'])],
            'default_commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        // Modification des caractéristiques du produit sans toucher aux périodes déjà validées
        $product->update([
            'product_family_id' => $validated['product_family_id'] ?? null,
            'sku' => strtoupper(trim($validated['sku'])),
            'name' => trim($validated['name']),
            'reference_price_ht' => $validated['reference_price_ht'],
            'reference_cost_ht' => $validated['reference_cost_ht'] ?? 0,
            'rotation_level' => $validated['rotation_level'],
            'margin_level' => $validated['margin_level'],
            'default_commission_rate' => $validated['default_commission_rate'],
            'is_active' => $validated['is_active'] ?? $product->is_active,
        ]);

        return response()->json([
            'message' => 'Produit mis à jour (les périodes déjà validées restent inchangées).',
            'data' => $product->fresh('family'),
        ]);
    }

    public function destroy(Product $product): JsonResponse
    {
        if ($product->sales()->exists()) {
            $product->update(['is_active' => false]);

            return response()->json([
                'message' => 'Produit lié à des ventes : désactivé pour préserver l’historique.',
            ]);
        }

        $product->delete();

        return response()->json([
            'message' => 'Produit supprimé avec succès.',
        ]);
    }
}