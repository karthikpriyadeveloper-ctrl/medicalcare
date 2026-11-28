<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Http\Requests\CheckoutRequest;
use App\Mail\OrderStatusMail;
use App\Models\Order;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use InvalidArgumentException;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly OrderService $orderService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $cart = $this->cartService->getCart();

        if ($cart->items->isEmpty()) {
            return redirect()->route('shop.index')->with('error', 'Your cart is empty. Add medical products before checkout.');
        }

        $totals = $this->cartService->calculateTotals($cart);
        $addresses = $request->user()->addresses()->orderByDesc('is_default')->get();
        $defaultAddress = $addresses->firstWhere('is_default', true) ?? $addresses->first();

        return view('shop.checkout', compact('cart', 'totals', 'addresses', 'defaultAddress'));
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $cart = $this->cartService->getCart();
        $data = $request->validated();

        if (! empty($data['address_id'])) {
            $ownsAddress = $request->user()->addresses()->where('id', $data['address_id'])->exists();
            if (! $ownsAddress) {
                $data['address_id'] = null;
            }
        }

        try {
            $order = $this->orderService->createOrderFromCart(
                $request->user(),
                $cart,
                $data,
                $request->file('prescription_file')
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        try {
            Mail::to($order->shipping_email)->send(new OrderStatusMail(
                $order,
                'Order Received',
                'Thank you for ordering from Medicare Pharmacy. We have received your order and will keep you updated on fulfillment.'
            ));
        } catch (\Throwable $e) {
            report($e);
        }

        if ($order->payment_method === PaymentMethod::Razorpay) {
            return redirect()->route('payment.razorpay', $order);
        }

        return redirect()
            ->route('checkout.confirmation', $order)
            ->with('success', 'Order placed successfully!');
    }

    public function confirmation(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load(['items', 'payment']);

        return view('shop.order-confirmation', compact('order'));
    }
}
