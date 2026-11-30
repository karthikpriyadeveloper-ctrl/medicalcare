@extends('layouts.app')

@section('title', 'Checkout - Medicare Pharmacy')

@section('content')
<x-page-header
    title="Secure Checkout"
    subtitle="Confirm your shipping details, prescription authorization, and payment preference."
    :breadcrumbs="['Cart' => route('cart.index'), 'Checkout' => null]"
/>

<section class="mc-section-padding">
    <div class="container">
        <form action="{{ route('checkout.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="address_id" id="checkout_address_id" value="{{ old('address_id', $defaultAddress?->id) }}">

            <div class="row g-4">
                <div class="col-lg-8">
                    @if($addresses->isNotEmpty())
                        <div class="mc-card p-4 mb-4">
                            <h5 class="mb-3">Select Saved Address</h5>
                            <div class="row g-3">
                                @foreach($addresses as $address)
                                    <div class="col-md-6">
                                        <label class="border rounded-3 p-3 d-block h-100 cursor-pointer">
                                            <input type="radio"
                                                   name="saved_address_choice"
                                                   class="form-check-input me-2"
                                                   data-id="{{ $address->id }}"
                                                   data-name="{{ $address->full_name }}"
                                                   data-phone="{{ $address->phone }}"
                                                   data-address="{{ trim($address->address_line_1 . ' ' . $address->address_line_2) }}"
                                                   data-city="{{ $address->city }}"
                                                   data-state="{{ $address->state }}"
                                                   data-postal_code="{{ $address->postal_code }}"
                                                   @checked((string) old('address_id', $defaultAddress?->id) === (string) $address->id)>
                                            <strong>{{ $address->label }}</strong>
                                            <div class="small text-muted mt-1">{{ $address->full_name }} &bull; {{ $address->phone }}</div>
                                            <div class="small text-secondary">{{ $address->formatted_address }}</div>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="mc-card p-4 mb-4">
                        <h5 class="mb-3">Shipping Details</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Recipient Name <span class="text-danger">*</span></label>
                                <input type="text" name="shipping_name" id="shipping_name" value="{{ old('shipping_name', $defaultAddress?->full_name ?? auth()->user()->name) }}" class="form-control @error('shipping_name') is-invalid @enderror" required>
                                @error('shipping_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                                <input type="email" name="shipping_email" value="{{ old('shipping_email', auth()->user()->email) }}" class="form-control @error('shipping_email') is-invalid @enderror" required>
                                @error('shipping_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Phone <span class="text-danger">*</span></label>
                                <input type="text" name="shipping_phone" id="shipping_phone" value="{{ old('shipping_phone', $defaultAddress?->phone ?? auth()->user()->phone) }}" class="form-control @error('shipping_phone') is-invalid @enderror" required>
                                @error('shipping_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Postal Code <span class="text-danger">*</span></label>
                                <input type="text" name="shipping_postal_code" id="shipping_postal_code" value="{{ old('shipping_postal_code', $defaultAddress?->postal_code) }}" class="form-control @error('shipping_postal_code') is-invalid @enderror" required>
                                @error('shipping_postal_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Street Address <span class="text-danger">*</span></label>
                                <input type="text" name="shipping_address" id="shipping_address" value="{{ old('shipping_address', $defaultAddress ? trim($defaultAddress->address_line_1 . ' ' . $defaultAddress->address_line_2) : '') }}" class="form-control @error('shipping_address') is-invalid @enderror" required>
                                @error('shipping_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">City <span class="text-danger">*</span></label>
                                <input type="text" name="shipping_city" id="shipping_city" value="{{ old('shipping_city', $defaultAddress?->city) }}" class="form-control @error('shipping_city') is-invalid @enderror" required>
                                @error('shipping_city') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">State <span class="text-danger">*</span></label>
                                <input type="text" name="shipping_state" id="shipping_state" value="{{ old('shipping_state', $defaultAddress?->state) }}" class="form-control @error('shipping_state') is-invalid @enderror" required>
                                @error('shipping_state') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Delivery Notes (Optional)</label>
                                <textarea name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                            </div>
                        </div>
                    </div>

                    @if($totals['requires_prescription'])
                        <div class="mc-card p-4 mb-4 border-danger">
                            <h5 class="text-danger mb-2"><i class="bi bi-file-earmark-medical me-2"></i>Mandatory Prescription Verification</h5>
                            <p class="small text-muted mb-3">Your order includes restricted prescription-only products. You must upload a valid doctor's prescription (PDF, JPG, or PNG, max 5MB) and provide the prescriber reference to place this order.</p>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Prescribing Doctor / Rx Ref # <span class="text-danger">*</span></label>
                                    <input type="text" name="prescription_reference" value="{{ old('prescription_reference') }}" class="form-control @error('prescription_reference') is-invalid @enderror" placeholder="e.g. Dr. Ananya Rao / RX-2026-441" required>
                                    @error('prescription_reference') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Upload Prescription File <span class="text-danger">*</span></label>
                                    <input type="file" name="prescription_file" accept=".pdf,.jpg,.jpeg,.png" class="form-control @error('prescription_file') is-invalid @enderror" required>
                                    @error('prescription_file') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="mc-card p-4">
                        <h5 class="mb-3">Payment Method</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="border rounded-3 p-3 d-flex align-items-start gap-2 h-100">
                                    <input type="radio" name="payment_method" value="razorpay" class="form-check-input mt-1" @checked(old('payment_method', 'razorpay') === 'razorpay')>
                                    <div>
                                        <div class="fw-bold"><i class="bi bi-credit-card text-primary me-1"></i> Razorpay Online Payment</div>
                                        <div class="small text-muted">UPI, Cards, Netbanking (Test Mode). Card details are never stored.</div>
                                    </div>
                                </label>
                            </div>
                            <div class="col-md-6">
                                <label class="border rounded-3 p-3 d-flex align-items-start gap-2 h-100">
                                    <input type="radio" name="payment_method" value="cod" class="form-check-input mt-1" @checked(old('payment_method') === 'cod')>
                                    <div>
                                        <div class="fw-bold"><i class="bi bi-cash-coin text-success me-1"></i> Cash on Delivery (COD)</div>
                                        <div class="small text-muted">Pay in cash/UPI upon verified doorstep delivery.</div>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="mc-card p-4 sticky-lg-top" style="top: 84px;">
                        <h5 class="mb-3">Order Review</h5>
                        <div class="d-grid gap-2 mb-3">
                            @foreach($cart->items as $item)
                                <div class="d-flex justify-content-between small">
                                    <span>{{ $item->product->name }} &times; {{ $item->quantity }}</span>
                                    <span class="fw-semibold">₹{{ number_format($item->line_total, 2) }}</span>
                                </div>
                            @endforeach
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Subtotal</span>
                            <span>₹{{ number_format($totals['subtotal'], 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Shipping</span>
                            <span>{{ $totals['shipping'] > 0 ? '₹' . number_format($totals['shipping'], 2) : 'FREE' }}</span>
                        </div>
                        <div class="d-flex justify-content-between small mb-3">
                            <span class="text-muted">Tax (GST)</span>
                            <span>₹{{ number_format($totals['tax'], 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between fs-5 fw-bold text-primary border-top pt-3 mb-4">
                            <span>Total Payable</span>
                            <span>₹{{ number_format($totals['total'], 2) }}</span>
                        </div>
                        <button type="submit" class="btn mc-btn-primary w-100 py-2">
                            <i class="bi bi-lock-fill me-2"></i>Place Order
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>
@endsection
