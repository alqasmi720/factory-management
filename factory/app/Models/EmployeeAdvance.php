<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeAdvance extends Model
{
    use HasFactory;

    protected $fillable = [
        'advance_number',
        'employee_id',
        'amount',
        'total_deducted',
        'remaining_balance',
        'advance_date',
        'description',
        'status',
        'created_by',
        'cancelled_at',
        'cancelled_by',
        'cancel_reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'total_deducted' => 'decimal:2',
        'remaining_balance' => 'decimal:2',
        'advance_date' => 'date',
        'cancelled_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(EmployeeAdvanceTransaction::class, 'advance_id')->latest();
    }

    public function reconcileStatus(): void
    {
        $deducted = $this->transactions()
            ->where('transaction_type', 'Deduction')
            ->whereNull('reversed_at')
            ->sum('amount');

        $deducted = number_format((float) $deducted, 2, '.', '');
        $remaining = bcsub((string) $this->amount, $deducted, 2);

        $this->total_deducted = $deducted;
        $this->remaining_balance = $remaining;

        if ($this->cancelled_at) {
            $this->status = 'Cancelled';
        } elseif (bccomp($remaining, '0.00', 2) === 0) {
            $this->status = 'Fully Repaid';
        } elseif (bccomp($deducted, '0.00', 2) > 0) {
            $this->status = 'Partially Repaid';
        } else {
            $this->status = 'Outstanding';
        }

        $this->save();
    }
}
