<?php

namespace App\Http\Controllers;

use App\Models\OperationalExpense;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class ExpenseController extends Controller
{
    public const CATEGORIES = [
        'Perlengkapan Dapur',
        'Bensin & Transport',
        'Gas & Listrik',
        'Kemasan & Kebersihan',
        'Gaji & Upah Harian',
        'Perawatan & Lain-lain',
    ];

    public function index(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate   = $request->input('end_date', Carbon::now()->toDateString());
        $category  = $request->input('category', 'all');

        $query = OperationalExpense::with('user')
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->orderByDesc('expense_date')
            ->orderByDesc('created_at');

        if ($category !== 'all' && $category !== '') {
            $query->where('category', $category);
        }

        $expenses = $query->get();

        // Ringkasan pengeluaran non-bahan pada periode aktif
        $allInPeriod = OperationalExpense::whereBetween('expense_date', [$startDate, $endDate])->get();
        $totalOperational = (float) $allInPeriod->sum('amount');

        $categorySummary = collect(self::CATEGORIES)->map(function ($cat) use ($allInPeriod) {
            return [
                'name'  => $cat,
                'total' => (float) $allInPeriod->where('category', $cat)->sum('amount'),
                'count' => $allInPeriod->where('category', $cat)->count(),
            ];
        })->filter(fn ($row) => $row['total'] > 0)->values();

        // Pembanding belanja bahan baku dari modul Stok & Restock pada periode sama
        $totalIngredientPurchase = 0.0;
        if (Schema::hasTable('stock_movements') && Schema::hasColumn('stock_movements', 'total_cost')) {
            $totalIngredientPurchase = (float) StockMovement::whereBetween('created_at', [
                Carbon::parse($startDate)->startOfDay(),
                Carbon::parse($endDate)->endOfDay(),
            ])->where('total_cost', '>', 0)->sum('total_cost');
        }

        return view('expenses.index', [
            'expenses'                => $expenses,
            'categories'              => self::CATEGORIES,
            'startDate'               => $startDate,
            'endDate'                 => $endDate,
            'selectedCategory'        => $category,
            'totalOperational'        => $totalOperational,
            'totalIngredientPurchase' => $totalIngredientPurchase,
            'grandTotalExpenses'      => $totalOperational + $totalIngredientPurchase,
            'categorySummary'         => $categorySummary,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'expense_date'   => ['required', 'date'],
            'category'       => ['required', 'string', 'max:60'],
            'title'          => ['required', 'string', 'max:150'],
            'amount'         => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'string', 'max:30'],
            'notes'          => ['nullable', 'string', 'max:500'],
        ]);

        OperationalExpense::create([
            'user_id'        => $request->user()?->id,
            'expense_date'   => $validated['expense_date'],
            'category'       => $validated['category'],
            'title'          => $validated['title'],
            'amount'         => $validated['amount'],
            'payment_method' => $validated['payment_method'],
            'notes'          => $validated['notes'] ?? null,
        ]);

        return back()->with('success', "Pengeluaran \"{$validated['title']}\" berhasil dicatat.");
    }

    public function update(Request $request, OperationalExpense $expense)
    {
        $validated = $request->validate([
            'expense_date'   => ['required', 'date'],
            'category'       => ['required', 'string', 'max:60'],
            'title'          => ['required', 'string', 'max:150'],
            'amount'         => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'string', 'max:30'],
            'notes'          => ['nullable', 'string', 'max:500'],
        ]);

        $expense->update($validated);

        return back()->with('success', "Data pengeluaran \"{$expense->title}\" berhasil diperbarui.");
    }

    public function destroy(OperationalExpense $expense)
    {
        $title = $expense->title;
        $expense->delete();

        return back()->with('success', "Pengeluaran \"{$title}\" berhasil dihapus.");
    }
}