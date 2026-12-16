<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AccountingReportService
{
    /**
     * Menghasilkan paket Laporan Keuangan Sesuai Standar Akuntansi UMKM:
     * 1. Jurnal Umum (Debit = Kredit)
     * 2. Laporan Laba Rugi (Income Statement)
     * 3. Laporan Perubahan Ekuitas (Statement of Owner's Equity)
     * 4. Neraca / Laporan Posisi Keuangan (Aset = Kewajiban + Ekuitas)
     */
    public function generateStatements(Carbon $startDate, Carbon $endDate): array
    {
        $start = $startDate->copy()->startOfDay();
        $end   = $endDate->copy()->endOfDay();

        // 1. PENDAPATAN USAHA & HPP PENJUALAN (PERIODE AKTIF)
        $txQuery = DB::table('transactions')
            ->where('status', 'PAID')
            ->whereBetween('created_at', [$start, $end]);

        $totalRevenue = (float) (clone $txQuery)->sum('total_amount');
        $cashRevenue  = (float) (clone $txQuery)->where('payment_method', 'TUNAI')->sum('total_amount');
        $qrisRevenue  = (float) (clone $txQuery)->where('payment_method', 'QRIS')->sum('total_amount');
        $txCount      = (int) (clone $txQuery)->count();

        $totalCogs = 0.0;
        if (Schema::hasTable('transaction_items') && Schema::hasColumn('transaction_items', 'item_hpp_snapshot')) {
            $totalCogs = (float) DB::table('transaction_items as ti')
                ->join('transactions as t', 'ti.transaction_id', '=', 't.id')
                ->where('t.status', 'PAID')
                ->whereBetween('t.created_at', [$start, $end])
                ->sum(DB::raw('COALESCE(ti.item_hpp_snapshot, 0) * COALESCE(ti.quantity, 1)'));
        }

        $grossProfit = round($totalRevenue - $totalCogs, 2);

        // 2. BELANJA PERSEDIAAN BAHAN BAKU (RESTOK)
        $restockCashOut = 0.0;
        if (Schema::hasTable('stock_movements') && Schema::hasColumn('stock_movements', 'total_cost')) {
            $restockCashOut = (float) DB::table('stock_movements')
                ->whereBetween('created_at', [$start, $end])
                ->where('total_cost', '>', 0)
                ->sum('total_cost');
        }

        // 3. BEBAN OPERASIONAL (NON-BAHAN)
        $operationalExpensesTotal = 0.0;
        $operationalCashOut       = 0.0;
        $operationalBankOut       = 0.0;
        $expensesByCategory       = collect();

        if (Schema::hasTable('operational_expenses')) {
            $opQuery = DB::table('operational_expenses')
                ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()]);

            $operationalExpensesTotal = (float) (clone $opQuery)->sum('amount');
            $operationalCashOut       = (float) (clone $opQuery)->where('payment_method', 'CASH')->sum('amount');
            $operationalBankOut       = (float) (clone $opQuery)->where('payment_method', '!=', 'CASH')->sum('amount');

            $expensesByCategory = (clone $opQuery)
                ->select('category', DB::raw('SUM(amount) as total'))
                ->groupBy('category')
                ->orderByDesc('total')
                ->get();
        }

        $netIncome = round($grossProfit - $operationalExpensesTotal, 2);

        // 4. MODAL AWAL SHIFT KASIR (EKUITAS DISETOR)
        $initialCapital = 0.0;
        if (Schema::hasTable('cash_shifts')) {
            $openingCol = Schema::hasColumn('cash_shifts', 'opening_cash')
                ? 'opening_cash'
                : (Schema::hasColumn('cash_shifts', 'starting_cash') ? 'starting_cash' : null);

            if ($openingCol) {
                $initialCapital = (float) DB::table('cash_shifts')
                    ->whereBetween('created_at', [$start, $end])
                    ->sum($openingCol);
            }
        }

        // 5. NILAI PERSEDIAAN BAHAN BAKU AKHIR DI GUDANG (ASET LANCAR)
        $endingInventoryValue = 0.0;
        if (Schema::hasTable('ingredients')) {
            $stockCol = Schema::hasColumn('ingredients', 'current_stock')
                ? 'current_stock'
                : (Schema::hasColumn('ingredients', 'stock') ? 'stock' : null);

            $costCol = collect(['cost_per_unit', 'average_cost', 'purchase_price', 'unit_cost'])
                ->first(fn (string $col) => Schema::hasColumn('ingredients', $col));

            if ($stockCol && $costCol) {
                $endingInventoryValue = (float) DB::table('ingredients')
                    ->where($stockCol, '>', 0)
                    ->sum(DB::raw("COALESCE({$stockCol}, 0) * COALESCE({$costCol}, 0)"));
            }
        }
        $endingInventoryValue = round($endingInventoryValue, 2);

        // 6. PERHITUNGAN NERACA (BALANCE SHEET) SEIMBANG: ASET = KEWAJIBAN + EKUITAS
        // Saldo Kas & Bank Akhir Periode:
        $endingCashOnHand = round($initialCapital + $cashRevenue - $restockCashOut - $operationalCashOut, 2);
        $endingBankQris   = round($qrisRevenue - $operationalBankOut, 2);
        $totalCashAssets  = round($endingCashOnHand + $endingBankQris, 2);

        // Total Aset (Aktiva)
        $totalAssets = round($totalCashAssets + $endingInventoryValue, 2);

        // Kewajiban (Liabilitas)
        $accountsPayable  = 0.0;
        $totalLiabilities = $accountsPayable;

        // Ekuitas (Modal):
        // Selisih persediaan yang belum tercatat dari pembelian periode berjalan direkonsiliasi sebagai Saldo Awal Persediaan
        $netInventoryMovement    = round($restockCashOut - $totalCogs, 2);
        $beginningInventoryEquity = round($endingInventoryValue - $netInventoryMovement, 2);

        $endingCapital = round($initialCapital + $beginningInventoryEquity + $netIncome, 2);
        $totalEquity   = $endingCapital;

        $totalLiabilitiesAndEquity = round($totalLiabilities + $totalEquity, 2);
        $balanceDifference         = round($totalAssets - $totalLiabilitiesAndEquity, 2);
        $isBalanced                = abs($balanceDifference) < 0.01;

        // 7. AYAT JURNAL UMUM OTOMATIS (DEBIT = KREDIT)
        $journalEntries = [];

        if ($initialCapital > 0) {
            $journalEntries[] = [
                'account_code' => '1-101',
                'account_name' => 'Kas Laci Operasional (Modal Awal Shift)',
                'debit'        => $initialCapital,
                'credit'       => 0.0,
            ];
            $journalEntries[] = [
                'account_code' => '3-101',
                'account_name' => 'Modal Pemilik Disetor',
                'debit'        => 0.0,
                'credit'       => $initialCapital,
            ];
        }

        if ($cashRevenue > 0) {
            $journalEntries[] = [
                'account_code' => '1-101',
                'account_name' => 'Kas Laci Operasional (Penjualan Tunai)',
                'debit'        => $cashRevenue,
                'credit'       => 0.0,
            ];
        }

        if ($qrisRevenue > 0) {
            $journalEntries[] = [
                'account_code' => '1-102',
                'account_name' => 'Kas Bank / Rekening QRIS',
                'debit'        => $qrisRevenue,
                'credit'       => 0.0,
            ];
        }

        if ($totalRevenue > 0) {
            $journalEntries[] = [
                'account_code' => '4-101',
                'account_name' => 'Pendapatan Penjualan Makanan & Minuman',
                'debit'        => 0.0,
                'credit'       => $totalRevenue,
            ];
        }

        if ($restockCashOut > 0) {
            $journalEntries[] = [
                'account_code' => '1-103',
                'account_name' => 'Persediaan Bahan Baku (Restok)',
                'debit'        => $restockCashOut,
                'credit'       => 0.0,
            ];
            $journalEntries[] = [
                'account_code' => '1-101',
                'account_name' => 'Kas Laci Operasional (Pembelian Bahan)',
                'debit'        => 0.0,
                'credit'       => $restockCashOut,
            ];
        }

        if ($totalCogs > 0) {
            $journalEntries[] = [
                'account_code' => '5-101',
                'account_name' => 'Harga Pokok Penjualan (Pemakaian Bahan Baku)',
                'debit'        => $totalCogs,
                'credit'       => 0.0,
            ];
            $journalEntries[] = [
                'account_code' => '1-103',
                'account_name' => 'Persediaan Bahan Baku (Terpakai)',
                'debit'        => 0.0,
                'credit'       => $totalCogs,
            ];
        }

        if ($operationalExpensesTotal > 0) {
            $journalEntries[] = [
                'account_code' => '5-201',
                'account_name' => 'Beban Operasional Usaha',
                'debit'        => $operationalExpensesTotal,
                'credit'       => 0.0,
            ];
            if ($operationalCashOut > 0) {
                $journalEntries[] = [
                    'account_code' => '1-101',
                    'account_name' => 'Kas Laci Operasional (Beban Tunai)',
                    'debit'        => 0.0,
                    'credit'       => $operationalCashOut,
                ];
            }
            if ($operationalBankOut > 0) {
                $journalEntries[] = [
                    'account_code' => '1-102',
                    'account_name' => 'Kas Bank / QRIS (Beban Non-Tunai)',
                    'debit'        => 0.0,
                    'credit'       => $operationalBankOut,
                ];
            }
        }

        $totalDebit  = round(collect($journalEntries)->sum('debit'), 2);
        $totalCredit = round(collect($journalEntries)->sum('credit'), 2);

        return [
            'period' => [
                'start' => $start->toDateString(),
                'end'   => $end->toDateString(),
                'label' => $start->translatedFormat('d M Y') . ' – ' . $end->translatedFormat('d M Y'),
            ],
            'income_statement' => [
                'transaction_count'    => $txCount,
                'cash_revenue'         => $cashRevenue,
                'qris_revenue'         => $qrisRevenue,
                'total_revenue'        => $totalRevenue,
                'total_cogs'           => $totalCogs,
                'gross_profit'         => $grossProfit,
                'expenses_by_category' => $expensesByCategory,
                'total_expenses'       => $operationalExpensesTotal,
                'net_income'           => $netIncome,
            ],
            'equity_statement' => [
                'initial_capital'            => $initialCapital,
                'beginning_inventory_equity' => $beginningInventoryEquity,
                'net_income'                 => $netIncome,
                'drawings'                   => 0.0,
                'ending_equity'              => $endingCapital,
            ],
            'balance_sheet' => [
                'assets' => [
                    'cash_on_hand'     => $endingCashOnHand,
                    'bank_qris'        => $endingBankQris,
                    'total_cash'       => $totalCashAssets,
                    'ending_inventory' => $endingInventoryValue,
                    'total_assets'     => $totalAssets,
                ],
                'liabilities' => [
                    'accounts_payable'  => $accountsPayable,
                    'total_liabilities' => $totalLiabilities,
                ],
                'equity' => [
                    'paid_in_capital'            => $initialCapital,
                    'beginning_inventory_equity' => $beginningInventoryEquity,
                    'current_earnings'           => $netIncome,
                    'total_equity'               => $totalEquity,
                ],
                'total_liabilities_and_equity' => $totalLiabilitiesAndEquity,
                'difference'                   => $balanceDifference,
                'is_balanced'                  => $isBalanced,
            ],
            'journal' => [
                'entries'      => $journalEntries,
                'total_debit'  => $totalDebit,
                'total_credit' => $totalCredit,
                'is_balanced'  => abs($totalDebit - $totalCredit) < 0.01,
            ],
        ];
    }
}
