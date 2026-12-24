<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\Payroll;
use App\Models\Payslip;
use App\Services\AuditLogger;
use App\Services\DocumentNumber;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\EmployeeAdvanceService;

class PayrollController extends Controller
{
    public function generate(Request $request, AuditLogger $audit, DocumentNumber $numbers, EmployeeAdvanceService $advanceService)
    {
        $validated = $request->validate([
            'employee_id' => 'required|string', // numeric employee id or 'all'
            'period_type' => 'required|in:weekly,monthly',
            'period_start' => 'required|date',
            'period_end' => 'required|date|after_or_equal:period_start',
            'bonuses' => 'nullable|numeric|min:0|max:999999999999.99|decimal:0,2',
            'deductions' => 'nullable|numeric|min:0|max:999999999999.99|decimal:0,2',
            'notes' => 'nullable|string|max:1000',
            'advance_deductions' => 'nullable|array',
            'advance_deductions.*.advance_id' => 'nullable|integer|min:1',
            'advance_deductions.*.amount' => 'nullable|numeric|min:0.01|max:999999999999.99|decimal:0,2',
        ]);

        $periodType = $validated['period_type'];
        $start = Carbon::parse($validated['period_start'])->startOfDay();
        $end = Carbon::parse($validated['period_end'])->endOfDay();
        $bonuses = number_format((float)($validated['bonuses'] ?? 0), 2, '.', '');
        $deductions = number_format((float)($validated['deductions'] ?? 0), 2, '.', '');
        $advanceItems = $validated['advance_deductions'] ?? [];
        foreach ($advanceItems as $index => $advanceItem) {
            if (!empty($advanceItem['advance_id']) && (!isset($advanceItem['amount']) || (float) $advanceItem['amount'] <= 0)) {
                return back()->withErrors(["advance_deductions.{$index}.amount" => 'Enter an advance deduction amount when an employee advance is selected.'])->withInput();
            }
        }
        if ($validated['employee_id'] === 'all' && count($advanceItems) > 0) {
            return back()->withErrors(['advance_deductions' => 'Select one employee when applying advance deductions.']);
        }

        if ($validated['employee_id'] === 'all') {
            $employees = Employee::where('status', 'active')
                ->where('pay_type', $periodType)
                ->get();
        } else {
            if (!ctype_digit((string)$validated['employee_id'])) {
                return back()->withErrors(['error' => 'Invalid employee selected.']);
            }
            $employees = Employee::where('id', (int)$validated['employee_id'])
                ->where('status', 'active')
                ->get();
        }

        if ($employees->isEmpty()) {
            return back()->withErrors(['error' => "No eligible active employees found for {$periodType} payroll."]);
        }

        $generatedCount = 0;
        $duplicatePayrollEmployees = [];

        DB::transaction(function () use ($employees, $periodType, $start, $end, $bonuses, $deductions, $advanceItems, $validated, $numbers, &$generatedCount, &$duplicatePayrollEmployees, $advanceService) {
            foreach ($employees as $employee) {
                $existing = Payroll::where('employee_id', $employee->id)
                    ->whereDate('period_start', $start->toDateString())
                    ->whereDate('period_end', $end->toDateString())
                    ->lockForUpdate()
                    ->first();

                // The database uniqueness rule includes archived/cancelled rows. Keep those rows
                // immutable and treat the period as already used instead of attempting an insert.
                if ($existing?->status === 'Cancelled') {
                    $duplicatePayrollEmployees[] = $employee->name;
                    continue;
                }

                $attendances = EmployeeAttendance::where('employee_id', $employee->id)
                    ->whereDate('work_date', '>=', $start->toDateString())
                    ->whereDate('work_date', '<=', $end->toDateString())
                    ->get();

                $presentDays = $attendances->where('status', 'Present')->count();
                $absentDays = $attendances->where('status', 'Absent')->count();
                $totalHours = (float)$attendances->sum('working_hours');
                $periodDays = $start->diffInDays($end) + 1;

                $attendanceSummary = [
                    'period_days' => $periodDays,
                    'recorded_days' => $attendances->count(),
                    'present_days' => $presentDays,
                    'absent_days' => $absentDays,
                    'total_working_hours' => round($totalHours, 2),
                ];

                $basicPay = number_format((float)$employee->pay_amount, 2, '.', '');
                $grossPay = bcadd($basicPay, $bonuses, 2);
                $netPay = bcsub($grossPay, $deductions, 2);
                if (bccomp($netPay, '0.00', 2) < 0) {
                    $netPay = '0.00';
                }

                if ($existing) {
                    if ($existing->payment_status === 'Paid') {
                        continue;
                    }
                    $existing->update([
                        'basic_pay' => $basicPay,
                        'bonuses' => $bonuses,
                        'deductions' => $deductions,
                        'attendance_summary' => $attendanceSummary,
                        'notes' => $validated['notes'] ?? $existing->notes,
                    ]);
                    $payroll = $existing;
                    $advanceService->syncPayrollDeductions($payroll, $advanceItems);
                    $netPay = bcsub(bcsub(bcadd($basicPay, $bonuses, 2), $deductions, 2), (string) $payroll->advance_deductions, 2);
                    if (bccomp($netPay, '0.00', 2) < 0) {
                        $netPay = '0.00';
                    }
                    $payroll->update(['net_pay' => $netPay]);
                } else {
                    $payrollNumber = $numbers->next('payroll', 'PAY');

                    $payroll = Payroll::create([
                        'payroll_number' => $payrollNumber,
                        'employee_id' => $employee->id,
                        'period_type' => $periodType,
                        'period_start' => $start->toDateString(),
                        'period_end' => $end->toDateString(),
                        'basic_pay' => $basicPay,
                        'bonuses' => $bonuses,
                        'deductions' => $deductions,
                        'net_pay' => $netPay,
                        'status' => 'Generated',
                        'payment_status' => 'Unpaid',
                        'payment_method' => 'Cash',
                        'attendance_summary' => $attendanceSummary,
                        'notes' => $validated['notes'] ?? null,
                        'generated_by' => auth()->id(),
                    ]);
                    $advanceService->syncPayrollDeductions($payroll, $advanceItems);
                    $netPay = bcsub(bcsub(bcadd($basicPay, $bonuses, 2), $deductions, 2), (string) $payroll->advance_deductions, 2);
                    if (bccomp($netPay, '0.00', 2) < 0) {
                        $netPay = '0.00';
                    }
                    $payroll->update(['net_pay' => $netPay]);

                    $employee->recordHistory(
                        'payroll_generated',
                        'Payroll Generated',
                        "Payroll {$payroll->payroll_number} for {$start->format('d M')} to {$end->format('d M Y')} (Net: PKR " . number_format((float)$netPay, 2) . ") was generated."
                    );
                }

                $payslip = Payslip::firstOrNew(['payroll_id' => $payroll->id]);
                if (!$payslip->exists) {
                    $payslip->payslip_number = $numbers->next('payslip', 'PSL');
                    $payslip->employee_id = $employee->id;
                    $payslip->generated_at = now();
                }
                $payslip->summary_data = [
                    'basic_pay' => $basicPay,
                    'bonuses' => $bonuses,
                    'deductions' => $deductions,
                    'net_pay' => $netPay,
                    'period' => $start->format('d M Y') . ' – ' . $end->format('d M Y'),
                    'attendance' => $attendanceSummary,
                ];
                $payslip->save();

                $generatedCount++;
            }
        });

        $audit->record('payroll_generated', 'payroll', null, null, [
            'count' => $generatedCount,
            'period' => $start->toDateString() . ' to ' . $end->toDateString()
        ]);

        if ($duplicatePayrollEmployees) {
            $names = implode(', ', $duplicatePayrollEmployees);
            $message = 'Cannot create duplicate payroll for ' . $names . ' for this period. An existing cancelled payroll record already uses this employee and period.';
            if ($generatedCount > 0) {
                $message .= " Payroll was generated for {$generatedCount} other " . ($generatedCount === 1 ? 'employee' : 'employees') . '.';
            }
            return redirect('/?page_name=payroll')->with('warning', $message);
        }
        $message = "Generated payroll for {$generatedCount} " . ($generatedCount === 1 ? 'employee' : 'employees') . ".";
        return redirect('/?page_name=payroll')->with('success', $message);
    }

