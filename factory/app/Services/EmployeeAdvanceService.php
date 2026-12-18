<?php

namespace App\Services;

use App\Models\EmployeeAdvance;
use App\Models\EmployeeAdvanceTransaction;
use App\Models\Payroll;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmployeeAdvanceService
{
    public function syncPayrollDeductions(Payroll $payroll, array $deductions): void
    {
        $normalized = [];
        foreach ($deductions as $deduction) {
            $advanceId = (int) ($deduction['advance_id'] ?? 0);
            $amount = number_format((float) ($deduction['amount'] ?? 0), 2, '.', '');
            if ($advanceId <= 0 || bccomp($amount, '0.00', 2) <= 0) {
                continue;
            }
            $normalized[$advanceId] = bcadd($normalized[$advanceId] ?? '0.00', $amount, 2);
        }

        foreach ($normalized as $advanceId => $amount) {
            if (bccomp($amount, '0.00', 2) <= 0) {
                continue;
            }
            $advance = EmployeeAdvance::whereKey($advanceId)->lockForUpdate()->first();
            if (!$advance || (int) $advance->employee_id !== (int) $payroll->employee_id) {
                throw ValidationException::withMessages(['advance_deductions' => 'An advance is invalid for this employee.']);
            }
            if ($advance->cancelled_at) {
                throw ValidationException::withMessages(['advance_deductions' => "Advance {$advance->advance_number} is cancelled."]);
            }
        }

        $active = EmployeeAdvanceTransaction::where('payroll_id', $payroll->id)
            ->where('transaction_type', 'Deduction')
            ->whereNull('reversed_at')
            ->lockForUpdate()
            ->get();

        foreach ($active as $transaction) {
            $this->reverseTransaction($transaction, 'Deduction replaced or edited on payroll');
        }

        foreach ($normalized as $advanceId => $amount) {
            $advance = EmployeeAdvance::whereKey($advanceId)->lockForUpdate()->firstOrFail();
            $advance->reconcileStatus();
            if (bccomp($amount, (string) $advance->remaining_balance, 2) > 0) {
                throw ValidationException::withMessages([
                    'advance_deductions' => "Deduction exceeds the outstanding balance of advance {$advance->advance_number}.",
                ]);
            }

            $before = (string) $advance->remaining_balance;
            $after = bcsub($before, $amount, 2);
            $sequence = (int) EmployeeAdvanceTransaction::count() + 1;
            EmployeeAdvanceTransaction::create([
                'reference_key' => "deduction-payroll-{$payroll->id}-advance-{$advance->id}-seq-{$sequence}",
                'advance_id' => $advance->id,
                'employee_id' => $payroll->employee_id,
                'payroll_id' => $payroll->id,
                'transaction_type' => 'Deduction',
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'description' => "Deduction through payroll {$payroll->payroll_number}",
                'recorded_by' => auth()->id(),
            ]);
            $advance->reconcileStatus();
        }

        $payroll->advance_deductions = number_format((float) array_sum(array_map('floatval', $normalized)), 2, '.', '');
        $payroll->save();
    }

    public function reversePayrollDeductions(Payroll $payroll, string $description): void
    {
        $transactions = EmployeeAdvanceTransaction::where('payroll_id', $payroll->id)
            ->where('transaction_type', 'Deduction')
            ->whereNull('reversed_at')
            ->lockForUpdate()
            ->get();

        foreach ($transactions as $transaction) {
            $this->reverseTransaction($transaction, $description);
        }
    }

    public function restorePayrollDeductions(Payroll $payroll): void
    {
        $reverseTransactions = EmployeeAdvanceTransaction::where('payroll_id', $payroll->id)
            ->where('transaction_type', 'Reverse')
            ->whereNotNull('reversal_of_id')
            ->lockForUpdate()
            ->get();

        foreach ($reverseTransactions as $reverse) {
            $deduction = EmployeeAdvanceTransaction::whereKey($reverse->reversal_of_id)
                ->lockForUpdate()
                ->first();
            if (!$deduction) {
                continue;
            }

            $advance = EmployeeAdvance::whereKey($deduction->advance_id)->lockForUpdate()->firstOrFail();
            if ($advance->cancelled_at) {
                throw ValidationException::withMessages([
                    'payroll' => "Cannot restore payroll {$payroll->payroll_number}; advance {$advance->advance_number} is cancelled.",
                ]);
            }

            $advance->reconcileStatus();
            if (bccomp((string) $deduction->amount, (string) $advance->remaining_balance, 2) > 0) {
                throw ValidationException::withMessages([
                    'payroll' => "Cannot restore payroll {$payroll->payroll_number}; advance {$advance->advance_number} has insufficient balance.",
                ]);
            }

            $deduction->reversed_at = null;
            $deduction->save();

            $restoreKey = "restore-payroll-{$payroll->id}-advance-{$advance->id}-of-{$deduction->id}";
            if (!EmployeeAdvanceTransaction::where('reference_key', $restoreKey)->exists()) {
                EmployeeAdvanceTransaction::create([
                    'reference_key' => $restoreKey,
                    'advance_id' => $advance->id,
                    'employee_id' => $payroll->employee_id,
                    'payroll_id' => $payroll->id,
                    'transaction_type' => 'Restore',
                    'amount' => $deduction->amount,
                    'balance_before' => (string) $advance->remaining_balance,
                    'balance_after' => bcsub((string) $advance->remaining_balance, (string) $deduction->amount, 2),
                    'reversal_of_id' => $deduction->id,
                    'description' => "Restored advance deduction for payroll {$payroll->payroll_number}",
                    'recorded_by' => auth()->id(),
                ]);
            }
            $advance->reconcileStatus();
        }
    }

    private function reverseTransaction(EmployeeAdvanceTransaction $transaction, string $description): void
    {
        $advance = EmployeeAdvance::whereKey($transaction->advance_id)->lockForUpdate()->firstOrFail();
        $before = (string) $advance->remaining_balance;

        $transaction->reversed_at = now();
        $transaction->save();

        $key = "reverse-transaction-{$transaction->id}";
        if (!EmployeeAdvanceTransaction::where('reference_key', $key)->exists()) {
            EmployeeAdvanceTransaction::create([
                'reference_key' => $key,
                'advance_id' => $advance->id,
                'employee_id' => $transaction->employee_id,
                'payroll_id' => $transaction->payroll_id,
                'transaction_type' => 'Reverse',
                'amount' => $transaction->amount,
                'balance_before' => $before,
                'balance_after' => bcadd($before, (string) $transaction->amount, 2),
                'reversal_of_id' => $transaction->id,
                'description' => $description,
                'recorded_by' => auth()->id(),
            ]);
        }

        $advance->reconcileStatus();
    }
}
