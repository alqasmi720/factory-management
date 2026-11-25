<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeHistory;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EmployeeController extends Controller
{
    public function save(Request $request, AuditLogger $audit)
    {
        $id = $request->input('id');
        $validated = $request->validate([
            'id' => 'nullable|integer|exists:employees,id',
            'employee_code' => 'nullable|string|max:50|unique:employees,employee_code' . ($id ? ',' . $id : ''),
            'name' => 'required|string|max:160',
            'father_name' => 'nullable|string|max:160',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'cnic' => 'nullable|string|max:50',
            'phone' => 'nullable|string|max:60',
            'address' => 'nullable|string|max:2000',
            'position' => 'nullable|string|max:120',
            'department_id' => 'nullable|exists:departments,id',
            'joining_date' => 'nullable|date',
            'status' => 'required|in:active,inactive',
            'pay_type' => 'required|in:weekly,monthly',
            'pay_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:4000',
        ]);

        if ($id) {
            $employee = Employee::findOrFail($id);
            $before = $employee->toArray();

            // Handle photo upload
            if ($request->hasFile('photo')) {
                if ($employee->photo && Storage::disk('public')->exists($employee->photo)) {
                    Storage::disk('public')->delete($employee->photo);
                }
                $photoPath = $request->file('photo')->store('employees', 'public');
                $employee->photo = $photoPath;
            }

            // Detect key changes for timeline history
            $historyEvents = [];
            $newDeptId = $validated['department_id'] ?? null;
            if ($employee->department_id != $newDeptId) {
                $oldDept = $employee->department?->name ?: 'None';
                $newDept = $newDeptId ? Department::find($newDeptId)?->name : 'None';
                $historyEvents[] = ['department_change', 'Department Transfer', "Department changed from {$oldDept} to {$newDept}"];
            }
            $newPos = $validated['position'] ?? null;
            if ($employee->position != $newPos) {
                $oldPos = $employee->position ?: 'None';
                $historyEvents[] = ['position_change', 'Position / Role Updated', "Position updated from {$oldPos} to " . ($newPos ?: 'None')];
            }
            if (bccomp((string)$employee->pay_amount, (string)$validated['pay_amount'], 2) !== 0 || $employee->pay_type !== $validated['pay_type']) {
                $historyEvents[] = [
                    'salary_change',
                    'Pay Rate Changed',
                    "Pay updated from PKR {$employee->pay_amount} ({$employee->pay_type}) to PKR {$validated['pay_amount']} ({$validated['pay_type']})"
                ];
            }
            if ($employee->status != $validated['status']) {
                $historyEvents[] = [
                    'status_change',
                    'Employment Status Changed',
                    "Employee marked as " . ucfirst($validated['status'])
                ];
            }

            $employee->fill([
                'employee_code' => $validated['employee_code'] ?: $employee->employee_code,
                'name' => $validated['name'],
                'father_name' => $validated['father_name'] ?? null,
                'cnic' => $validated['cnic'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'position' => $validated['position'] ?? null,
                'role' => $validated['position'] ?? null,
                'department_id' => $validated['department_id'] ?? null,
                'joining_date' => $validated['joining_date'] ?? null,
                'joined_at' => $validated['joining_date'] ?? null,
                'status' => $validated['status'],
                'active' => ($validated['status'] === 'active'),
                'pay_type' => $validated['pay_type'],
                'pay_amount' => $validated['pay_amount'],
                'weekly_pay' => ($validated['pay_type'] === 'weekly' ? $validated['pay_amount'] : 0),
                'notes' => $validated['notes'] ?? null,
            ]);
            $employee->save();

            foreach ($historyEvents as [$type, $title, $desc]) {
                $employee->recordHistory($type, $title, $desc);
            }

            $audit->record('updated', 'employee', $employee->id, $before, $validated);

            return redirect('/?page_name=employee&id=' . $employee->id)->with('success', 'Employee profile updated successfully.');
        }

        // New employee
        $employee = DB::transaction(function () use ($request, $validated) {
            $code = $validated['employee_code'] ?? null;
            if (empty($code)) {
                $next = (int)DB::table('employees')->lockForUpdate()->max('id') + 1;
                $code = 'EMP-' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
                while (Employee::where('employee_code', $code)->exists()) {
                    $next++;
                    $code = 'EMP-' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
                }
            }

            $photoPath = null;
            if ($request->hasFile('photo')) {
                $photoPath = $request->file('photo')->store('employees', 'public');
            }

            $emp = Employee::create([
                'employee_code' => $code,
                'name' => $validated['name'],
                'father_name' => $validated['father_name'] ?? null,
                'photo' => $photoPath,
                'cnic' => $validated['cnic'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'position' => $validated['position'] ?? null,
                'role' => $validated['position'] ?? null,
                'department_id' => $validated['department_id'] ?? null,
                'joining_date' => $validated['joining_date'] ?? null,
                'joined_at' => $validated['joining_date'] ?? null,
                'status' => $validated['status'],
                'active' => ($validated['status'] === 'active'),
                'pay_type' => $validated['pay_type'],
                'pay_amount' => $validated['pay_amount'],
                'weekly_pay' => ($validated['pay_type'] === 'weekly' ? $validated['pay_amount'] : 0),
                'notes' => $validated['notes'] ?? null,
            ]);

            $deptName = $emp->department?->name ?: 'Unassigned';
            $emp->recordHistory('created', 'Employee Added', "Employee registered with ID {$code} in {$deptName} department.");

            return $emp;
        });

        $audit->record('created', 'employee', $employee->id, null, $validated);

        return redirect('/?page_name=employee&id=' . $employee->id)->with('success', "Employee {$employee->name} ({$employee->employee_code}) added successfully.");
    }

    public function toggleStatus(Request $request, int $id, AuditLogger $audit)
    {
        $employee = Employee::findOrFail($id);
        $newStatus = ($employee->status === 'active') ? 'inactive' : 'active';
        $oldStatus = $employee->status;

        $employee->status = $newStatus;
        $employee->active = ($newStatus === 'active');
        $employee->save();

        $employee->recordHistory(
            'status_change',
            $newStatus === 'active' ? 'Employee Activated' : 'Employee Deactivated',
            "Employment status changed from {$oldStatus} to {$newStatus}."
        );

        $audit->record('status_toggle', 'employee', $employee->id, ['status' => $oldStatus], ['status' => $newStatus]);

        $message = "Employee {$employee->name} is now " . ucfirst($newStatus) . ".";
        return back()->with('success', $message);
    }

    public function delete(Request $request, int $id, AuditLogger $audit)
    {
        $employee = Employee::findOrFail($id);

        if ($employee->hasRecords()) {
            return back()->withErrors([
                'error' => "Cannot permanently delete employee '{$employee->name}' because attendance or payroll records exist. Deactivate the employee to preserve company history."
            ]);
        }

        $before = $employee->toArray();
        if ($employee->photo && Storage::disk('public')->exists($employee->photo)) {
            Storage::disk('public')->delete($employee->photo);
        }

        $employee->delete();
        $audit->record('deleted', 'employee', $id, $before, null);

        return redirect('/?page_name=employees')->with('success', "Employee '{$employee->name}' deleted.");
    }
}
