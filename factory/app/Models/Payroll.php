<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payroll extends Model
{
    use HasFactory;

    protected $fillable = [
        'payroll_number',
        'employee_id',
        'period_type',
        'period_start',
        'period_end',
        'basic_pay',
        'bonuses',
        'deductions',
        'advance_deductions',
        'net_pay',
        'status',
        'payment_status',
        'payment_method',
        'attendance_summary',
        'notes',
        'paid_at',
        'generated_by',
        'paid_by',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
        'previous_status',
        'previous_payment_status',
        'archived_at',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'basic_pay' => 'decimal:2',
        'bonuses' => 'decimal:2',
        'deductions' => 'decimal:2',
        'advance_deductions' => 'decimal:2',
        'net_pay' => 'decimal:2',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'archived_at' => 'datetime',
        'attendance_summary' => 'array',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function payslip(): HasOne
    {
        return $this->hasOne(Payslip::class);
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function advanceTransactions(): HasMany
    {
        return $this->hasMany(EmployeeAdvanceTransaction::class, 'payroll_id');
    }
}
