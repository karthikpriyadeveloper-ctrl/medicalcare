<?php

namespace App\Services;

use App\Enums\ProductStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use InvalidArgumentException;

class CartService
{
    /**
     * Lightweight read-only cart item count without creating empty cart rows or eager-loading products.
     */
    public function getCartItemCount(): int
    {
        $cartIds = [];

        if (Auth::check()) {
            $cartIds = Cart::query()
                ->where('user_id', Auth::id())
                ->pluck('id')
                ->all();
        } else {
            $sessionId = Session::getId();
            if ($sessionId !== '') {
                $cartIds = Cart::query()
                    ->whereNull('user_id')
                    ->where('session_id', $sessionId)
                    ->pluck('id')
                    ->all();
            }
        }

        if ($cartIds === []) {
            return 0;
        }

        return (int) CartItem::query()
            ->whereIn('cart_id', $cartIds)
            ->sum('quantity');
    }

    public function getCart(): Cart
    {
        $sessionId = Session::getId();

        if (Auth::check()) {
            $user = Auth::user();
            $cart = Cart::query()->firstOrCreate(['user_id' => $user->id]);

            $guestCart = Cart::query()
                ->whereNull('user_id')
                ->where('session_id', $sessionId)
                ->with('items')
                ->first();

            if ($guestCart) {
                $this->mergeGuestCartItems($cart, $guestCart);
            }

            return $cart->load(['items.product.category']);
        }

        $cart = Cart::query()->firstOrCreate(
            ['session_id' => $sessionId, 'user_id' => null]
        );

        return $cart->load(['items.product.category']);
    }

    public function mergeSessionCartToUser(User $user, string $previousSessionId): void
    {
        $guestCart = Cart::query()
            ->whereNull('user_id')
            ->where('session_id', $previousSessionId)
            ->with('items.product')
            ->first();

        if (! $guestCart) {
            return;
        }

        $userCart = Cart::query()->firstOrCreate(['user_id' => $user->id]);

        $this->mergeGuestCartItems($userCart, $guestCart);
    }

    private function mergeGuestCartItems(Cart $targetCart, Cart $guestCart): void
    {
        $guestCart->loadMissing('items.product');

        foreach ($guestCart->items as $guestItem) {
            $product = $guestItem->product;

            if (! $product || $product->status !== ProductStatus::Active || $product->stock_quantity <= 0) {
                continue;
            }

            $existing = $targetCart->items()->where('product_id', $guestItem->product_id)->first();
            $desiredQuantity = ($existing?->quantity ?? 0) + $guestItem->quantity;
            $cappedQuantity = min($desiredQuantity, $product->stock_quantity);

            if ($cappedQuantity <= 0) {
                continue;
            }

            if ($existing) {
                $existing->update(['quantity' => $cappedQuantity]);
            } else {
                $targetCart->items()->create([
                    'product_id' => $guestItem->product_id,
                    'quantity' => $cappedQuantity,
                ]);
            }
        }

        $guestCart->delete();
    }

    public function addItem(Product $product, int $quantity = 1): CartItem
    {
        if ($product->status !== ProductStatus::Active || $product->stock_quantity <= 0) {
            throw new InvalidArgumentException('This product is currently out of stock.');
        }

        $cart = $this->getCart();
        $item = $cart->items()->where('product_id', $product->id)->first();
        $newQuantity = ($item?->quantity ?? 0) + max(1, $quantity);

        if ($newQuantity > $product->stock_quantity) {
            throw new InvalidArgumentException("Only {$product->stock_quantity} unit(s) available in stock.");
        }

        if ($item) {
            $item->update(['quantity' => $newQuantity]);

            return $item->fresh('product');
        }

        return $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => $newQuantity,
        ]);
    }

    public function updateItemQuantity(CartItem $item, int $quantity): void
    {
        $cart = $this->getCart();

        if ($item->cart_id !== $cart->id) {
            throw new InvalidArgumentException('Unauthorized cart operation.');
        }

        if ($quantity <= 0) {
            $item->delete();

            return;
        }

        $product = $item->product;
        if (! $product || $product->status !== ProductStatus::Active) {
            throw new InvalidArgumentException('Product is no longer available.');
        }

        if ($quantity > $product->stock_quantity) {
            throw new InvalidArgumentException("Only {$product->stock_quantity} unit(s) available in stock.");
        }

        $item->update(['quantity' => $quantity]);
    }

    public function removeItem(CartItem $item): void
    {
        $cart = $this->getCart();

        if ($item->cart_id !== $cart->id) {
            throw new InvalidArgumentException('Unauthorized cart operation.');
        }

        $item->delete();
    }

    public function clearCart(?Cart $cart = null): void
    {
        $target = $cart ?? $this->getCart();
        $target->items()->delete();
    }

    /**
     * @return array{subtotal: float, shipping: float, tax: float, total: float, requires_prescription: bool, item_count: int}
     */
    public function calculateTotals(?Cart $cart = null): array
    {
        $target = ($cart ?? $this->getCart())->loadMissing('items.product');

        return $this->calculateTotalsFromSubtotal(
            round($target->subtotal, 2),
            $target->requiresPrescription(),
            $target->total_items
        );
    }

    /**
     * @return array{subtotal: float, shipping: float, tax: float, total: float, requires_prescription: bool, item_count: int}
     */
    public function calculateTotalsFromSubtotal(float $subtotal, bool $requiresPrescription, int $itemCount): array
    {
        $subtotal = round($subtotal, 2);

        $shippingFee = (float) WebsiteSetting::getValue('shipping_fee', '50.00');
        $freeThreshold = (float) WebsiteSetting::getValue('free_shipping_threshold', '1500.00');
        $taxRate = (float) WebsiteSetting::getValue('tax_rate', '5');

        $shipping = $subtotal <= 0 || $subtotal >= $freeThreshold ? 0.00 : $shippingFee;
        $tax = round($subtotal * ($taxRate / 100), 2);
        $total = round($subtotal + $shipping + $tax, 2);

        return [
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'tax' => $tax,
            'total' => $total,
            'requires_prescription' => $requiresPrescription,
            'item_count' => $itemCount,
        ];
    }
}
