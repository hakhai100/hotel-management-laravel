<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $category = (string) $request->query('category', '');
        $fromDate = trim((string) $request->query('from_date', ''));
        $toDate = trim((string) $request->query('to_date', ''));

        $categories = Expense::whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $query = Expense::with('creator')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->when($category !== '' && $category !== 'ALL', fn ($q) => $q->where('category', $category))
            ->when($fromDate !== '', fn ($q) => $q->whereDate('expense_date', '>=', $fromDate))
            ->when($toDate !== '', fn ($q) => $q->whereDate('expense_date', '<=', $toDate))
            ->latest('expense_date');

        if ($request->query('export') === 'csv') {
            $rows = $query->get();
            $filename = 'expenses-report-' . now()->format('Y-m-d') . '.csv';

            return response()->stream(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM for Excel & Khmer

                fputcsv($out, ['ID', 'Title', 'Category', 'Amount', 'Expense Date', 'Created By']);

                foreach ($rows as $e) {
                    fputcsv($out, [
                        $e->id,
                        $e->title,
                        $e->category,
                        number_format((float) $e->amount, 2, '.', ''),
                        optional($e->expense_date)->format('Y-m-d') ?? (string) $e->expense_date,
                        $e->creator->name ?? '-',
                    ]);
                }

                fclose($out);
            }, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        $expenses = $query->get();
        $totalExpenses = (float) $expenses->sum('amount');

        return view('expenses.index', compact(
            'expenses',
            'totalExpenses',
            'categories',
            'search',
            'category',
            'fromDate',
            'toDate'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expense_date' => ['required', 'date'],
        ]);

        Expense::create([
            'title' => $validated['title'],
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'expense_date' => $validated['expense_date'],
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'បានកត់ត្រាចំណាយដោយជោគជ័យ។');
    }

    public function destroy(Expense $expense)
    {
        $expense->delete();

        return back()->with('success', 'បានលុបទិន្នន័យចំណាយ។');
    }
}