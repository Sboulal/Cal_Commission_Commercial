<?php

namespace App\Service\Commission;

use App\Models\ImportBatch;
use App\Models\Product;
use App\Models\Salesperson;
use App\Models\SalesPeriod;
use Illuminate\Http\UploadedFile;
use Throwable;

class ImportSalesAction
{
    public function __construct(
        protected RecordSaleAction $recordSale
    ) {}

    public function execute(UploadedFile $file, SalesPeriod $period, int $userId): ImportBatch
    {
        $batch = ImportBatch::create([
            'sales_period_id' => $period->id,
            'file_name' => $file->getClientOriginalName(),
            'total_rows' => 0,
            'imported_rows' => 0,
            'failed_rows' => 0,
            'errors_summary' => [],
            'uploaded_by' => $userId,
        ]);

        // Pré-charger les référentiels en mémoire pour éviter les requêtes N+1
        $salespeople = Salesperson::pluck('id', 'code');
        $products = Product::pluck('id', 'sku');

        $handle = fopen($file->getRealPath(), 'r');
        $header = fgetcsv($handle, 0, ';'); // Adapter le délimiteur (';' ou ',') selon tes fichiers

        $rowNumber = 1;
        $total = 0;
        $imported = 0;
        $failed = 0;
        $errors = [];

        while (($row = fgetcsv($handle, 0, ';')) !== false) {
            $rowNumber++;
            if (count($row) < 7 || empty(array_filter($row))) {
                continue;
            }

            $total++;
            [$saleDate, $spCode, $sku, $clientName, $invoiceRef, $quantity, $unitPriceHt] = array_map('trim', $row);

            try {
                $salespersonId = $salespeople[$spCode] ?? null;
                $productId = $products[$sku] ?? null;

                if (! $salespersonId) {
                    throw new \RuntimeException("Commercial introuvable (code: {$spCode}).");
                }
                if (! $productId) {
                    throw new \RuntimeException("Produit introuvable (SKU: {$sku}).");
                }

                $this->recordSale->execute([
                    'sale_date' => $saleDate,
                    'salesperson_id' => $salespersonId,
                    'product_id' => $productId,
                    'client_name' => $clientName,
                    'invoice_ref' => $invoiceRef !== '' ? $invoiceRef : null,
                    'quantity' => (float) str_replace(',', '.', $quantity),
                    'unit_price_ht' => (float) str_replace(',', '.', $unitPriceHt),
                    'import_batch_id' => $batch->id,
                ], $userId);

                $imported++;
            } catch (Throwable $e) {
                $failed++;
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => $e->getMessage(),
                ];
            }
        }

        fclose($handle);

        $batch->update([
            'total_rows' => $total,
            'imported_rows' => $imported,
            'failed_rows' => $failed,
            'errors_summary' => $errors,
        ]);

        return $batch->fresh();
    }
}