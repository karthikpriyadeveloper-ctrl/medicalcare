<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ClinicExpense extends Model
{
    use Auditable, HasFactory;

    /**
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'salary' => 'Staff Salaries',
        'medicines' => 'Medicine & Stock Purchase',
        'lab_supplies' => 'Lab Reagents & Supplies',
        'equipment' => 'Medical Equipment',
        'rent' => 'Clinic Rent & Lease',
        'utilities' => 'Electricity, Water & Internet',
        'maintenance' => 'Maintenance & Cleaning',
        'other' => 'Other Operating Expense',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'expense_number',
        'category',
        'title',
        'vendor_name',
        'supplier_id',
        'amount',
        'expense_date',
        'payment_method',
        'reference_number',
        'notes',
        'recorded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expense_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $expense): void {
            if (empty($expense->expense_number)) {
                $expense->expense_number = 'EXP-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
            }
        });
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
