<?php

namespace Database\Seeders;

use App\Enums\CommissionBasis;
use App\Enums\PeriodStatus;
use App\Enums\RuleScopeType;
use App\Enums\SaleStatus;
use App\Models\CommissionRule;
use App\Models\Product;
use App\Models\ProductFamily;
use App\Models\Sale;
use App\Models\SalesObjective;
use App\Models\Salesperson;
use App\Models\SalesPeriod;
use App\Models\User;
use App\Service\Commission\CommissionCalculatorService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Utilisateur administrateur
        $admin = User::firstOrCreate(
            ['email' => 'admin@calcommission.local'],
            [
                'name' => 'Admin Direction',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        // 2. Commerciaux + comptes utilisateurs associés
        $sp1 = Salesperson::firstOrCreate(
            ['code' => 'COM-01'],
            [
                'full_name' => 'Youssef Alami',
                'phone' => '+212600000001',
                'status' => 'active',
                'hired_at' => '2025-01-10',
            ]
        );

        $sp2 = Salesperson::firstOrCreate(
            ['code' => 'COM-02'],
            [
                'full_name' => 'Sara Bennani',
                'phone' => '+212600000002',
                'status' => 'active',
                'hired_at' => '2025-03-01',
            ]
        );

        User::firstOrCreate(
            ['email' => 'commercial@calcommission.local'],
            [
                'name' => 'Youssef Alami',
                'password' => Hash::make('password123'),
                'role' => 'commercial',
                'salesperson_id' => $sp1->id,
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'sara@calcommission.local'],
            [
                'name' => 'Sara Bennani',
                'password' => Hash::make('password123'),
                'role' => 'commercial',
                'salesperson_id' => $sp2->id,
                'is_active' => true,
            ]
        );

        // 3. Famille de produits & produits
        $family = ProductFamily::firstOrCreate(
            ['name' => 'Solutions & Licences'],
            [
                'default_commission_rate' => 3.00,
            ]
        );

        $prodA = Product::firstOrCreate(
            ['sku' => 'SKU-PRO-01'],
            [
                'product_family_id' => $family->id,
                'name' => 'Pack Pro Annuel',
                'reference_price_ht' => 2500.00,
                'reference_cost_ht' => 1000.00,
                'rotation_level' => 'high',
                'margin_level' => 'high',
                'default_commission_rate' => 5.00,
                'is_active' => true,
            ]
        );

        $prodB = Product::firstOrCreate(
            ['sku' => 'SKU-STD-02'],
            [
                'product_family_id' => $family->id,
                'name' => 'Module Standard',
                'reference_price_ht' => 800.00,
                'reference_cost_ht' => 300.00,
                'rotation_level' => 'medium',
                'margin_level' => 'medium',
                'default_commission_rate' => 4.00,
                'is_active' => true,
            ]
        );

        // 4. Période mensuelle courante (Décembre 2026)
$period = SalesPeriod::firstOrCreate(
            ['year' => 2026, 'month' => 12],
            [
                'label' => '2026-12',
                'status' => 'open',
            ]
        );
      // 5. Règles de commission
        CommissionRule::firstOrCreate(
            ['name' => 'Règle Globale CA HT 4%'],
            [
                'scope_type' => 'global',
                'scope_id' => null,
                'salesperson_id' => null,
                'calculation_basis' => 'revenue_ht',
                'rate_or_amount' => 4.00,
                'priority' => 100,
                'starts_at' => '2026-01-01',
                'ends_at' => null,
                'is_active' => true,
            ]
        );

        CommissionRule::firstOrCreate(
            ['name' => 'Promo Pack Pro 8% sur Marge'],
            [
                'scope_type' => 'product',
                'scope_id' => $prodA->id,
                'salesperson_id' => null,
                'calculation_basis' => 'margin',
                'rate_or_amount' => 8.00,
                'priority' => 10,
                'starts_at' => '2026-12-01',
                'ends_at' => '2026-12-31',
                'is_active' => true,
            ]
        );
        // 6. Objectif mensuel d'exemple pour Youssef
        SalesObjective::firstOrCreate(
            [
                'sales_period_id' => $period->id,
                'salesperson_id' => $sp1->id,
                'metric_type' => 'revenue_ht',
                'product_id' => null,
            ],
            [
                'target_value' => 10000.00,
                'bonus_type' => 'fixed',
                'bonus_value' => 500.00,
            ]
        );

        // 7. Ventes initiales + calcul immédiat
        /** @var CommissionCalculatorService $calculator */
        $calculator = app(CommissionCalculatorService::class);

        $sale1 = Sale::firstOrCreate(
            ['invoice_ref' => 'FAC-2026-1201'],
            [
                'sales_period_id' => $period->id,
                'sale_date' => '2026-12-01',
                'salesperson_id' => $sp1->id,
                'product_id' => $prodA->id,
                'client_name' => 'Client Atlas SARL',
                'quantity' => 3,
                'unit_price_ht' => 2500.00,
                'unit_cost_ht' => 1000.00,
                'total_ht' => 7500.00,
                'status' => 'recorded',
                'created_by' => $admin->id,
            ]
        );
        $calculator->calculateForSale($sale1);

        $sale2 = Sale::firstOrCreate(
            ['invoice_ref' => 'FAC-2026-1202'],
            [
                'sales_period_id' => $period->id,
                'sale_date' => '2026-12-01',
                'salesperson_id' => $sp2->id,
                'product_id' => $prodB->id,
                'client_name' => 'Société Maghreb Tech',
                'quantity' => 5,
                'unit_price_ht' => 800.00,
                'unit_cost_ht' => 300.00,
                'total_ht' => 4000.00,
                'status' => 'recorded',
                'created_by' => $admin->id,
            ]
        );
        $calculator->calculateForSale($sale2);
    }
}