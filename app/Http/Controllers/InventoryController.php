<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\RestockPriceService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InventoryController extends Controller
{
    public function index()
    {
        $minCol = $this->resolveMinStockColumn();
        $costCol = $this->resolveCostColumn();
        $qtyCol = $this->resolveMovementQtyColumn();

        $ingredients = Ingredient::orderBy('name')->get()->map(function ($ing) use ($minCol, $costCol) {
            $ing->resolved_min_stock = $minCol ? (float) ($ing->{$minCol} ?? 0) : 0.0;
            $ing->resolved_cost = $costCol ? (float) ($ing->{$costCol} ?? 0) : 0.0;
            return $ing;
        });

        $lowStockCount = $ingredients->filter(fn ($i) => (float) $i->current_stock <= $i->resolved_min_stock)->count();

        $relations = ['ingredient'];
        if (Schema::hasColumn('stock_movements', 'user_id')) {
            $relations[] = 'user';
        }
        if (Schema::hasColumn('stock_movements', 'supplier_id')) {
            $relations[] = 'supplier';
        }

        $movements = StockMovement::with($relations)
            ->latest('created_at')
            ->limit(25)
            ->get()
            ->map(function ($mov) use ($qtyCol) {
                $mov->resolved_qty = $qtyCol ? (float) ($mov->{$qtyCol} ?? 0) : 0.0;
                return $mov;
            });

        $suppliers = Schema::hasTable('suppliers')
            ? Supplier::where('is_active', true)->orderBy('name')->get()
            : collect();

        return view('inventory.index', [
            'ingredients'   => $ingredients,
            'lowStockCount' => $lowStockCount,
            'movements'     => $movements,
            'suppliers'     => $suppliers,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:100'],
            'unit'          => ['required', 'string', 'max:30'],
            'current_stock' => ['required', 'numeric', 'min:0'],
            'min_stock'     => ['nullable', 'numeric', 'min:0'],
            'minimum_stock' => ['nullable', 'numeric', 'min:0'],
            'cost_per_unit' => ['nullable', 'numeric', 'min:0'],
            'unit_cost'     => ['nullable', 'numeric', 'min:0'],
        ]);

        $minVal  = (float) ($validated['min_stock'] ?? $validated['minimum_stock'] ?? 0);
        $costVal = (float) ($validated['cost_per_unit'] ?? $validated['unit_cost'] ?? 0);

        $minCol  = $this->resolveMinStockColumn();
        $costCol = $this->resolveCostColumn();

        DB::transaction(function () use ($validated, $minVal, $costVal, $minCol, $costCol, $request) {
            $data = [
                'name'          => $validated['name'],
                'unit'          => $validated['unit'],
                'current_stock' => $validated['current_stock'],
            ];

            if ($minCol) {
                $data[$minCol] = $minVal;
            }
            if ($costCol) {
                $data[$costCol] = $costVal;
            }

            $ingredient = Ingredient::create($data);

            if ((float) $validated['current_stock'] > 0) {
                $totalCost = (float) $validated['current_stock'] * $costVal;
                $this->recordMovement(
                    $ingredient->id,
                    'RESTOCK',
                    (float) $validated['current_stock'],
                    $totalCost,
                    'Stok awal bahan baku baru',
                    (string) $request->user()->id
                );
            }
        });

        return back()->with('success', "Bahan baku {$validated['name']} berhasil ditambahkan.");
    }

    public function update(Request $request, Ingredient $ingredient)
    {
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:100'],
            'unit'          => ['required', 'string', 'max:30'],
            'min_stock'     => ['nullable', 'numeric', 'min:0'],
            'minimum_stock' => ['nullable', 'numeric', 'min:0'],
            'cost_per_unit' => ['nullable', 'numeric', 'min:0'],
            'unit_cost'     => ['nullable', 'numeric', 'min:0'],
        ]);

        $minVal  = (float) ($validated['min_stock'] ?? $validated['minimum_stock'] ?? 0);
        $costVal = (float) ($validated['cost_per_unit'] ?? $validated['unit_cost'] ?? 0);

        $minCol  = $this->resolveMinStockColumn();
        $costCol = $this->resolveCostColumn();

        $ingredient->name = $validated['name'];
        $ingredient->unit = $validated['unit'];
        if ($minCol) {
            $ingredient->{$minCol} = $minVal;
        }
        if ($costCol) {
            $ingredient->{$costCol} = $costVal;
        }
        $ingredient->save();

        return back()->with('success', "Data bahan baku {$ingredient->name} berhasil diperbarui.");
    }

    public function destroy(Ingredient $ingredient)
    {
        $name = $ingredient->name;
        try {
            $ingredient->delete();
            return back()->with('success', "Bahan baku {$name} berhasil dihapus.");
        } catch (QueryException $e) {
            return back()->withErrors([
                'ingredient' => "Bahan baku {$name} tidak dapat dihapus karena sudah terhubung dengan resep menu atau riwayat stok.",
            ]);
        }
    }

    public function restock(Request $request, RestockPriceService $restockPriceService)
    {
        $validated = $request->validate([
            'ingredient_id' => ['required', 'exists:ingredients,id'],
            'supplier_id'   => ['nullable', 'exists:suppliers,id'],
            'quantity'      => ['required', 'numeric', 'gt:0'],
            'total_cost'    => ['required', 'numeric', 'min:0'],
            'notes'         => ['nullable', 'string', 'max:255'],
        ]);

        $costCol = $this->resolveCostColumn();

        DB::transaction(function () use ($validated, $costCol, $request, $restockPriceService) {
            $ingredient = Ingredient::lockForUpdate()->findOrFail($validated['ingredient_id']);

            $oldStock  = (float) $ingredient->current_stock;
            $addQty    = (float) $validated['quantity'];
            $totalCost = (float) $validated['total_cost'];
            $newStock  = $oldStock + $addQty;
            $unitCost  = $addQty > 0 ? round($totalCost / $addQty, 2) : 0.0;

            // Hitung perbandingan harga satuan dengan pembelian sebelumnya sebelum mutasi baru disimpan
            $restockAttrs = $restockPriceService->buildRestockAttributes(
                $ingredient->id,
                $addQty,
                $unitCost,
                $validated['supplier_id'] ?? null
            );

            if ($costCol && $addQty > 0 && $totalCost > 0) {
                $oldCost = (float) ($ingredient->{$costCol} ?? 0);
                $newUnitCost = $oldCost > 0
                    ? (($oldStock * $oldCost) + $totalCost) / $newStock
                    : ($totalCost / $addQty);
                $ingredient->{$costCol} = round($newUnitCost, 2);
            }

            $ingredient->current_stock = $newStock;
            $ingredient->save();

            $this->recordMovement(
                $ingredient->id,
                'RESTOCK',
                $addQty,
                $totalCost,
                $validated['notes'] ?: "Belanja / Restock {$ingredient->name}",
                (string) $request->user()->id,
                $restockAttrs
            );
        });

        return back()->with('success', 'Restock bahan baku, data supplier & analisis harga beli berhasil disimpan.');
    }

    public function opname(Request $request)
    {
        $validated = $request->validate([
            'ingredient_id' => ['required', 'exists:ingredients,id'],
            'actual_stock'  => ['required', 'numeric', 'min:0'],
            'notes'         => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $ingredient  = Ingredient::lockForUpdate()->findOrFail($validated['ingredient_id']);
            $systemStock = (float) $ingredient->current_stock;
            $actualStock = (float) $validated['actual_stock'];
            $diff        = $actualStock - $systemStock;

            $ingredient->current_stock = $actualStock;
            $ingredient->save();

            $this->recordMovement(
                $ingredient->id,
                'OPNAME',
                $diff,
                0,
                "Stock Opname: {$validated['notes']}",
                (string) $request->user()->id
            );
        });

        return back()->with('success', 'Penyesuaian stok fisik (Stock Opname) berhasil dicatat.');
    }

    private function recordMovement(
        string $ingredientId,
        string $desiredType,
        float $qty,
        float $totalCost,
        string $notes,
        string $userId,
        array $extraAttributes = []
    ): void {
        $payload = [
            'ingredient_id' => $ingredientId,
        ];

        if (Schema::hasColumn('stock_movements', 'user_id')) {
            $payload['user_id'] = $userId;
        } elseif (Schema::hasColumn('stock_movements', 'created_by')) {
            $payload['created_by'] = $userId;
        }

        if (Schema::hasColumn('stock_movements', 'type')) {
            $payload['type'] = $this->resolveAllowedMovementType($desiredType, $qty);
        }

        $qtyCol = $this->resolveMovementQtyColumn();
        if ($qtyCol) {
            $payload[$qtyCol] = $qty;
        }

        if (Schema::hasColumn('stock_movements', 'total_cost')) {
            $payload['total_cost'] = $totalCost;
        }
        if (Schema::hasColumn('stock_movements', 'unit_cost') && abs($qty) > 0) {
            $payload['unit_cost'] = round($totalCost / abs($qty), 2);
        }

        foreach (['supplier_id', 'unit_cost', 'previous_unit_cost', 'price_diff'] as $col) {
            if (array_key_exists($col, $extraAttributes) && Schema::hasColumn('stock_movements', $col)) {
                $payload[$col] = $extraAttributes[$col];
            }
        }

        if (Schema::hasColumn('stock_movements', 'notes')) {
            $payload['notes'] = $notes;
        } elseif (Schema::hasColumn('stock_movements', 'reason')) {
            $payload['reason'] = $notes;
        } elseif (Schema::hasColumn('stock_movements', 'description')) {
            $payload['description'] = $notes;
        }

        StockMovement::create($payload);
    }

    private function resolveAllowedMovementType(string $desiredType, float $qty): string
    {
        try {
            $colInfo = DB::selectOne("SHOW COLUMNS FROM stock_movements WHERE Field = 'type'");
            $rawType = $colInfo->Type ?? '';

            if (str_starts_with(strtolower($rawType), 'enum(')) {
                preg_match_all("/'([^']+)'/", $rawType, $matches);
                $allowed = $matches[1] ?? [];

                if (! empty($allowed)) {
                    $preferred = $desiredType === 'RESTOCK'
                        ? ['RESTOCK', 'IN', 'PURCHASE', 'STOCK_IN']
                        : ['OPNAME', 'ADJUSTMENT', $qty >= 0 ? 'IN' : 'OUT'];

                    foreach ($preferred as $candidate) {
                        if (in_array($candidate, $allowed, true)) {
                            return $candidate;
                        }
                    }

                    return $allowed[0];
                }
            }
        } catch (\Throwable $e) {
        }

        return $desiredType;
    }

    private function resolveMovementQtyColumn(): ?string
    {
        $candidates = ['quantity_change', 'quantity', 'qty_change', 'delta', 'qty', 'amount', 'change_amount', 'stock_change'];
        $found = collect($candidates)->first(fn (string $col) => Schema::hasColumn('stock_movements', $col));

        if ($found) {
            return $found;
        }

        $excluded = [
            'id', 'ingredient_id', 'supplier_id', 'user_id', 'created_by', 'type', 'total_cost',
            'unit_cost', 'previous_unit_cost', 'price_diff', 'notes', 'reason', 'description',
            'reference_id', 'created_at', 'updated_at',
        ];

        return collect(Schema::getColumnListing('stock_movements'))
            ->first(fn (string $col) => ! in_array($col, $excluded, true));
    }

    private function resolveMinStockColumn(): ?string
    {
        $candidates = ['min_stock', 'minimum_stock', 'min_stock_alert', 'min_stock_threshold', 'stock_threshold', 'alert_stock'];
        $found = collect($candidates)->first(fn (string $col) => Schema::hasColumn('ingredients', $col));

        if ($found) {
            return $found;
        }

        return collect(Schema::getColumnListing('ingredients'))
            ->first(fn (string $col) => str_contains($col, 'min') || str_contains($col, 'threshold') || str_contains($col, 'alert'));
    }

    private function resolveCostColumn(): ?string
    {
        $candidates = ['cost_per_unit', 'unit_cost', 'average_cost', 'purchase_price', 'cost_price', 'buy_price', 'price'];
        $found = collect($candidates)->first(fn (string $col) => Schema::hasColumn('ingredients', $col));

        if ($found) {
            return $found;
        }

        return collect(Schema::getColumnListing('ingredients'))
            ->first(fn (string $col) => str_contains($col, 'cost') || str_contains($col, 'price') || str_contains($col, 'harga'));
    }
}
