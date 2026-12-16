<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RestockPriceService
{
    /**
     * Menghitung harga satuan sebelumnya, selisih harga (price_diff),
     * dan total biaya restok untuk disimpan ke tabel stock_movements.
     */
    public function buildRestockAttributes(
        string|int $ingredientId,
        float $quantity,
        float $unitCost,
        ?string $supplierId = null
    ): array {
        $previousUnitCost = null;

        if (Schema::hasTable('stock_movements') && Schema::hasColumn('stock_movements', 'unit_cost')) {
            $fkColumn = Schema::hasColumn('stock_movements', 'ingredient_id')
                ? 'ingredient_id'
                : (Schema::hasColumn('stock_movements', 'raw_material_id') ? 'raw_material_id' : null);

            if ($fkColumn) {
                $lastRestock = DB::table('stock_movements')
                    ->where($fkColumn, $ingredientId)
                    ->whereNotNull('unit_cost')
                    ->where('unit_cost', '>', 0)
                    ->orderByDesc('created_at')
                    ->first();

                if ($lastRestock) {
                    $previousUnitCost = (float) $lastRestock->unit_cost;
                }
            }
        }

        $priceDiff = $previousUnitCost !== null
            ? round($unitCost - $previousUnitCost, 2)
            : 0.0;

        return [
            'supplier_id'        => $supplierId ?: null,
            'unit_cost'          => round($unitCost, 2),
            'previous_unit_cost' => $previousUnitCost,
            'price_diff'         => $priceDiff,
            'total_cost'         => round($unitCost * $quantity, 2),
        ];
    }
}
