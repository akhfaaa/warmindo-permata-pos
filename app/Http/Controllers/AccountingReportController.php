<?php

namespace App\Http\Controllers;

use App\Services\AccountingReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AccountingReportController extends Controller
{
    public function index(Request $request, AccountingReportService $accountingService): View
    {
        $defaultStart = now()->startOfMonth()->toDateString();
        $defaultEnd   = now()->toDateString();

        $startInput = (string) $request->query('start_date', $defaultStart);
        $endInput   = (string) $request->query('end_date', $defaultEnd);

        try {
            $startDate = Carbon::parse($startInput)->startOfDay();
        } catch (\Throwable) {
            $startDate = Carbon::parse($defaultStart)->startOfDay();
        }

        try {
            $endDate = Carbon::parse($endInput)->endOfDay();
        } catch (\Throwable) {
            $endDate = Carbon::parse($defaultEnd)->endOfDay();
        }

        if ($startDate->gt($endDate)) {
            [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
        }

        $statements = $accountingService->generateStatements($startDate, $endDate);

        return view('reports.accounting', [
            'statements' => $statements,
            'startDate'  => $startDate->toDateString(),
            'endDate'    => $endDate->toDateString(),
        ]);
    }
}