    public function overrideAttendance(Request $request, int $id, AuditLogger $audit)
    {
        $payroll = Payroll::findOrFail($id);
        $periodDays = (int) $payroll->period_start->diffInDays($payroll->period_end) + 1;
        $validated = $request->validate([
            '_payroll_override_id' => 'required|integer|in:'.$id,
            'present_days' => "required|integer|min:0|max:{$periodDays}",
            'absent_days' => "required|integer|min:0|max:{$periodDays}",
            'total_working_hours' => ['required', 'numeric', 'min:0', 'max:'.($periodDays * 24), 'decimal:0,2'],
        ]);

        if ((int) $validated['present_days'] + (int) $validated['absent_days'] > $periodDays) {
            return back()
                ->withErrors(['present_days' => "Present and absent days cannot exceed {$periodDays} days in this pay period."])
                ->withInput();
        }

        $attendanceSummary = DB::transaction(function () use ($id, $periodDays, $validated) {
            $payroll = Payroll::whereKey($id)->lockForUpdate()->firstOrFail();
            $before = $payroll->attendance_summary ?? [];
            $after = array_merge($before, [
                'period_days' => $periodDays,
                'recorded_days' => (int) $validated['present_days'] + (int) $validated['absent_days'],
                'present_days' => (int) $validated['present_days'],
                'absent_days' => (int) $validated['absent_days'],
                'total_working_hours' => number_format((float) $validated['total_working_hours'], 2, '.', ''),
            ]);

            $payroll->attendance_summary = $after;
            $payroll->save();

            $payslip = Payslip::where('payroll_id', $payroll->id)->lockForUpdate()->first();
            if ($payslip) {
                $summaryData = $payslip->summary_data ?? [];
                $summaryData['attendance'] = $after;
                $payslip->summary_data = $summaryData;
                $payslip->save();
            }

            return ['before' => $before, 'after' => $after];
        });

        $audit->record('payroll_attendance_overridden', 'payroll', $id, $attendanceSummary['before'], $attendanceSummary['after']);

        return back()->with('success', "Attendance summary updated for payroll {$payroll->payroll_number}.");
    }

