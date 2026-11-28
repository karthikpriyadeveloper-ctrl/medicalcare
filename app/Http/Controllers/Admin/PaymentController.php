<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $query = Payment::query()->with(['order', 'user']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('transaction_id', 'like', "%{$search}%")
                    ->orWhere('gateway_order_id', 'like', "%{$search}%")
                    ->orWhereHas('order', fn ($oq) => $oq->where('order_number', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $payments = $query->latest()->paginate(12)->withQueryString();
        $paidTotal = (float) Payment::query()->where('status', PaymentStatus::Paid)->sum('amount');

        return view('admin.payments.index', compact('payments', 'paidTotal'));
    }

    public function updateStatus(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(PaymentStatus::class)],
        ]);

        $newStatus = PaymentStatus::from($validated['status']);

        DB::transaction(function () use ($payment, $newStatus): void {
            $payment->update([
                'status' => $newStatus,
                'paid_at' => $newStatus === PaymentStatus::Paid ? ($payment->paid_at ?? now()) : $payment->paid_at,
            ]);

            if ($payment->order) {
                $payment->order->update(['payment_status' => $newStatus]);
            }
        });

        return back()->with('success', 'Payment status updated.');
    }
}
