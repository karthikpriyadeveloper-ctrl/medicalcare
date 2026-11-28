<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PrescriptionStatus;
use App\Http\Controllers\Controller;
use App\Mail\OrderStatusMail;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}
    public function index(Request $request): View
    {
        $query = Order::query()->with(['user', 'payment']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('shipping_name', 'like', "%{$search}%")
                    ->orWhere('shipping_email', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($rxStatus = $request->input('prescription_status')) {
            $query->where('prescription_status', $rxStatus);
        }

        $orders = $query->latest()->paginate(12)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order): View
    {
        $order->load(['user', 'items.product', 'payment', 'payments']);

        return view('admin.orders.show', compact('order'));
    }

    public function invoice(Order $order): View
    {
        $order->load(['items', 'payment']);

        return view('orders.invoice', compact('order'));
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ]);

        $newStatus = OrderStatus::from($validated['status']);

        if ($order->status === OrderStatus::Cancelled && $newStatus !== OrderStatus::Cancelled) {
            return back()->with('error', 'Cancelled orders cannot be reopened once inventory has been restocked.');
        }

        if ($order->status === OrderStatus::Delivered && $newStatus === OrderStatus::Cancelled) {
            return back()->with('error', 'Delivered orders cannot be cancelled.');
        }

        if (in_array($newStatus, [OrderStatus::Shipped, OrderStatus::Delivered], true) && ! $order->canBeDispatched()) {
            return back()->with('error', 'Cannot ship or deliver a prescription-required order before the prescription is verified.');
        }

        DB::transaction(function () use ($order, $newStatus): void {
            $wasCancelled = $order->status === OrderStatus::Cancelled;

            if ($newStatus === OrderStatus::Cancelled && ! $wasCancelled) {
                $this->orderService->restoreStock($order);
            }

            $order->update(['status' => $newStatus]);
        });

        try {
            Mail::to($order->shipping_email)->send(new OrderStatusMail(
                $order->fresh(['items', 'payment']),
                "Order {$newStatus->label()}",
                "Your Medicare Pharmacy order status has been updated to {$newStatus->label()}."
            ));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', "Order {$order->order_number} status updated to {$newStatus->label()}.");
    }

    public function verifyPrescription(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->requires_prescription, 400);

        $validated = $request->validate([
            'prescription_status' => ['required', 'in:verified,rejected'],
            'prescription_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $rxStatus = PrescriptionStatus::from($validated['prescription_status']);

        if (
            $rxStatus === PrescriptionStatus::Rejected
            && in_array($order->status, [OrderStatus::Shipped, OrderStatus::Delivered], true)
        ) {
            return back()->with('error', 'Cannot reject the prescription for an order that has already been shipped or delivered.');
        }

        DB::transaction(function () use ($order, $rxStatus, $validated): void {
            $wasCancelled = $order->status === OrderStatus::Cancelled;
            $nextStatus = $order->status;

            if ($rxStatus === PrescriptionStatus::Rejected) {
                if (! $wasCancelled) {
                    $this->orderService->restoreStock($order);
                }
                $nextStatus = OrderStatus::Cancelled;
            } elseif (
                $rxStatus === PrescriptionStatus::Verified
                && $order->status === OrderStatus::Pending
                && $order->payment_status === PaymentStatus::Paid
            ) {
                $nextStatus = OrderStatus::Processing;
            }

            $order->update([
                'prescription_status' => $rxStatus,
                'prescription_notes' => $validated['prescription_notes'] ?? null,
                'status' => $nextStatus,
            ]);
        });

        try {
            Mail::to($order->shipping_email)->send(new OrderStatusMail(
                $order->fresh(['items', 'payment']),
                "Prescription {$rxStatus->label()}",
                $rxStatus === PrescriptionStatus::Verified
                    ? 'Our licensed pharmacist has verified and approved your prescription. Your order is cleared for dispatch.'
                    : 'Your uploaded prescription could not be verified and the order has been cancelled. Please review the pharmacist note.'
            ));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', "Prescription status marked as {$rxStatus->label()}.");
    }

    public function downloadPrescription(Order $order): StreamedResponse
    {
        abort_unless($order->prescription_file && Storage::disk('local')->exists($order->prescription_file), 404);

        return Storage::disk('local')->download($order->prescription_file);
    }
}
