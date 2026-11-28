<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ClinicInvoice extends Model
{
    use Auditable, HasFactory;

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        'unpaid' => 'Unpaid',
        'partial' => 'Partially Paid',
        'paid' => 'Paid',
        'refunded' => 'Refunded',
        'void' => 'Void',
    ];

    /**
     * @var array<string, string>
     */
    public const PAYMENT_METHODS = [
        'cash' => 'Cash',
        'upi' => 'UPI',
        'card' => 'Debit / Credit Card',
        'bank_transfer' => 'Bank Transfer',
        'insurance' => 'Insurance Claim',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'invoice_number',
        'patient_id',
        'patient_visit_id',
        'lab_order_id',
        'created_by',
        'issue_date',
        'due_date',
        'status',
        'subtotal',
        'discount_amount',
        'tax_rate',
        'tax_amount',
        'total_amount',
        'paid_amount',
        'refunded_amount',
        'balance_due',
        'notes',
        'paid_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'refunded_amount' => 'decimal:2',
            'balance_due' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $invoice): void {
            if (empty($invoice->invoice_number)) {
                $prefix = preg_replace('/[^A-Za-z0-9\-]/', '', (string) ClinicSetting::getValue('invoice_prefix', 'INV')) ?: 'INV';
                $invoice->invoice_number = strtoupper($prefix).'-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
            }
        });
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(PatientVisit::class, 'patient_visit_id');
    }

    public function labOrder(): BelongsTo
    {
        return $this->belongsTo(LabOrder::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ClinicInvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ClinicInvoicePayment::class)->latest('paid_at')->latest('id');
    }

    public function netCollected(): float
    {
        return round(max(0.0, (float) $this->paid_amount - (float) $this->refunded_amount), 2);
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'paid' => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            'partial' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            'unpaid' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'refunded' => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
            'void' => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
            default => 'bg-light text-dark border',
        };
    }
}
