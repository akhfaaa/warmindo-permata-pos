<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $suppliers = Supplier::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('contact_person', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $supplierStats = collect();
        $priceComparisons = collect();

        if (Schema::hasTable('stock_movements') && Schema::hasColumn('stock_movements', 'supplier_id')) {
            $supplierStats = DB::table('stock_movements')
                ->select(
                    'supplier_id',
                    DB::raw('COUNT(*) as restock_count'),
                    DB::raw('COALESCE(SUM(total_cost), 0) as total_spend')
                )
                ->whereNotNull('supplier_id')
                ->groupBy('supplier_id')
                ->get()
                ->keyBy('supplier_id');

            $ingredientTable = Schema::hasTable('ingredients')
                ? 'ingredients'
                : (Schema::hasTable('raw_materials') ? 'raw_materials' : null);

            $fkColumn = Schema::hasColumn('stock_movements', 'ingredient_id')
                ? 'ingredient_id'
                : (Schema::hasColumn('stock_movements', 'raw_material_id') ? 'raw_material_id' : null);

            if ($ingredientTable && $fkColumn && Schema::hasColumn('stock_movements', 'unit_cost')) {
                $priceComparisons = DB::table('stock_movements as sm')
                    ->join("{$ingredientTable} as ing", "sm.{$fkColumn}", '=', 'ing.id')
                    ->leftJoin('suppliers as sup', 'sm.supplier_id', '=', 'sup.id')
                    ->whereNotNull('sm.unit_cost')
                    ->where('sm.unit_cost', '>', 0)
                    ->select(
                        'ing.name as ingredient_name',
                        'ing.unit as ingredient_unit',
                        DB::raw("COALESCE(sup.name, 'Supplier Umum / Tidak Tercatat') as supplier_name"),
                        DB::raw('MIN(sm.unit_cost) as min_unit_cost'),
                        DB::raw('MAX(sm.unit_cost) as max_unit_cost'),
                        DB::raw('AVG(sm.unit_cost) as avg_unit_cost'),
                        DB::raw('COUNT(*) as purchase_count'),
                        DB::raw('MAX(sm.created_at) as last_restock_at')
                    )
                    ->groupBy("sm.{$fkColumn}", 'ing.name', 'ing.unit', 'sm.supplier_id', 'sup.name')
                    ->orderBy('ing.name')
                    ->orderBy('min_unit_cost')
                    ->get();
            }
        }

        return view('suppliers.index', compact(
            'suppliers',
            'search',
            'supplierStats',
            'priceComparisons'
        ));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name'           => ['required', 'string', 'max:120'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone'          => ['nullable', 'string', 'max:25'],
            'address'        => ['nullable', 'string', 'max:255'],
            'notes'          => ['nullable', 'string', 'max:255'],
        ]);

        $supplier = Supplier::create([
            'name'           => $validated['name'],
            'contact_person' => $validated['contact_person'] ?? null,
            'phone'          => $validated['phone'] ?? null,
            'address'        => $validated['address'] ?? null,
            'notes'          => $validated['notes'] ?? null,
            'is_active'      => true,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message'  => 'Supplier berhasil ditambahkan.',
                'supplier' => $supplier,
            ], 201);
        }

        return back()->with('success', 'Data supplier berhasil ditambahkan.');
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $validated = $request->validate([
            'name'           => ['required', 'string', 'max:120'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone'          => ['nullable', 'string', 'max:25'],
            'address'        => ['nullable', 'string', 'max:255'],
            'notes'          => ['nullable', 'string', 'max:255'],
            'is_active'      => ['nullable', 'boolean'],
        ]);

        $supplier->update([
            'name'           => $validated['name'],
            'contact_person' => $validated['contact_person'] ?? null,
            'phone'          => $validated['phone'] ?? null,
            'address'        => $validated['address'] ?? null,
            'notes'          => $validated['notes'] ?? null,
            'is_active'      => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Data supplier berhasil diperbarui.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        $supplier->delete();

        return back()->with('success', 'Data supplier dihapus (riwayat restok tetap tersimpan).');
    }
}
