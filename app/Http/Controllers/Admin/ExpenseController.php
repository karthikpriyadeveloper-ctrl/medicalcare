<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClinicExpense;
use App\Models\ClinicInvoice;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $query = ClinicExpense::query();

        if ($category = trim((string) $request->input('category'))) {
            $query->where('category', $category);
        }

        if ($from = trim((string) $request->input('from'))) {
            $query->where('expense_date', '>=', $from);
        }

        if ($to = trim((string) $request->input('to'))) {
            $query->where('expense_date', '<', Carbon::parse($to)->addDay()->toDateString());
        }

        $expenses = $query->latest('expense_date')->latest('id')->paginate(15)->withQueryString();
        $suppliers = Supplier::query()->select(['id', 'name'])->where('is_active', true)->orderBy('name')->get();

        $monthStart = now()->startOfMonth()->toDateString();
        $agg = ClinicExpense::query()
            ->selectRaw("
                COALESCE(SUM(CASE WHEN expense_date >= ? THEN amount ELSE 0 END), 0) AS month_total,
                COALESCE(SUM(amount), 0) AS all_time_total,
                COALESCE(SUM(CASE WHEN category = 'salary' AND expense_date >= ? THEN amount ELSE 0 END), 0) AS salary_total,
                COUNT(*) AS total_count
            ", [$monthStart, $monthStart])
            ->first();

        $stats = [
            'month_total' => (float) ($agg->month_total ?? 0),
            'all_time_total' => (float) ($agg->all_time_total ?? 0),
            'salary_total' => (float) ($agg->salary_total ?? 0),
            'count' => (int) ($agg->total_count ?? 0),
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
