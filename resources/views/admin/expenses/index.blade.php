@extends('layouts.admin')

@section('title', 'Clinic Expenses - Medicare Admin')
@section('page-title', 'Clinic Operating Expenses')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><x-stat-card title="This Month's Expenses" :value="'₹'.number_format($stats['month_total'], 2)" icon="bi-wallet2" color="danger" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card title="Staff Salaries (Month)" :value="'₹'.number_format($stats['salary_total'], 2)" icon="bi-people" color="warning" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card title="All-Time Expenses" :value="'₹'.number_format($stats['all_time_total'], 2)" icon="bi-cash-coin" color="primary" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card title="Total Expense Entries" :value="$stats['count']" icon="bi-journal-check" color="info" /></div>
</div>

<div class="mc-card p-4 mb-4">
    <h5 class="fw-bold mb-3"><i class="bi bi-plus-circle text-primary me-2"></i>Record New Expense</h5>
    <form method="POST" action="{{ route('admin.expenses.store') }}" class="row g-2">
        @csrf
        <div class="col-md-2">
            <select name="category" class="form-select form-select-sm" required>
                @foreach($categories as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3"><input type="text" name="title" class="form-control form-control-sm" placeholder="Expense Title *" required></div>
        <div class="col-md-2">
            <select name="supplier_id" class="form-select form-select-sm">
                <option value="">Supplier (Optional)</option>
                @foreach($suppliers as $sup)
                    <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2"><input type="text" name="vendor_name" class="form-control form-control-sm" placeholder="Vendor / Payee"></div>
        <div class="col-md-1"><input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" placeholder="₹ Amt *" required></div>
        <div class="col-md-2"><input type="date" name="expense_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
        <div class="col-md-2">
            <select name="payment_method" class="form-select form-select-sm" required>
                @foreach($paymentMethods as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3"><input type="text" name="reference_number" class="form-control form-control-sm" placeholder="Bill / UTR / Receipt Ref"></div>
        <div class="col-md-5"><input type="text" name="notes" class="form-control form-control-sm" placeholder="Notes"></div>
        <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm w-100">Record Expense</button></div>
    </form>
</div>

<div class="mc-card p-4">
    <h5 class="fw-bold mb-3">Expense Register</h5>
    @forelse($expenses as $expense)
        <div class="border rounded-3 p-3 mb-2">
            <form method="POST" action="{{ route('admin.expenses.update', $expense) }}" class="row g-2 align-items-center">
                @csrf
                @method('PUT')
                <div class="col-md-2">
                    <div class="small fw-bold text-muted">{{ $expense->expense_number }}</div>
                    <select name="category" class="form-select form-select-sm">
                        @foreach($categories as $key => $label)
                            <option value="{{ $key }}" @selected($expense->category === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3"><input type="text" name="title" value="{{ $expense->title }}" class="form-control form-control-sm" required></div>
                <div class="col-md-2"><input type="text" name="vendor_name" value="{{ $expense->vendor_name }}" class="form-control form-control-sm" placeholder="Vendor"></div>
                <div class="col-md-1"><input type="number" step="0.01" name="amount" value="{{ $expense->amount }}" class="form-control form-control-sm fw-bold" required></div>
                <div class="col-md-2"><input type="date" name="expense_date" value="{{ $expense->expense_date?->format('Y-m-d') }}" class="form-control form-control-sm" required></div>
                <input type="hidden" name="payment_method" value="{{ $expense->payment_method }}">
                <input type="hidden" name="supplier_id" value="{{ $expense->supplier_id }}">
                <div class="col-md-2 d-flex gap-1 justify-content-end">
                    <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                    <button type="submit" form="delete-exp-{{ $expense->id }}" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </div>
            </form>
            <form id="delete-exp-{{ $expense->id }}" method="POST" action="{{ route('admin.expenses.destroy', $expense) }}" onsubmit="return confirm('Delete this expense record?');" class="d-none">
                @csrf
                @method('DELETE')
            </form>
        </div>
    @empty
        <p class="text-muted small mb-0">No expenses recorded yet.</p>
    @endforelse
    <div class="mt-3">{{ $expenses->links() }}</div>
</div>
@endsection
