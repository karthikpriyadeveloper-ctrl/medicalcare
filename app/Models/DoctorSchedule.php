<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorSchedule extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'doctor_id',
        'day_of_week',
        'start_time',
        'end_time',
        'slot_duration_minutes',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'slot_duration_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /**
     * Generate discrete appointment slots for this schedule window.
     *
     * @return list<array{value: string, label: string}>
     */
    public function generateTimeSlots(): array
    {
        $slots = [];
        $current = Carbon::createFromFormat('H:i:s', strlen($this->start_time) === 5 ? $this->start_time . ':00' : $this->start_time);
        $end = Carbon::createFromFormat('H:i:s', strlen($this->end_time) === 5 ? $this->end_time . ':00' : $this->end_time);
        $duration = max(10, (int) $this->slot_duration_minutes);

        while ($current->copy()->addMinutes($duration)->lte($end)) {
            $slots[] = [
                'value' => $current->format('H:i:s'),
                'label' => $current->format('h:i A'),
            ];
            $current->addMinutes($duration);
        }

        return $slots;
    }
}
