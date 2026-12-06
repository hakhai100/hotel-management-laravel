<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\HotelSetting;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if (!in_array($user->role_name, ['Admin', 'Cashier'], true)) {
            abort(403);
        }

        $setting = HotelSetting::current();
        $period = in_array($request->get('period'), ['daily', 'weekly', 'monthly', 'yearly'], true)
            ? $request->get('period')
            : 'monthly';

        $fromDate = $request->get('from_date')
            ? Carbon::parse($request->get('from_date'))->startOfDay()
            : now()->subMonths(3)->startOfDay();

        $toDate = $request->get('to_date')
            ? Carbon::parse($request->get('to_date'))->endOfDay()
            : now()->endOfDay();

        $payments = Payment::with(['booking.room'])
            ->where('status', 'PAID')
            ->whereBetween('paid_at', [$fromDate, $toDate])
            ->orderByDesc('paid_at')
            ->get();

        $expensesQuery = Expense::query();
        $expenseDateCol = 'expense_date';
        $expenses = $expensesQuery
            ->whereBetween($expenseDateCol, [$fromDate->toDateString(), $toDate->toDateString()])
            ->orderByDesc($expenseDateCol)
            ->get();

        $grouped = [];

        $bucketKeyAndLabel = function (Carbon $dt) use ($period): array {
            return match ($period) {
                'daily' => [
                    $dt->format('Y-m-d'),
                    $dt->format('Y-m-d (D)'),
                ],
                'weekly' => [
                    $dt->copy()->startOfWeek(Carbon::MONDAY)->format('Y-m-d'),
                    'Week of ' . $dt->copy()->startOfWeek(Carbon::MONDAY)->format('Y-m-d')
                        . ' → ' . $dt->copy()->endOfWeek(Carbon::SUNDAY)->format('Y-m-d'),
                ],
                'yearly' => [
                    $dt->format('Y'),
                    'Year ' . $dt->format('Y'),
                ],
                default => [
                    $dt->format('Y-m'),
                    $dt->format('F Y'),
                ],
            };
        };

        foreach ($payments as $pay) {
            $dt = Carbon::parse($pay->paid_at ?? $pay->created_at);
            [$key, $label] = $bucketKeyAndLabel($dt);

            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'period_key' => $key,
                    'period_label' => $label,
                    'income' => 0.0,
                    'expense' => 0.0,
                    'net' => 0.0,
                    'tx_count' => 0,
                ];
            }

            $grouped[$key]['income'] = round($grouped[$key]['income'] + (float) $pay->amount, 2);
            $grouped[$key]['tx_count']++;
        }

        foreach ($expenses as $exp) {
            $rawDate = $exp->{$expenseDateCol} ?? $exp->created_at;
            $dt = Carbon::parse($rawDate);
            [$key, $label] = $bucketKeyAndLabel($dt);

            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'period_key' => $key,
                    'period_label' => $label,
                    'income' => 0.0,
                    'expense' => 0.0,
                    'net' => 0.0,
                    'tx_count' => 0,
                ];
            }

            $grouped[$key]['expense'] = round($grouped[$key]['expense'] + (float) $exp->amount, 2);
            $grouped[$key]['tx_count']++;
        }

        krsort($grouped);

        $rows = [];
        $totalIncome = 0.0;
        $totalExpense = 0.0;

        foreach ($grouped as $item) {
            $item['net'] = round($item['income'] - $item['expense'], 2);
            $totalIncome = round($totalIncome + $item['income'], 2);
            $totalExpense = round($totalExpense + $item['expense'], 2);
            $rows[] = $item;
        }

        $totalNet = round($totalIncome - $totalExpense, 2);

        if ($request->get('export') === 'excel') {
            $filename = 'financial-report-' . $period . '-' . now()->format('Y-m-d') . '.csv';
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ];

            $callback = function () use ($rows, $totalIncome, $totalExpense, $totalNet, $setting) {
                $handle = fopen('php://output', 'w');
                // UTF-8 BOM ដើម្បីឱ្យ Microsoft Excel បើកអក្សរខ្មែរបានត្រឹមត្រូវ
                fwrite($handle, "\xEF\xBB\xBF");

                fputcsv($handle, ['Period', 'Transactions', 'Income (' . ($setting->currency_symbol ?? '$') . ')', 'Expense (' . ($setting->currency_symbol ?? '$') . ')', 'Net Profit (' . ($setting->currency_symbol ?? '$') . ')']);

                foreach ($rows as $r) {
                    fputcsv($handle, [
                        $r['period_label'],
                        $r['tx_count'],
                        $setting->formatMoney($r['income']),
                        $setting->formatMoney($r['expense']),
                        $setting->formatMoney($r['net']),
                    ]);
                }

                fputcsv($handle, [
                    'TOTAL',
                    '',
                    $setting->formatMoney($totalIncome),
                    $setting->formatMoney($totalExpense),
                    $setting->formatMoney($totalNet),
                ]);

                fclose($handle);
            };

            return response()->stream($callback, 200, $headers);
        }

        return view('reports.index', [
            'hotelSetting' => $setting,
            'period' => $period,
            'fromDate' => $fromDate->toDateString(),
            'toDate' => $toDate->toDateString(),
            'rows' => $rows,
            'payments' => $payments,
            'expenses' => $expenses,
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'totalNet' => $totalNet,
        ]);
    }
}