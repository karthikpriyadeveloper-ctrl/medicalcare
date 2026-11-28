<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PrescriptionStatus;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\RazorpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EcommerceAndPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_operations_and_cod_checkout_decrement_stock(): void
    {
        $this->seed();

        $patient = User::query()->where('email', 'patient@medicareclinic.com')->firstOrFail();
        $product = Product::query()->where('requires_prescription', false)->firstOrFail();
        $initialStock = $product->stock_quantity;

        $this->actingAs($patient)->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertRedirect();

        $cartItem = CartItem::query()->where('product_id', $product->id)->firstOrFail();

        $this->actingAs($patient)->patch(route('cart.update', $cartItem), [
            'quantity' => 3,
        ])->assertRedirect();

        $this->assertSame(3, $cartItem->fresh()->quantity);

        $checkoutResponse = $this->actingAs($patient)->post(route('checkout.store'), [
            'shipping_name' => $patient->name,
            'shipping_email' => $patient->email,
            'shipping_phone' => '+91 98200 20002',
            'shipping_address' => '42 Lotus Residency',
            'shipping_city' => 'Bengaluru',
            'shipping_state' => 'Karnataka',
            'shipping_postal_code' => '560001',
            'payment_method' => PaymentMethod::CashOnDelivery->value,
        ]);

        $order = Order::query()->latest('id')->firstOrFail();
        $checkoutResponse->assertRedirect(route('checkout.confirmation', $order));

        $this->assertSame($initialStock - 3, $product->fresh()->stock_quantity);
        $this->assertSame(PrescriptionStatus::NotRequired, $order->prescription_status);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertSame(0, CartItem::query()->count());
    }

    public function test_prescription_only_product_blocks_checkout_without_prescription_and_blocks_shipping_until_verified(): void
    {
        Storage::fake('local');
        $this->seed();

        $admin = User::query()->where('email', 'admin@medicareclinic.com')->firstOrFail();
        $patient = User::query()->where('email', 'patient@medicareclinic.com')->firstOrFail();
        $rxProduct = Product::query()->where('requires_prescription', true)->firstOrFail();

        $this->actingAs($patient)->post(route('cart.add'), [
            'product_id' => $rxProduct->id,
            'quantity' => 1,
        ])->assertRedirect();

        // Attempt checkout without prescription upload -> must fail validation
        $this->actingAs($patient)->post(route('checkout.store'), [
            'shipping_name' => $patient->name,
            'shipping_email' => $patient->email,
            'shipping_phone' => '+91 98200 20002',
            'shipping_address' => '42 Lotus Residency',
            'shipping_city' => 'Bengaluru',
            'shipping_state' => 'Karnataka',
            'shipping_postal_code' => '560001',
            'payment_method' => PaymentMethod::Razorpay->value,
        ])->assertSessionHasErrors(['prescription_file', 'prescription_reference']);

        // Checkout with valid prescription upload succeeds and routes to Razorpay
        $file = UploadedFile::fake()->create('rx-doc.pdf', 150, 'application/pdf');
        $response = $this->actingAs($patient)->post(route('checkout.store'), [
            'shipping_name' => $patient->name,
            'shipping_email' => $patient->email,
            'shipping_phone' => '+91 98200 20002',
            'shipping_address' => '42 Lotus Residency',
            'shipping_city' => 'Bengaluru',
            'shipping_state' => 'Karnataka',
            'shipping_postal_code' => '560001',
            'payment_method' => PaymentMethod::Razorpay->value,
            'prescription_reference' => 'Dr. Ananya Rao - RX-8891',
            'prescription_file' => $file,
        ]);

        $order = Order::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('payment.razorpay', $order));
        $this->assertTrue($order->requires_prescription);
        $this->assertSame(PrescriptionStatus::PendingVerification, $order->prescription_status);
        Storage::disk('local')->assertExists($order->prescription_file);

        // Razorpay test checkout & signature verification
        $this->actingAs($patient)->get(route('payment.razorpay', $order))->assertOk();
        $order->refresh();
        $gatewayOrderId = $order->payment->gateway_order_id;
        $paymentId = 'pay_test_123456';
        $validSignature = app(RazorpayService::class)->generateDemoSignature($gatewayOrderId, $paymentId);

        // Invalid signature must fail
        $this->actingAs($patient)->post(route('payment.razorpay.verify', $order), [
            'razorpay_order_id' => $gatewayOrderId,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => 'tampered_signature',
        ])->assertRedirect(route('payment.razorpay', $order));
        $this->assertSame(PaymentStatus::Failed, $order->fresh()->payment_status);

        // Valid signature succeeds
        $this->actingAs($patient)->post(route('payment.razorpay.verify', $order), [
            'razorpay_order_id' => $gatewayOrderId,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $validSignature,
        ])->assertRedirect(route('checkout.confirmation', $order));
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);

        // Admin cannot ship before prescription is verified
        $this->actingAs($admin)->patch(route('admin.orders.status', $order), [
            'status' => OrderStatus::Shipped->value,
        ])->assertSessionHas('error');
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);

        // Admin verifies prescription, then ships order
        $this->actingAs($admin)->patch(route('admin.orders.prescription.verify', $order), [
            'prescription_status' => 'verified',
            'prescription_notes' => 'Prescription verified by pharmacist.',
        ])->assertRedirect();

        $this->actingAs($admin)->patch(route('admin.orders.status', $order), [
            'status' => OrderStatus::Shipped->value,
        ])->assertRedirect();

        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);
    }
}
