<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeeAdvanceController extends Controller
{
    public function store(Request $request, AuditLogger $audit)
    {
        $validated = $request->validate([
            'employee_id' => 'required|integer|exists:employees,id',
            'amount' => 'required|numeric|min:0.01|max:999999999999.99|decimal:0,2',
            'advance_date' => 'required|date',
            'description' => 'nullable|string|max:1000',
        ]);

        $advance = DB::transaction(function () use ($validated) {
            $employee = Employee::whereKey((int) $validated['employee_id'])->lockForUpdate()->firstOrFail();
            $advance = EmployeeAdvance::create([
                'advance_number' => 'ADV-' . str_pad((string) ((int) EmployeeAdvance::count() + 1), 6, '0', STR_PAD_LEFT),
                'employee_id' => $employee->id,
                'amount' => number_format((float) $validated['amount'], 2, '.', ''),
                'total_deducted' => '0.00',
                'remaining_balance' => number_format((float) $validated['amount'], 2, '.', ''),
                'advance_date' => $validated['advance_date'],
                'description' => $validated['description'] ?? null,
                'status' => 'Outstanding',
                'created_by' => auth()->id(),
            ]);

            $employee->recordHistory(
                'advance_created',
                'Employee Advance Created',
                "Advance {$advance->advance_number} of PKR " . number_format((float) $advance->amount, 2) . ' was recorded.'
            );

            return $advance;
        });

        $audit->record('employee_advance_created', 'employee_advance', $advance->id, null, [
            'employee_id' => $advance->employee_id,
            'amount' => $advance->amount,
            'advance_date' => $advance->advance_date->toDateString(),
        ]);

        return redirect('/?page_name=employee-advances')->with('success', "Advance {$advance->advance_number} created.");
    }

    public function cancel(Request $request, int $id, AuditLogger $audit)
    {
        abort_unless(in_array(auth()->user()->role, ['Administrator / Owner', 'Manager']), 403);
        $validated = $request->validate([
            'cancel_reason' => 'required|string|min:3|max:1000',
        ]);

        $advance = DB::transaction(function () use ($id, $validated) {
            $advance = EmployeeAdvance::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if($advance->cancelled_at, 422, 'This advance is already cancelled.');
            if ((float) $advance->total_deducted > 0) {
                abort(422, 'A partially or fully repaid advance cannot be cancelled. Reverse it through payroll correction instead.');
            }
            $advance->update([
                'status' => 'Cancelled',
                'cancelled_at' => now(),
                'cancelled_by' => auth()->id(),
                'cancel_reason' => $validated['cancel_reason'],
            ]);
            return $advance;
        });

        $audit->record('employee_advance_cancelled', 'employee_advance', $advance->id, null, [
            'reason' => $validated['cancel_reason'],
        ]);
        return back()->with('success', "Advance {$advance->advance_number} cancelled.");
    }

    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page !== 'employee-advances') {
            return $data;
        }
        abort_unless(in_array($request->user()->role, ['Administrator / Owner', 'Manager', 'Accounts Staff']), 403);

        $employeeId = $request->query('employee_id');
        $status = $request->query('status');
        $data['activeEmployees'] = Employee::where('status', 'active')->orderBy('name')->get();
        $data['advances'] = EmployeeAdvance::with(['employee', 'createdBy'])
            ->when($employeeId, fn($q) => $q->where('employee_id', $employeeId))
            ->when($status, fn($q) => $q->where('status', $status))
            ->latest('advance_date')
            ->paginate((int) \App\Support\Pagination::perPage($request))
            ->withQueryString();

        $data['advanceTotals'] = [
            'received' => (float) EmployeeAdvance::whereNull('cancelled_at')->sum('amount'),
            'deducted' => (float) EmployeeAdvance::whereNull('cancelled_at')->sum('total_deducted'),
            'outstanding' => (float) EmployeeAdvance::whereNull('cancelled_at')->sum('remaining_balance'),
        ];

        if ($employeeId) {
            $data['selectedAdvanceEmployee'] = Employee::with([
                'advances.transactions.payroll',
                'advances.createdBy',
                'advances.cancelledBy',
            ])->find($employeeId);
        }
        return $data;
    }
}
