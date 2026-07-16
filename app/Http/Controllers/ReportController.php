<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function sales(Request $request)
    {
        $period = $request->input('period', 'daily');
        $date = $request->input('date', Carbon::now()->format('Y-m-d'));

        $query = Transaction::with(['customer', 'transactionDetails.product'])
            ->where('status', 'selesai'); // Only completed transactions

        if ($period === 'daily') {
            $query->whereDate('date', $date);
        } elseif ($period === 'monthly') {
            $query->whereMonth('date', Carbon::parse($date)->month)
                  ->whereYear('date', Carbon::parse($date)->year);
        } elseif ($period === 'yearly') {
            $query->whereYear('date', Carbon::parse($date)->year);
        }

        $transactions = $query->latest()->get();

        $totalRevenue = 0;
        $totalCost = 0;

        foreach ($transactions as $transaction) {
            $totalRevenue += $transaction->total_price;
            
            // Calculate cost for this transaction based on actual delivered items
            foreach ($transaction->transactionDetails as $detail) {
                if ($detail->product) {
                    $totalCost += $detail->qty_kirim_isi * $detail->product->cost_price;
                }
            }
        }

        // Calculate Expenses for the period
        $expenseQuery = \App\Models\Expense::query();
        if ($period === 'daily') {
            $expenseQuery->whereDate('date', $date);
        } elseif ($period === 'monthly') {
            $expenseQuery->whereMonth('date', Carbon::parse($date)->month)
                         ->whereYear('date', Carbon::parse($date)->year);
        } elseif ($period === 'yearly') {
            $expenseQuery->whereYear('date', Carbon::parse($date)->year);
        }
        $totalExpense = $expenseQuery->sum('amount');

        $totalProfit = $totalRevenue - $totalCost - $totalExpense;

        return view('reports.sales', compact('transactions', 'period', 'date', 'totalRevenue', 'totalCost', 'totalExpense', 'totalProfit'));
    }
}
