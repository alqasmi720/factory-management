<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    public function mark(Request $request, int $id, AuditLogger $audit)
    {
        $employee = Employee::findOrFail($id);
        $workDate = $request->input('work_date', today()->toDateString());
        $action = $request->validate([
            'action' => 'required|in:present,absent,check_in,check_out,custom_time,clear',
            'work_date' => 'nullable|date',
            'check_in' => 'nullable|string',
            'check_out' => 'nullable|string',
            'notes' => 'nullable|string|max:1000',
        ]);

        $row = EmployeeAttendance::where('employee_id', $employee->id)
            ->whereDate('work_date', $workDate)
            ->first();

        $actionType = $action['action'];

        if ($actionType === 'clear') {
            if ($row) {
                $before = $row->toArray();
                $row->delete();
                $audit->record('attendance_cleared', 'employee', $employee->id, $before, null);
            }
            return back()->with('success', "Attendance record removed for {$employee->name} on {$workDate}.");
        }

        if (!$row) {
            $row = new EmployeeAttendance();
            $row->employee_id = $employee->id;
            $row->work_date = $workDate;
        }

        $row->recorded_by = auth()->id();
        if ($request->filled('notes')) {
            $row->notes = $request->input('notes');
        }

        if ($actionType === 'present') {
            $row->status = 'Present';
            // In mode A, check in/out are kept null unless already set
        } elseif ($actionType === 'absent') {
            $row->status = 'Absent';
            $row->checked_in_at = null;
            $row->checked_out_at = null;
            $row->working_hours = 0.00;
        } elseif ($actionType === 'check_in') {
            $row->status = 'Present';
            $row->checked_in_at = now();
            if ($row->checked_out_at && Carbon::parse($row->checked_out_at)->lt(now())) {
                $row->checked_out_at = null;
            }
            $row->working_hours = $row->calculateWorkingHours();
        } elseif ($actionType === 'check_out') {
            $row->status = 'Present';
            if (!$row->checked_in_at) {
                // If checking out without check in, set check in to shift start or default
                $defaultStart = DB::table('business_settings')->where('key', 'work_start_time')->value('value') ?: '08:00';
                $row->checked_in_at = Carbon::parse($workDate . ' ' . $defaultStart);
            }
            $row->checked_out_at = now();
            $row->working_hours = $row->calculateWorkingHours();
        } elseif ($actionType === 'custom_time') {
            $status = $request->input('status', 'Present');
            $row->status = $status;
            if ($status === 'Absent') {
                $row->checked_in_at = null;
                $row->checked_out_at = null;
                $row->working_hours = 0.00;
            } else {
                $checkIn = $request->input('check_in');
                $checkOut = $request->input('check_out');

                $row->checked_in_at = $checkIn ? Carbon::parse($workDate . ' ' . $checkIn) : null;
                $row->checked_out_at = $checkOut ? Carbon::parse($workDate . ' ' . $checkOut) : null;
                $row->working_hours = $row->calculateWorkingHours();
            }
        }

        $row->save();

        $audit->record('attendance_' . $actionType, 'employee', $employee->id, null, $row->toArray());

        return back()->with('success', "Attendance updated for {$employee->name}.");
    }

    public function markBulk(Request $request, AuditLogger $audit)
    {
        $validated = $request->validate([
            'work_date' => 'required|date',
            'action' => 'required|in:all_present,save_batch',
            'records' => 'nullable|array',
            'records.*.employee_id' => 'required_with:records|exists:employees,id',
            'records.*.status' => 'required_with:records|in:Present,Absent,Unmarked',
            'records.*.check_in' => 'nullable|string',
            'records.*.check_out' => 'nullable|string',
            'records.*.notes' => 'nullable|string|max:1000',
        ]);

        $workDate = $validated['work_date'];

        if ($validated['action'] === 'all_present') {
            $activeEmployees = Employee::where('status', 'active')->get();
            $defaultStart = DB::table('business_settings')->where('key', 'work_start_time')->value('value') ?: '08:00';
            $defaultEnd = DB::table('business_settings')->where('key', 'work_end_time')->value('value') ?: '17:00';
            $attMethod = DB::table('business_settings')->where('key', 'attendance_method')->value('value') ?: 'check_in_out';

            DB::transaction(function () use ($activeEmployees, $workDate, $attMethod, $defaultStart, $defaultEnd) {
                foreach ($activeEmployees as $emp) {
                    $row = EmployeeAttendance::firstOrNew([
                        'employee_id' => $emp->id,
                        'work_date' => $workDate,
                    ]);

                    $row->status = 'Present';
                    $row->recorded_by = auth()->id();

                    if ($attMethod === 'check_in_out' && !$row->checked_in_at) {
                        $row->checked_in_at = Carbon::parse($workDate . ' ' . $defaultStart);
                        $row->checked_out_at = Carbon::parse($workDate . ' ' . $defaultEnd);
                        $row->working_hours = $row->calculateWorkingHours();
                    }

                    $row->save();
                }
            });

            $audit->record('attendance_bulk_present', 'attendance', null, null, ['date' => $workDate, 'count' => $activeEmployees->count()]);
            return back()->with('success', "All active employees marked as Present for {$workDate}.");
        }

        // Save batch from daily table form
        if (!empty($validated['records'])) {
            DB::transaction(function () use ($validated, $workDate) {
                foreach ($validated['records'] as $item) {
                    $status = $item['status'] ?? 'Present';
                    if ($status === 'Unmarked') {
                        EmployeeAttendance::where('employee_id', $item['employee_id'])
                            ->whereDate('work_date', $workDate)
                            ->delete();
                        continue;
                    }

                    $row = EmployeeAttendance::firstOrNew([
                        'employee_id' => $item['employee_id'],
                        'work_date' => $workDate,
                    ]);

                    $row->status = $status;
                    $row->recorded_by = auth()->id();
                    $row->notes = $item['notes'] ?? null;

                    if ($status === 'Absent') {
                        $row->checked_in_at = null;
                        $row->checked_out_at = null;
                        $row->working_hours = 0.00;
                    } else {
                        $in = !empty($item['check_in']) ? Carbon::parse($workDate . ' ' . $item['check_in']) : null;
                        $out = !empty($item['check_out']) ? Carbon::parse($workDate . ' ' . $item['check_out']) : null;
                        $row->checked_in_at = $in;
                        $row->checked_out_at = $out;
                        $row->working_hours = $row->calculateWorkingHours();
                    }

                    $row->save();
                }
            });

            $audit->record('attendance_batch_saved', 'attendance', null, null, ['date' => $workDate]);
            return back()->with('success', "Attendance saved for {$workDate}.");
        }

        return back()->with('success', 'Attendance updated.');
    }
}
