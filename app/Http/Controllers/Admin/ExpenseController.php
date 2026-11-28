<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClinicExpense;
use App\Models\ClinicInvoice;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $query = ClinicExpense::query()->with(['supplier', 'recorder']);

        if ($category = trim((string) $request->input('category'))) {
            $query->where('category', $category);
        }

        if ($from = trim((string) $request->input('from'))) {
            $query->whereDate('expense_date', '>=', $from);
        }

        if ($to = trim((string) $request->input('to'))) {
            $query->whereDate('expense_date', '<=', $to);
        }

        $expenses = $query->latest('expense_date')->latest('id')->paginate(15)->withQueryString();
        $suppliers = Supplier::query()->where('is_active', true)->orderBy('name')->get();

        $monthStart = now()->startOfMonth()->toDateString();
        $stats = [
            'month_total' => (float) ClinicExpense::query()->whereDate('expense_date', '>=', $monthStart)->sum('amount'),
            'all_time_total' => (float) ClinicExpense::query()->sum('amount'),
            'salary_total' => (float) ClinicExpense::query()->where('category', 'salary')->whereDate('expense_date', '>=', $monthStart)->sum('amount'),
            'count' => ClinicExpense::query()->count(),
        ];

        return view('admin.expenses.index', [
            'expenses' => $expenses,
            'suppliers' => $suppliers,
            'stats' => $stats,
            'categories' => ClinicExpense::CATEGORIES,
            'paymentMethods' => ClinicInvoice::PAYMENT_METHODS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', Rule::in(array_keys(ClinicExpense::CATEGORIES))],
            'title' => ['required', 'string', 'max:180'],
            'vendor_name' => ['nullable', 'string', 'max:150'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expense_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', Rule::in(array_keys(ClinicInvoice::PAYMENT_METHODS))],
            'reference_number' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! empty($validated['supplier_id']) && empty($validated['vendor_name'])) {
            $validated['vendor_name'] = Supplier::query()->find($validated['supplier_id'])?->name;
        }

        ClinicExpense::query()->create(array_merge($validated, [
            'recorded_by' => $request->user()?->id,
        ]));

        return back()->with('success', 'Clinic expense recorded.');
    }

    public function update(Request $request, ClinicExpense $expense): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', Rule::in(array_keys(ClinicExpense::CATEGORIES))],
            'title' => ['required', 'string', 'max:180'],
            'vendor_name' => ['nullable', 'string', 'max:150'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expense_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', Rule::in(array_keys(ClinicInvoice::PAYMENT_METHODS))],
            'reference_number' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $expense->update($validated);

        return back()->with('success', "Expense {$expense->expense_number} updated.");
    }

    public function destroy(ClinicExpense $expense): RedirectResponse
    {
        $number = $expense->expense_number;
        $expense->delete();

        return back()->with('success', "Expense {$number} deleted.");
    }
}
