<?php

namespace App\Http\Requests;

use App\Services\CartService;
use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $requiresRx = app(CartService::class)->getCart()->requiresPrescription();

        return [
            'address_id' => ['nullable', 'integer', 'exists:addresses,id'],
            'shipping_name' => ['required', 'string', 'max:120'],
            'shipping_email' => ['required', 'email', 'max:150'],
            'shipping_phone' => ['required', 'string', 'max:30'],
            'shipping_address' => ['required', 'string', 'max:300'],
            'shipping_city' => ['required', 'string', 'max:100'],
            'shipping_state' => ['required', 'string', 'max:100'],
            'shipping_postal_code' => ['required', 'string', 'max:20'],
            'payment_method' => ['required', 'in:cod,razorpay'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'prescription_file' => [
                $requiresRx ? 'required' : 'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
            'prescription_reference' => [
                $requiresRx ? 'required' : 'nullable',
                'string',
                'max:150',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'prescription_file.required' => 'Your cart contains prescription-only products. Uploading a valid doctor prescription (PDF/JPG/PNG) is mandatory.',
            'prescription_reference.required' => 'Please enter the prescribing doctor name or prescription number.',
        ];
    }
}
