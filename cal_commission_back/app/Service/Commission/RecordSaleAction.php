<?php

namespace App\Service\Commission;

use App\Enums\SaleStatus;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SalesPeriod;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RecordSaleAction
{
    public function __construct(
        protected CommissionCalculatorService $calculator
    ) {}

    public function execute(array $data, int $userId): Sale
    {
        return DB::transaction(function () use ($data, $userId) {
            $saleDate = Carbon::parse($data['sale_date']);
            $year = (int) $saleDate->year;
            $month = (int) $saleDate->month;
            $label = sprintf('%04d-%02d', $year, $month);

            $period = SalesPeriod::firstOrCreate(
                ['year' => $year, 'month' => $month],
                ['label' => $label]
            );

            $lockedPeriod = SalesPeriod::query()
                ->whereKey($period->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPeriod->isValidated()) {
                throw new RuntimeException("Impossible d'ajouter une vente sur la période validée {$lockedPeriod->label}.");
            }

            $product = Product::query()->findOrFail($data['product_id']);

            $quantity = (float) $data['quantity'];
            $unitPriceHt = (float) $data['unit_price_ht'];
            $unitCostHt = isset($data['unit_cost_ht'])
                ? (float) $data['unit_cost_ht']
                : ($product->reference_cost_ht !== null ? (float) $product->reference_cost_ht : null);

            $totalHt = isset($data['total_ht'])
                ? (float) $data['total_ht']
                : round($quantity * $unitPriceHt, 2);

            $sale = Sale::create([
                'sales_period_id' => $lockedPeriod->id,
                'sale_date' => $saleDate->toDateString(),
                'salesperson_id' => $data['salesperson_id'],
                'product_id' => $product->id,
                'client_name' => $data['client_name'],
                'invoice_ref' => $data['invoice_ref'] ?? null,
                'quantity' => $quantity,
                'unit_price_ht' => $unitPriceHt,
                'unit_cost_ht' => $unitCostHt,
                'total_ht' => $totalHt,
                'status' => SaleStatus::RECORDED,
                'import_batch_id' => $data['import_batch_id'] ?? null,
                'created_by' => $userId,
            ]);

            $this->calculator->calculateForSale($sale);

            return $sale->fresh(['commission', 'product', 'salesperson', 'period']);
        });
    }
}