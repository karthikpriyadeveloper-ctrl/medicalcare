<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Mail\OrderStatusMail;
use App\Models\Order;
use App\Services\RazorpayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private readonly RazorpayService $razorpayService,
    ) {}

    public function razorpay(Order $order): View|RedirectResponse
    {
        Gate::authorize('pay', $order);

        if ($order->status === OrderStatus::Cancelled) {
            return redirect()->route('patient.orders.show', $order)->with('error', 'Cancelled orders cannot be paid.');
        }

        if ($order->payment_status === PaymentStatus::Paid) {
            return redirect()->route('checkout.confirmation', $order)->with('success', 'This order is already paid.');
        }

        $gatewayOrder = $this->razorpayService->createGatewayOrder($order);

        $payment = $order->payment;
        if ($payment) {
            $payment->update([
                'payment_method' => PaymentMethod::Razorpay,
                'gateway_order_id' => $gatewayOrder['id'],
            ]);
        }

        $demoPaymentId = 'pay_test_' . strtoupper(Str::random(12));
        $demoSignature = $this->razorpayService->generateDemoSignature($gatewayOrder['id'], $demoPaymentId);

        return view('shop.razorpay-checkout', [
            'order' => $order,
            'gatewayOrder' => $gatewayOrder,
            'razorpayKeyId' => $this->razorpayService->getKeyId(),
            'razorpayMode' => $this->razorpayService->getMode(),
            'demoPaymentId' => $demoPaymentId,
            'demoSignature' => $demoSignature,
        ]);
    }

    public function verify(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('pay', $order);

        if ($order->payment_status === PaymentStatus::Paid) {
            return redirect()->route('checkout.confirmation', $order)->with('success', 'This order is already paid.');
        }

        $validated = $request->validate([
            'razorpay_order_id' => ['required', 'string', 'max:120'],
            'razorpay_payment_id' => ['required', 'string', 'max:120'],
            'razorpay_signature' => ['required', 'string', 'max:255'],
        ]);

        $payment = $order->payment;
        if (! $payment || $payment->gateway_order_id !== $validated['razorpay_order_id']) {
            return redirect()->route('patient.orders.show', $order)->with('error', 'Invalid gateway order reference.');
        }

        $isValid = $this->razorpayService->verifySignature(
            $validated['razorpay_order_id'],
            $validated['razorpay_payment_id'],
            $validated['razorpay_signature']
        );

        if (! $isValid) {
            $payment->update(['status' => PaymentStatus::Failed]);
            $order->update(['payment_status' => PaymentStatus::Failed]);

            return redirect()->route('payment.razorpay', $order)->with('error', 'Payment signature verification failed. Please retry.');
        }

        DB::transaction(function () use ($order, $payment, $validated): void {
            $payment->update([
                'transaction_id' => $validated['razorpay_payment_id'],
                'gateway_signature' => $validated['razorpay_signature'],
                'status' => PaymentStatus::Paid,
                'paid_at' => now(),
                'payload' => [
                    'gateway' => 'razorpay',
                    'mode' => $this->razorpayService->getMode(),
                    'verified' => true,
                ],
            ]);

            $order->update([
                'payment_status' => PaymentStatus::Paid,
                'status' => $order->requires_prescription ? OrderStatus::Pending : OrderStatus::Processing,
            ]);
        });

        try {
            Mail::to($order->shipping_email)->send(new OrderStatusMail(
                $order->fresh(['items', 'payment']),
                'Payment Confirmed',
                'Your Razorpay payment has been verified successfully and your pharmacy order is confirmed.'
            ));
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()
            ->route('checkout.confirmation', $order)
            ->with('success', 'Payment verified successfully! Your order is confirmed.');
    }

    public function markFailed(Order $order): RedirectResponse
    {
        Gate::authorize('pay', $order);

        DB::transaction(function () use ($order): void {
            if ($order->payment && $order->payment->status !== PaymentStatus::Paid) {
                $order->payment->update(['status' => PaymentStatus::Failed]);
            }
            if ($order->payment_status !== PaymentStatus::Paid) {
                $order->update(['payment_status' => PaymentStatus::Failed]);
            }
        });

        return redirect()->route('patient.orders.show', $order)->with('error', 'Payment was cancelled or marked as failed. You can retry anytime.');
    }
}
