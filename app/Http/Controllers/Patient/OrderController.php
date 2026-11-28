<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Mail\OrderStatusMail;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function index(Request $request): View
    {
        $orders = $request->user()
            ->orders()
            ->with(['items', 'payment'])
            ->latest()
            ->paginate(10);

        return view('patient.orders', compact('orders'));
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load(['items.product', 'payments']);

        return view('patient.order-show', compact('order'));
    }

    public function invoice(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load(['items', 'payment']);

        return view('orders.invoice', compact('order'));
    }

    public function cancel(Order $order): RedirectResponse
    {
        Gate::authorize('cancel', $order);

        try {
            $cancelledOrder = $this->orderService->cancelOrder($order);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        try {
            Mail::to($cancelledOrder->shipping_email)->send(new OrderStatusMail(
                $cancelledOrder,
                'Order Cancelled',
                'Your pharmacy order has been cancelled as requested and item inventory has been released.'
            ));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', "Order {$order->order_number} has been cancelled.");
    }

    public function downloadPrescription(Order $order): StreamedResponse
    {
        Gate::authorize('viewPrescription', $order);

        abort_unless($order->prescription_file && Storage::disk('local')->exists($order->prescription_file), 404);

        return Storage::disk('local')->download($order->prescription_file);
    }
}
