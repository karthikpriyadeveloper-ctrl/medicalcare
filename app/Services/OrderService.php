<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PrescriptionStatus;
use App\Enums\ProductStatus;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class OrderService
{
    public function __construct(
        private readonly CartService $cartService,
    ) {}

    /**
     * Place an order inside an atomic DB transaction with stock locking & prescription checks.
     *
     * @param  array<string, mixed>  $data
     */
    public function createOrderFromCart(
        User $user,
        Cart $cart,
        array $data,
        ?UploadedFile $prescriptionFile = null
    ): Order {
        $cart->load('items.product');

        if ($cart->items->isEmpty()) {
            throw new InvalidArgumentException('Your cart is empty.');
        }

        $requiresPrescription = $cart->requiresPrescription();

        if ($requiresPrescription && ! $prescriptionFile) {
            throw new InvalidArgumentException('Your cart contains prescription-only products. Please upload a valid doctor prescription.');
        }

        if ($requiresPrescription && empty($data['prescription_reference'])) {
            throw new InvalidArgumentException('Please provide the prescribing doctor name or prescription reference number.');
        }

        $storedPrescriptionPath = null;
        if ($prescriptionFile) {
            $storedPrescriptionPath = $prescriptionFile->store('prescriptions/' . $user->id, 'local');
        }

        try {
            return DB::transaction(function () use ($user, $cart, $data, $storedPrescriptionPath): Order {
                $subtotal = 0.0;
                $itemCount = 0;
                $requiresPrescription = false;
                $lockedItems = [];

                foreach ($cart->items as $cartItem) {
                    $product = Product::query()->lockForUpdate()->find($cartItem->product_id);

                    if (! $product || $product->status !== ProductStatus::Active) {
                        throw new InvalidArgumentException("Product \"{$cartItem->product?->name}\" is no longer available.");
                    }

                    if ($product->stock_quantity < $cartItem->quantity) {
                        throw new InvalidArgumentException("Insufficient stock for \"{$product->name}\". Available: {$product->stock_quantity}.");
                    }

                    $unitPrice = $product->effective_price;
                    $subtotal += round($unitPrice * $cartItem->quantity, 2);
                    $itemCount += $cartItem->quantity;
                    $requiresPrescription = $requiresPrescription || $product->requires_prescription;

                    $lockedItems[] = [
                        'product' => $product,
                        'quantity' => $cartItem->quantity,
                        'unit_price' => $unitPrice,
                    ];
                }

                $totals = $this->cartService->calculateTotalsFromSubtotal($subtotal, $requiresPrescription, $itemCount);
                $paymentMethod = PaymentMethod::from((string) $data['payment_method']);

                $order = Order::query()->create([
                    'order_number' => 'ORD-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
                    'user_id' => $user->id,
                    'address_id' => $data['address_id'] ?? null,
                    'shipping_name' => $data['shipping_name'],
                    'shipping_email' => $data['shipping_email'],
                    'shipping_phone' => $data['shipping_phone'],
                    'shipping_address' => $data['shipping_address'],
                    'shipping_city' => $data['shipping_city'],
                    'shipping_state' => $data['shipping_state'],
                    'shipping_postal_code' => $data['shipping_postal_code'],
                    'subtotal' => $totals['subtotal'],
                    'shipping_cost' => $totals['shipping'],
                    'tax_amount' => $totals['tax'],
                    'total_amount' => $totals['total'],
                    'status' => OrderStatus::Pending,
                    'payment_method' => $paymentMethod,
                    'payment_status' => PaymentStatus::Pending,
                    'requires_prescription' => $requiresPrescription,
                    'prescription_file' => $storedPrescriptionPath,
                    'prescription_reference' => $data['prescription_reference'] ?? null,
                    'prescription_status' => $requiresPrescription
                        ? PrescriptionStatus::PendingVerification
                        : PrescriptionStatus::NotRequired,
                    'notes' => $data['notes'] ?? null,
                ]);

                foreach ($lockedItems as $entry) {
                    /** @var Product $product */
                    $product = $entry['product'];
                    $quantity = (int) $entry['quantity'];
                    $unitPrice = (float) $entry['unit_price'];

                    OrderItem::query()->create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'product_sku' => $product->sku,
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'total_price' => round($unitPrice * $quantity, 2),
                        'requires_prescription' => $product->requires_prescription,
                    ]);

                    $newStock = max(0, $product->stock_quantity - $quantity);
                    $product->update([
                        'stock_quantity' => $newStock,
                        'status' => $newStock === 0 ? ProductStatus::OutOfStock : $product->status,
                    ]);
                }

                Payment::query()->create([
                    'order_id' => $order->id,
                    'user_id' => $user->id,
                    'payment_method' => $paymentMethod,
                    'transaction_id' => $paymentMethod === PaymentMethod::CashOnDelivery
                        ? 'COD-' . strtoupper(Str::random(10))
                        : null,
                    'amount' => $order->total_amount,
                    'currency' => 'INR',
                    'status' => PaymentStatus::Pending,
                ]);

                $this->cartService->clearCart($cart);

                return $order->load(['items', 'payment']);
            });
        } catch (Throwable $e) {
            if ($storedPrescriptionPath && Storage::disk('local')->exists($storedPrescriptionPath)) {
                Storage::disk('local')->delete($storedPrescriptionPath);
            }

            throw $e;
        }
    }

    /**
     * Restore inventory for all items on an order when it transitions to cancelled.
     */
    public function restoreStock(Order $order): void
    {
        $order->loadMissing('items');

        foreach ($order->items as $item) {
            if (! $item->product_id) {
                continue;
            }

            $product = Product::query()->lockForUpdate()->find($item->product_id);

            if (! $product) {
                continue;
            }

            $newStock = $product->stock_quantity + $item->quantity;
            $product->update([
                'stock_quantity' => $newStock,
                'status' => $product->status === ProductStatus::OutOfStock && $newStock > 0
                    ? ProductStatus::Active
                    : $product->status,
            ]);
        }
    }

    /**
     * Atomically cancel a non-cancelled order and restore product stock.
     */
    public function cancelOrder(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->status === OrderStatus::Cancelled) {
                return $lockedOrder;
            }

            if ($lockedOrder->status === OrderStatus::Delivered) {
                throw new InvalidArgumentException('Delivered orders cannot be cancelled.');
            }

            $this->restoreStock($lockedOrder);
            $lockedOrder->update(['status' => OrderStatus::Cancelled]);

            return $lockedOrder->fresh(['items', 'payment']);
        });
    }
}
