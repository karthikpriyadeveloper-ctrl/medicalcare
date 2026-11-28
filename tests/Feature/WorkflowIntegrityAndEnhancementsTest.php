<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PrescriptionStatus;
use App\Enums\ProductStatus;
use App\Mail\AppointmentStatusMail;
use App\Mail\ContactReplyMail;
use App\Mail\OrderStatusMail;
use App\Models\Address;
use App\Models\Appointment;
use App\Models\Cart;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Doctor;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkflowIntegrityAndEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_prescription_rejection_restores_stock_blocks_payment_and_prevents_reopening(): void
    {
        Mail::fake();
        Storage::fake('local');
        $this->seed();

        $admin = User::query()->where('email', 'admin@medicareclinic.com')->firstOrFail();
        $patient = User::query()->where('email', 'patient@medicareclinic.com')->firstOrFail();
        $rxProduct = Product::query()->where('requires_prescription', true)->firstOrFail();
        $initialStock = $rxProduct->stock_quantity;

        $this->actingAs($patient)->post(route('cart.add'), [
            'product_id' => $rxProduct->id,
            'quantity' => 2,
        ])->assertRedirect();

        $this->actingAs($patient)->post(route('checkout.store'), [
            'shipping_name' => $patient->name,
            'shipping_email' => $patient->email,
            'shipping_phone' => '+91 98200 20002',
            'shipping_address' => '42 Lotus Residency',
            'shipping_city' => 'Bengaluru',
            'shipping_state' => 'Karnataka',
            'shipping_postal_code' => '560001',
            'payment_method' => PaymentMethod::Razorpay->value,
            'prescription_reference' => 'Dr. Ananya Rao - RX-9921',
            'prescription_file' => UploadedFile::fake()->create('rx.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame($initialStock - 2, $rxProduct->fresh()->stock_quantity);

        // Admin rejects prescription -> order cancelled and stock restored
        $this->actingAs($admin)->patch(route('admin.orders.prescription.verify', $order), [
            'prescription_status' => 'rejected',
            'prescription_notes' => 'Prescription image is unreadable.',
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame(PrescriptionStatus::Rejected, $order->prescription_status);
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame($initialStock, $rxProduct->fresh()->stock_quantity);

        // Cancelled order cannot be paid by patient
        $this->actingAs($patient)->get(route('payment.razorpay', $order))->assertForbidden();

        // Admin cannot reopen a cancelled order
        $this->actingAs($admin)->patch(route('admin.orders.status', $order), [
            'status' => OrderStatus::Processing->value,
        ])->assertSessionHas('error');
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);

        Mail::assertSent(OrderStatusMail::class, 2);
    }

    public function test_patient_can_cancel_pending_order_and_view_printable_invoice(): void
    {
        Mail::fake();
        $this->seed();

        $admin = User::query()->where('email', 'admin@medicareclinic.com')->firstOrFail();
        $patient = User::query()->where('email', 'patient@medicareclinic.com')->firstOrFail();
        $otherPatient = User::query()->where('email', 'priya@medicareclinic.com')->firstOrFail();
        $product = Product::query()->where('requires_prescription', false)->firstOrFail();
        $initialStock = $product->stock_quantity;

        $this->actingAs($patient)->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertRedirect();

        $this->actingAs($patient)->post(route('checkout.store'), [
            'shipping_name' => $patient->name,
            'shipping_email' => $patient->email,
            'shipping_phone' => '+91 98200 20002',
            'shipping_address' => '42 Lotus Residency',
            'shipping_city' => 'Bengaluru',
            'shipping_state' => 'Karnataka',
            'shipping_postal_code' => '560001',
            'payment_method' => PaymentMethod::CashOnDelivery->value,
        ])->assertRedirect();

        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame($initialStock - 2, $product->fresh()->stock_quantity);

        // Authorized invoice views work; unauthorized patient blocked
        $this->actingAs($patient)->get(route('patient.orders.invoice', $order))
            ->assertOk()
            ->assertSee($order->order_number);
        $this->actingAs($admin)->get(route('admin.orders.invoice', $order))
            ->assertOk()
            ->assertSee($order->order_number);
        $this->actingAs($otherPatient)->get(route('patient.orders.invoice', $order))
            ->assertForbidden();

        // Other patient cannot cancel
        $this->actingAs($otherPatient)->patch(route('patient.orders.cancel', $order))
            ->assertForbidden();

        // Owner cancels pending order -> stock restored
        $this->actingAs($patient)->patch(route('patient.orders.cancel', $order))
            ->assertRedirect();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame($initialStock, $product->fresh()->stock_quantity);
        Mail::assertSent(OrderStatusMail::class, 2);
    }

    public function test_patient_can_edit_address_and_deleting_default_promotes_another(): void
    {
        $patient = User::factory()->create();

        $this->actingAs($patient)->post(route('patient.addresses.store'), [
            'label' => 'Home',
            'full_name' => $patient->name,
            'phone' => '+91 90000 11111',
            'address_line_1' => '10 Main Street',
            'city' => 'Chennai',
            'state' => 'Tamil Nadu',
            'postal_code' => '600001',
            'country' => 'India',
        ])->assertRedirect();

        $firstAddress = Address::query()->where('user_id', $patient->id)->firstOrFail();
        $this->assertTrue($firstAddress->is_default);

        $this->actingAs($patient)->put(route('patient.addresses.update', $firstAddress), [
            'label' => 'Primary Home',
            'full_name' => $patient->name,
            'phone' => '+91 90000 11111',
            'address_line_1' => '22 Updated Street',
            'city' => 'Chennai',
            'state' => 'Tamil Nadu',
            'postal_code' => '600002',
            'country' => 'India',
            'is_default' => 1,
        ])->assertRedirect();

        $this->assertSame('Primary Home', $firstAddress->fresh()->label);
        $this->assertSame('22 Updated Street', $firstAddress->fresh()->address_line_1);

        $this->actingAs($patient)->post(route('patient.addresses.store'), [
            'label' => 'Office',
            'full_name' => $patient->name,
            'phone' => '+91 90000 22222',
            'address_line_1' => '88 IT Corridor',
            'city' => 'Chennai',
            'state' => 'Tamil Nadu',
            'postal_code' => '600096',
            'country' => 'India',
        ])->assertRedirect();

        $secondAddress = Address::query()->where('label', 'Office')->firstOrFail();
        $this->assertFalse($secondAddress->is_default);

        // Delete default address -> second address automatically becomes default
        $this->actingAs($patient)->delete(route('patient.addresses.destroy', $firstAddress))
            ->assertRedirect();

        $this->assertTrue($secondAddress->fresh()->is_default);
    }

    public function test_admin_cannot_reactivate_conflicting_cancelled_appointment_and_sends_emails(): void
    {
        Mail::fake();
        $this->seed();

        $admin = User::query()->where('email', 'admin@medicareclinic.com')->firstOrFail();
        $patientOne = User::query()->where('email', 'patient@medicareclinic.com')->firstOrFail();
        $patientTwo = User::query()->where('email', 'priya@medicareclinic.com')->firstOrFail();
        $doctor = Doctor::query()->where('specialization', 'Cardiology')->firstOrFail();
        $nextMonday = Carbon::now()->next(Carbon::MONDAY)->toDateString();

        $this->actingAs($patientOne)->post(route('appointments.store'), [
            'doctor_id' => $doctor->id,
            'specialization' => $doctor->specialization,
            'appointment_date' => $nextMonday,
            'appointment_time' => '11:00:00',
            'patient_name' => $patientOne->name,
            'patient_email' => $patientOne->email,
            'patient_phone' => '+91 98200 20002',
            'symptoms' => 'Palpitations and fatigue.',
        ])->assertRedirect();

        $firstAppointment = Appointment::query()->latest('id')->firstOrFail();

        // Patient 1 cancels, Patient 2 books the freed slot
        $this->actingAs($patientOne)->patch(route('patient.appointments.cancel', $firstAppointment))
            ->assertRedirect();

        $this->actingAs($patientTwo)->post(route('appointments.store'), [
            'doctor_id' => $doctor->id,
            'specialization' => $doctor->specialization,
            'appointment_date' => $nextMonday,
            'appointment_time' => '11:00:00',
            'patient_name' => $patientTwo->name,
            'patient_email' => $patientTwo->email,
            'patient_phone' => '+91 98300 30003',
            'symptoms' => 'Annual heart checkup.',
        ])->assertRedirect();

        $secondAppointment = Appointment::query()->latest('id')->firstOrFail();

        // Admin cannot reactivate first appointment due to slot conflict
        $this->actingAs($admin)->patch(route('admin.appointments.status', $firstAppointment), [
            'status' => AppointmentStatus::Confirmed->value,
        ])->assertSessionHas('error');
        $this->assertSame(AppointmentStatus::Cancelled, $firstAppointment->fresh()->status);

        // Admin updates second appointment with clinical notes
        $this->actingAs($admin)->patch(route('admin.appointments.status', $secondAppointment), [
            'status' => AppointmentStatus::Confirmed->value,
            'notes' => 'Please bring previous ECG reports.',
        ])->assertRedirect();

        $this->assertSame('Please bring previous ECG reports.', $secondAppointment->fresh()->notes);
        $this->actingAs($patientTwo)->get(route('patient.appointments'))
            ->assertOk()
            ->assertSee('Please bring previous ECG reports.');

        Mail::assertSent(AppointmentStatusMail::class, 3);
    }

    public function test_admin_safeguards_category_order_preservation_contact_reply_mail_and_cart_merge_cap(): void
    {
        Mail::fake();
        $this->seed();

        $admin = User::query()->where('email', 'admin@medicareclinic.com')->firstOrFail();
        $patient = User::query()->where('email', 'patient@medicareclinic.com')->firstOrFail();

        // Doctor with active seeded appointment cannot be deleted
        $bookedDoctor = Appointment::query()->firstOrFail()->doctor;
        $this->actingAs($admin)->delete(route('admin.doctors.destroy', $bookedDoctor))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('doctors', ['id' => $bookedDoctor->id]);

        // Category update preserves sort_order when omitted
        $category = Category::query()->where('sort_order', '>', 0)->firstOrFail();
        $originalSortOrder = $category->sort_order;
        $this->actingAs($admin)->put(route('admin.categories.update', $category), [
            'name' => $category->name,
            'icon' => $category->icon,
            'is_active' => 1,
        ])->assertRedirect();
        $this->assertSame($originalSortOrder, $category->fresh()->sort_order);

        // Contact reply triggers ContactReplyMail
        $message = ContactMessage::query()->firstOrFail();
        $this->actingAs($admin)->patch(route('admin.messages.update', $message), [
            'status' => 'replied',
            'admin_reply' => 'Yes, we offer corporate packages for 25+ employees.',
        ])->assertRedirect();
        Mail::assertSent(ContactReplyMail::class, 1);

        // Cart merge caps combined quantity to available stock
        $product = Product::query()->where('status', ProductStatus::Active)->firstOrFail();
        $product->update(['stock_quantity' => 5]);

        $userCart = Cart::query()->create(['user_id' => $patient->id]);
        $userCart->items()->create(['product_id' => $product->id, 'quantity' => 4]);

        $guestCart = Cart::query()->create(['user_id' => null, 'session_id' => 'guest-session-test']);
        $guestCart->items()->create(['product_id' => $product->id, 'quantity' => 4]);

        app(CartService::class)->mergeSessionCartToUser($patient, 'guest-session-test');
        $this->assertSame(5, $userCart->fresh()->items()->where('product_id', $product->id)->value('quantity'));

        // Product with stock 0 set as active auto-syncs to OutOfStock
        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'category_id' => $product->category_id,
            'name' => $product->name,
            'sku' => $product->sku,
            'description' => $product->description,
            'price' => $product->price,
            'stock_quantity' => 0,
            'status' => ProductStatus::Active->value,
        ])->assertRedirect();
        $this->assertSame(ProductStatus::OutOfStock, $product->fresh()->status);

        // Admin views for patient details and order details render cleanly
        $order = Order::query()->firstOrFail();
        $this->actingAs($admin)->get(route('admin.patients.show', $patient))->assertOk()->assertSee('Saved Addresses');
        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertOk()->assertSee('Payment Details');
    }
}