    public function markPaid(Request $request, int $id, AuditLogger $audit)
    {
        $validated = $request->validate([
            'paid_at' => 'required|date',
            'payment_method' => 'required|string|max:40',
            'notes' => 'nullable|string|max:1000',
        ]);

        $payroll = DB::transaction(function () use ($id, $validated) {
            $payroll = Payroll::with('employee')->where('id', $id)->lockForUpdate()->firstOrFail();
            abort_if($payroll->payment_status === 'Paid', 422, 'This payroll record has already been marked as paid.');
            abort_if($payroll->status === 'Cancelled', 422, 'Cancelled payroll cannot be marked as paid.');

            $payroll->update([
                'payment_status' => 'Paid',
                'status' => 'Paid',
                'paid_at' => Carbon::parse($validated['paid_at']),
                'payment_method' => $validated['payment_method'],
                'paid_by' => auth()->id(),
                'notes' => $validated['notes'] ?? $payroll->notes,
            ]);

            DB::table('employee_payments')->insert([
                'employee_id' => $payroll->employee_id,
                'payroll_id' => $payroll->id,
                'paid_at' => $validated['paid_at'],
                'amount' => $payroll->net_pay,
                'notes' => 'Payroll: ' . $payroll->payroll_number . (!empty($validated['notes']) ? ' - ' . $validated['notes'] : ''),
                'recorded_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $payroll->employee->recordHistory(
                'payment_recorded',
                'Salary Paid',
                "Paid PKR " . number_format((float)$payroll->net_pay, 2) . " via {$validated['payment_method']} for payroll {$payroll->payroll_number}."
            );

            return $payroll;
        });

        $audit->record('payroll_paid', 'payroll', $payroll->id, null, [
            'amount' => $payroll->net_pay,
            'paid_at' => $validated['paid_at']
        ]);

        return back()->with('success', "Payroll {$payroll->payroll_number} marked as Paid.");
    }

    public function edit(Request $request, int $id, AuditLogger $audit, EmployeeAdvanceService $advanceService)
    {
        abort_unless(in_array(auth()->user()->role, ['Administrator / Owner', 'Manager', 'Accounts Staff']), 403);
        $validated = $request->validate([
            'basic_pay' => 'required|numeric|min:0|max:999999999999.99|decimal:0,2',
            'bonuses' => 'nullable|numeric|min:0|max:999999999999.99|decimal:0,2',
            'deductions' => 'nullable|numeric|min:0|max:999999999999.99|decimal:0,2',
            'notes' => 'nullable|string|max:1000',
            'advance_deductions' => 'nullable|array',
            'advance_deductions.*.advance_id' => 'nullable|integer|min:1',
            'advance_deductions.*.amount' => 'nullable|numeric|min:0.01|max:999999999999.99|decimal:0,2',
        ]);

        foreach ($validated['advance_deductions'] ?? [] as $index => $advanceItem) {
            if (!empty($advanceItem['advance_id']) && (!isset($advanceItem['amount']) || (float) $advanceItem['amount'] <= 0)) {
                return back()->withErrors(["advance_deductions.{$index}.amount" => 'Enter an amount for each selected advance deduction.'])->withInput();
            }
        }

        $payroll = DB::transaction(function () use ($id, $validated, $audit, $advanceService) {
            $payroll = Payroll::with('employee')->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if($payroll->status === 'Cancelled', 422, 'Restore the archived payroll before editing it.');

            $before = [
                'basic_pay' => $payroll->basic_pay,
                'bonuses' => $payroll->bonuses,
                'deductions' => $payroll->deductions,
                'advance_deductions' => $payroll->advance_deductions,
                'net_pay' => $payroll->net_pay,
            ];

            $basic = number_format((float) $validated['basic_pay'], 2, '.', '');
            $bonuses = number_format((float) ($validated['bonuses'] ?? 0), 2, '.', '');
            $deductions = number_format((float) ($validated['deductions'] ?? 0), 2, '.', '');

            $payroll->update([
                'basic_pay' => $basic,
                'bonuses' => $bonuses,
                'deductions' => $deductions,
                'notes' => $validated['notes'] ?? $payroll->notes,
            ]);

            $advanceService->syncPayrollDeductions($payroll, $validated['advance_deductions'] ?? []);
            $net = bcsub(bcsub(bcadd($basic, $bonuses, 2), $deductions, 2), (string) $payroll->advance_deductions, 2);
            if (bccomp($net, '0.00', 2) < 0) {
                $net = '0.00';
            }
            $payroll->update(['net_pay' => $net]);

            if ($payroll->payment_status === 'Paid') {
                DB::table('employee_payments')
                    ->where('payroll_id', $payroll->id)
                    ->whereNull('voided_at')
                    ->update([
                        'voided_at' => now(),
                        'voided_by' => auth()->id(),
                        'void_reason' => "Salary corrected by payroll edit {$payroll->payroll_number}",
                        'updated_at' => now(),
                    ]);

                DB::table('employee_payments')->insert([
                    'employee_id' => $payroll->employee_id,
                    'payroll_id' => $payroll->id,
                    'paid_at' => $payroll->paid_at?->toDateString() ?? now()->toDateString(),
                    'amount' => $net,
                    'notes' => 'Corrected payroll: ' . $payroll->payroll_number,
                    'recorded_by' => auth()->id(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $payslip = Payslip::where('payroll_id', $payroll->id)->lockForUpdate()->first();
            if ($payslip) {
                $summary = $payslip->summary_data ?? [];
                $summary['basic_pay'] = $basic;
                $summary['bonuses'] = $bonuses;
                $summary['deductions'] = $deductions;
                $summary['advance_deductions'] = (string) $payroll->advance_deductions;
                $summary['net_pay'] = $net;
                $payslip->summary_data = $summary;
                $payslip->save();
            }

            $payroll->employee->recordHistory(
                'payroll_edited',
                'Payroll Edited',
                "Payroll {$payroll->payroll_number} was edited. Net pay changed to PKR " . number_format((float) $net, 2) . '.'
            );

            $audit->record('payroll_edited', 'payroll', $payroll->id, $before, [
                'basic_pay' => $basic,
                'bonuses' => $bonuses,
                'deductions' => $deductions,
                'advance_deductions' => (string) $payroll->advance_deductions,
                'net_pay' => $net,
            ]);
            return $payroll;
        });

        return back()->with('success', "Payroll {$payroll->payroll_number} updated.");
    }

    public function cancel(Request $request, int $id, AuditLogger $audit, EmployeeAdvanceService $advanceService)
    {
        abort_unless(in_array(auth()->user()->role, ['Administrator / Owner', 'Manager', 'Accounts Staff']), 403);
        $validated = $request->validate([
            'cancellation_reason' => 'required|string|min:3|max:1000',
        ]);

        $payroll = DB::transaction(function () use ($id, $validated, $audit, $advanceService) {
            $payroll = Payroll::with('employee')->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if($payroll->status === 'Cancelled', 422, 'This payroll is already cancelled.');

            $before = [
                'status' => $payroll->status,
                'payment_status' => $payroll->payment_status,
                'net_pay' => $payroll->net_pay,
            ];

            $advanceService->reversePayrollDeductions($payroll, "Payroll {$payroll->payroll_number} cancelled");

            if ($payroll->payment_status === 'Paid') {
                DB::table('employee_payments')
                    ->where('payroll_id', $payroll->id)
                    ->whereNull('voided_at')
                    ->update([
                        'voided_at' => now(),
                        'voided_by' => auth()->id(),
                        'void_reason' => 'Payroll cancelled: ' . $validated['cancellation_reason'],
                        'updated_at' => now(),
                    ]);
            }

            $payroll->update([
                'status' => 'Cancelled',
                'payment_status' => 'Cancelled',
                'cancelled_at' => now(),
                'cancelled_by' => auth()->id(),
                'cancellation_reason' => $validated['cancellation_reason'],
                'previous_status' => $before['status'],
                'previous_payment_status' => $before['payment_status'],
                'archived_at' => now(),
            ]);

            $payroll->employee->recordHistory(
                'payroll_cancelled',
                'Payroll Cancelled',
                "Payroll {$payroll->payroll_number} was cancelled. Reason: " . $validated['cancellation_reason']
            );

            $audit->record('payroll_cancelled', 'payroll', $payroll->id, $before, [
                'status' => 'Cancelled',
                'payment_status' => 'Cancelled',
                'cancellation_reason' => $validated['cancellation_reason'],
            ]);
            return $payroll;
        });

        return back()->with('success', "Payroll {$payroll->payroll_number} cancelled and archived.");
    }

    public function restore(int $id, AuditLogger $audit, EmployeeAdvanceService $advanceService)
    {
        abort_unless(in_array(auth()->user()->role, ['Administrator / Owner', 'Manager', 'Accounts Staff']), 403);
        $payroll = DB::transaction(function () use ($id, $audit, $advanceService) {
            $payroll = Payroll::with('employee')->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($payroll->status === 'Cancelled', 422, 'Only cancelled payroll records can be restored.');

            $advanceService->restorePayrollDeductions($payroll);

            $previousStatus = $payroll->previous_status ?: 'Generated';
            $previousPaymentStatus = $payroll->previous_payment_status ?: 'Unpaid';

            if ($previousPaymentStatus === 'Paid') {
                DB::table('employee_payments')
                    ->where('payroll_id', $payroll->id)
                    ->whereNotNull('voided_at')
                    ->update([
                        'voided_at' => null,
                        'voided_by' => null,
                        'void_reason' => null,
                        'updated_at' => now(),
                    ]);
            }

            $payroll->update([
                'status' => $previousStatus,
                'payment_status' => $previousPaymentStatus,
                'cancelled_at' => null,
                'cancelled_by' => null,
                'cancellation_reason' => null,
                'archived_at' => null,
            ]);

            $payroll->employee->recordHistory(
                'payroll_restored',
                'Payroll Restored',
                "Payroll {$payroll->payroll_number} was restored to {$previousStatus} / {$previousPaymentStatus}."
            );
            $audit->record('payroll_restored', 'payroll', $payroll->id, ['status' => 'Cancelled'], [
                'status' => $previousStatus,
                'payment_status' => $previousPaymentStatus,
            ]);
            return $payroll;
        });
        return back()->with('success', "Payroll {$payroll->payroll_number} restored.");
    }

    public function viewPayslip(int $id)
    {
        $payroll = Payroll::with(['employee.department', 'payslip', 'generatedBy', 'paidBy'])->findOrFail($id);
        $factoryName = DB::table('business_settings')->where('key', 'factory_name')->value('value') ?: 'FactoryOS Industries';
        $factoryAddress = DB::table('business_settings')->where('key', 'factory_address')->value('value') ?: 'Plot 42, Industrial Estate';
        $factoryPhone = DB::table('business_settings')->where('key', 'factory_phone')->value('value') ?: '+92 42 111 222 333';
        $currency = DB::table('business_settings')->where('key', 'currency')->value('value') ?: 'PKR';

        return view('documents.payslip', compact('payroll', 'factoryName', 'factoryAddress', 'factoryPhone', 'currency'));
    }

    public function downloadPayslipPdf(int $id)
    {
        $payroll = Payroll::with(['employee.department', 'payslip', 'generatedBy', 'paidBy'])->findOrFail($id);
        $factoryName = DB::table('business_settings')->where('key', 'factory_name')->value('value') ?: 'FactoryOS Industries';
        $factoryAddress = DB::table('business_settings')->where('key', 'factory_address')->value('value') ?: 'Plot 42, Industrial Estate';
        $factoryPhone = DB::table('business_settings')->where('key', 'factory_phone')->value('value') ?: '+92 42 111 222 333';
        $currency = DB::table('business_settings')->where('key', 'currency')->value('value') ?: 'PKR';

        $pdf = Pdf::loadView('documents.payslip', compact('payroll', 'factoryName', 'factoryAddress', 'factoryPhone', 'currency'))
            ->setPaper('a4');

        return $pdf->download('payslip-' . $payroll->payroll_number . '.pdf');
    }

    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page === 'payroll') {
            abort_unless($request->user()->role !== 'Operational Staff', 403);
            $periodType = $request->query('period_type');
            $status = $request->query('payment_status');
            $empFilter = $request->query('employee_id');
            $deptFilter = $request->query('department_id');

            $payrollQuery = \App\Models\Payroll::with(['employee.department', 'payslip', 'paidBy', 'advanceTransactions.advance'])
                ->where('status', '!=', 'Cancelled')
                ->when($periodType, fn($q, $pt) => $q->where('period_type', $pt))
                ->when($status, fn($q, $st) => $q->where('payment_status', $st))
                ->when($empFilter, fn($q, $eid) => $q->where('employee_id', $eid))
                ->when($deptFilter, function($q, $did) {
                    $q->whereHas('employee', fn($w) => $w->where('department_id', $did));
                })
                ->latest('period_start');

            $data['payrolls'] = $payrollQuery->paginate(\App\Support\Pagination::perPage($request))->withQueryString();
            $data['departments'] = \App\Models\Department::orderBy('name')->get();
            $data['activeEmployees'] = \App\Models\Employee::where('status', 'active')->orderBy('name')->get();

            $data['currentWeekTotal'] = (float)\App\Models\Payroll::where('payment_status', 'Paid')
                ->where('status', '!=', 'Cancelled')
                ->whereDate('paid_at', '>=', now()->startOfWeek())
                ->whereDate('paid_at', '<=', now()->endOfWeek())
                ->sum('net_pay');

            $data['currentMonthTotal'] = (float)\App\Models\Payroll::where('payment_status', 'Paid')
                ->where('status', '!=', 'Cancelled')
                ->whereDate('paid_at', '>=', now()->startOfMonth())
                ->whereDate('paid_at', '<=', now()->endOfMonth())
                ->sum('net_pay');

            $data['pendingUnpaidTotal'] = (float)\App\Models\Payroll::where('payment_status', 'Unpaid')->where('status', '!=', 'Cancelled')->sum('net_pay');
            $data['totalPaidOverall'] = (float)\App\Models\Payroll::where('payment_status', 'Paid')->where('status', '!=', 'Cancelled')->sum('net_pay');
            $data['outstandingAdvanceTotal'] = (float)\App\Models\EmployeeAdvance::whereNull('cancelled_at')->sum('remaining_balance');
            $data['activePayrollAdvances'] = \App\Models\EmployeeAdvance::with('employee')
                ->whereNull('cancelled_at')
                ->orderBy('employee_id')
                ->orderByDesc('advance_date')
                ->get();
        }
        if ($page === 'archived-payroll') {
            abort_unless(in_array($request->user()->role, ['Administrator / Owner', 'Manager', 'Accounts Staff']), 403);
            $data['archivedPayrolls'] = \App\Models\Payroll::with(['employee.department', 'payslip', 'cancelledBy', 'generatedBy', 'paidBy'])
                ->where('status', 'Cancelled')
                ->latest('cancelled_at')
                ->paginate(\App\Support\Pagination::perPage($request))
                ->withQueryString();
        }
        return $data;
    }
}
