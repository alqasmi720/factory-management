<div class="heading">
    <div>
        <h1>Payroll & Compensation</h1>
        <p>Generate period payroll, compute attendance hours, disburse salaries, and print payslips.</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <a href="/?page_name=archived-payroll" class="btn btn-outline-secondary">
            <i class="bi bi-archive me-1"></i>Archived Payroll
        </a>
        @if(in_array(auth()->user()->role, ['Administrator / Owner', 'Manager', 'Accounts Staff']))
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#generatePayrollModal">
                <i class="bi bi-calculator me-1"></i>Generate Payroll
            </button>
        @endif
    </div>
</div>

{{-- Payroll Summary KPIs --}}
<div class="soft-kpi-grid soft-kpi-grid-4">
    <x-soft.kpi label="This Week's Disbursements" :value="'PKR ' . number_format($currentWeekTotal, 0)" note="Cleared weekly payroll" icon="bi-wallet2" gradient="emerald" />
    <x-soft.kpi label="This Month's Disbursements" :value="'PKR ' . number_format($currentMonthTotal, 0)" note="Cleared monthly payroll" icon="bi-cash-stack" gradient="info" />
    <x-soft.kpi label="Unpaid / Pending Salaries" :value="'PKR ' . number_format($pendingUnpaidTotal, 0)" note="Generated & awaiting payment" icon="bi-clock-history" gradient="amber" :valueClass="$pendingUnpaidTotal > 0 ? 'text-warning' : ''" />
    <x-soft.kpi label="Cumulative Paid Overall" :value="'PKR ' . number_format($totalPaidOverall, 0)" note="Historical payroll records" icon="bi-check-circle-fill" gradient="indigo" valueClass="text-success" />
</div>

{{-- Filters Card --}}
<div class="card mb-4">
    <form method="get" action="/" class="filters d-flex flex-wrap align-items-end gap-2">
        <input type="hidden" name="page_name" value="payroll">
        @if(request('per_page'))<input type="hidden" name="per_page" value="{{ request('per_page') }}">@endif

        <div style="min-width: 140px;">
            <label class="form-label mb-1">Pay Frequency</label>
            <select name="period_type" class="form-select" onchange="this.form.submit()">
                <option value="">All Types</option>
                <option value="weekly" {{ request('period_type') === 'weekly' ? 'selected' : '' }}>Weekly</option>
                <option value="monthly" {{ request('period_type') === 'monthly' ? 'selected' : '' }}>Monthly</option>
            </select>
        </div>
        <div style="min-width: 150px;">
            <label class="form-label mb-1">Payment Status</label>
            <select name="payment_status" class="form-select" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                <option value="Unpaid" {{ request('payment_status') === 'Unpaid' ? 'selected' : '' }}>Unpaid Only</option>
                <option value="Paid" {{ request('payment_status') === 'Paid' ? 'selected' : '' }}>Paid Only</option>
            </select>
        </div>
        <div style="min-width: 180px;">
            <label class="form-label mb-1">Department</label>
            <select name="department_id" class="form-select" onchange="this.form.submit()">
                <option value="">All Departments</option>
                @foreach($departments as $d)
                    <option value="{{ $d->id }}" {{ request('department_id') == $d->id ? 'selected' : '' }}>
                        {{ $d->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div style="min-width: 200px;">
            <label class="form-label mb-1">Employee</label>
            <select name="employee_id" class="form-select" onchange="this.form.submit()">
                <option value="">All Employees</option>
                @foreach($activeEmployees as $ae)
                    <option value="{{ $ae->id }}" {{ request('employee_id') == $ae->id ? 'selected' : '' }}>
                        {{ $ae->name }} ({{ $ae->employee_code ?: ('EMP-' . $ae->id) }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-outline-secondary">Filter</button>
            @if(request('period_type') || request('payment_status') || request('department_id') || request('employee_id'))
                <a href="/?page_name=payroll" class="btn btn-outline-secondary">Reset</a>
            @endif
        </div>
    </form>
</div>

{{-- Payroll Table --}}
<div class="card">
    <div class="card-head">
        <div>
            <h2 class="section-title">Payroll Records</h2>
            <p class="section-sub">Generated payroll registers, attendance summaries, and individual payslips.</p>
        </div>
    </div>
    <div class="table-wrap d-none d-md-block">
        <table class="table table-hover align-middle payroll-table mb-0">
    <thead>
        <tr>
            <th style="width:18%">Employee</th>
            <th style="width:14%">Payroll / Period</th>
            <th style="width:11%">Attendance</th>
            <th style="width:21%">Pay Breakdown</th>
            <th style="width:9%">Status</th>
            <th style="width:27%">Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse($payrolls as $pay)
            @php($summary = $pay->attendance_summary ?? [])
            @php($role = auth()->user()->role)
            @php($canManage = in_array($role, ['Administrator / Owner', 'Manager', 'Accounts Staff']))
            <tr>
                {{-- Employee + Department --}}
                <td>
                    <a href="/?page_name=employee&id={{ $pay->employee_id }}" class="fw-bold text-dark text-decoration-none d-block">
                        {{ $pay->employee?->name ?? 'Staff #' . $pay->employee_id }}
                    </a>
                    <small class="text-secondary font-monospace">{{ $pay->employee?->employee_code ?: ('EMP-' . $pay->employee_id) }}</small>
                    <span class="badge bg-light text-secondary border ms-1">{{ $pay->employee?->department?->name ?: 'General' }}</span>
                </td>

                {{-- Payroll # + Period --}}
                <td>
                    <strong class="font-monospace text-primary d-block" style="font-size:13px">{{ $pay->payroll_number }}</strong>
                    <small class="text-secondary">
                        {{ $pay->period_start->format('d M') }} – {{ $pay->period_end->format('d M Y') }}
                    </small>
                    <small class="d-block text-secondary text-capitalize">{{ $pay->period_type }}</small>
                </td>

                {{-- Attendance --}}
                <td class="small">
                    <span class="text-success d-block"><i class="bi bi-check-circle me-1"></i>{{ $summary['present_days'] ?? 0 }} Present</span>
                    <span class="text-danger d-block"><i class="bi bi-x-circle me-1"></i>{{ $summary['absent_days'] ?? 0 }} Absent</span>
                    @if(!empty($summary['total_working_hours']))
                        <span class="text-muted d-block"><i class="bi bi-clock me-1"></i>{{ $summary['total_working_hours'] }} hrs</span>
                    @endif
                </td>

                {{-- Basic, bonuses, deductions, net --}}
                <td class="small">
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">Basic</span>
                        <span>PKR {{ number_format($pay->basic_pay, 2) }}</span>
                    </div>
                    @if($pay->bonuses > 0)
                        <div class="d-flex justify-content-between text-success">
                            <span>Bonus</span>
                            <span>+ PKR {{ number_format($pay->bonuses, 2) }}</span>
                        </div>
                    @endif
                    @if($pay->deductions > 0)
                        <div class="d-flex justify-content-between text-danger">
                            <span>Deductions</span>
                            <span>- PKR {{ number_format($pay->deductions, 2) }}</span>
                        </div>
                    @endif
                    @if($pay->advance_deductions > 0)
                        <div class="d-flex justify-content-between text-danger">
                            <span>Advance</span>
                            <span>- PKR {{ number_format($pay->advance_deductions, 2) }}</span>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between border-top mt-1 pt-1">
                        <strong>Net Pay</strong>
                        <strong class="text-dark" style="font-size:14px">PKR {{ number_format($pay->net_pay, 2) }}</strong>
                    </div>
                </td>

                {{-- Status + Paid date --}}
                <td>
                    <span class="status {{ $pay->payment_status === 'Paid' ? 'Delivered' : 'Pending' }}">
                        {{ $pay->payment_status }}
                    </span>
                    <small class="d-block text-secondary mt-1">
                        {{ $pay->paid_at ? $pay->paid_at->format('d M Y') : 'Unpaid' }}
                    </small>
                </td>

                <td>
    <div class="payroll-actions">
        <a href="/documents/payroll/{{ $pay->id }}/payslip" target="_blank" class="pa-btn pa-neutral">
            <svg class="pa-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M6 9V2h12v7"/>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                <rect x="6" y="14" width="12" height="8" rx="1"/>
            </svg>
            <span>Payslip</span>
        </a>

        @if($pay->payment_status !== 'Paid' && $canManage)
            <button type="button" class="pa-btn pa-success"
                    data-bs-toggle="modal" data-bs-target="#markPaidModal_{{ $pay->id }}">
                <svg class="pa-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 12l2 2 4-4"/>
                    <circle cx="12" cy="12" r="9"/>
                </svg>
                <span>Mark Paid</span>
            </button>
        @endif

        @if($role === 'Administrator / Owner')
            <button type="button" class="pa-btn pa-primary"
                    data-bs-toggle="modal" data-bs-target="#overrideAttendanceModal_{{ $pay->id }}">
                <svg class="pa-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 7v5l3 2"/>
                </svg>
                <span>Days / Hours</span>
            </button>
        @endif

        @if($canManage)
            <button type="button" class="pa-btn pa-primary"
                    data-bs-toggle="modal" data-bs-target="#editPayrollModal_{{ $pay->id }}">
                <svg class="pa-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 20h9"/>
                    <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                </svg>
                <span>Edit</span>
            </button>
            <button type="button" class="pa-btn pa-danger"
                    data-bs-toggle="modal" data-bs-target="#cancelPayrollModal_{{ $pay->id }}">
                <svg class="pa-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6L6 18"/>
                    <path d="M6 6l12 12"/>
                </svg>
                <span>Cancel</span>
            </button>
        @endif
    </div>
</td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="p-0">
                    <x-soft.empty icon="bi-cash-stack" title="No payroll records found" message="Click &quot;Generate Payroll&quot; to calculate period earnings." />
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
    </div>
    <div class="mobile-list d-md-none">
        @forelse($payrolls as $pay)
            <div class="mobile-record-card">
                @php($summary = $pay->attendance_summary ?? [])
                <div class="mobile-record-top">
                    <div class="min-w-0">
                        <a href="/?page_name=employee&id={{ $pay->employee_id }}" class="mobile-record-title d-block text-truncate">{{ $pay->employee?->name ?? 'Staff #' . $pay->employee_id }}</a>
                        <div class="mobile-record-sub font-monospace">{{ $pay->payroll_number }} · {{ $pay->period_start->format('d M') }}–{{ $pay->period_end->format('d M Y') }}</div>
                    </div>
                    <span class="status {{ $pay->payment_status === 'Paid' ? 'Delivered' : 'Pending' }}">{{ $pay->payment_status }}</span>
                </div>
                <div class="mobile-record-grid">
                    <div>
                        <span class="label">Net Pay</span>
                        <strong class="tabular-nums">PKR {{ number_format($pay->net_pay, 2) }}</strong>
                    </div>
                    <div>
                        <span class="label">Paid Date</span>
                        <strong>{{ $pay->paid_at ? $pay->paid_at->format('d M Y') : 'Unpaid' }}</strong>
                    </div>
                    <div>
                        <span class="label">Attendance</span>
                        <strong>{{ $summary['present_days'] ?? 0 }} present / {{ $summary['absent_days'] ?? 0 }} absent</strong>
                    </div>
                    <div>
                        <span class="label">Work Hours</span>
                        <strong>{{ number_format((float) ($summary['total_working_hours'] ?? 0), 2) }} hrs</strong>
                    </div>
                </div>
                <div class="mobile-record-actions">
                    <a href="/documents/payroll/{{ $pay->id }}/payslip" target="_blank" class="btn btn-sm btn-outline-secondary">Payslip</a>
                    <a href="/documents/payroll/{{ $pay->id }}/payslip.pdf" class="btn btn-sm btn-outline-primary">PDF</a>
                    @if(auth()->user()->role === 'Administrator / Owner')
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#overrideAttendanceModal_{{ $pay->id }}">Edit days / hours</button>
                    @endif
                    @if(in_array(auth()->user()->role, ['Administrator / Owner', 'Manager', 'Accounts Staff']))
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editPayrollModal_{{ $pay->id }}">Edit Payroll</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelPayrollModal_{{ $pay->id }}">Cancel</button>
                    @endif
                    @if($pay->payment_status !== 'Paid' && in_array(auth()->user()->role, ['Administrator / Owner', 'Manager', 'Accounts Staff']))
                        <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#markPaidModal_{{ $pay->id }}">Mark Paid</button>
                    @endif
                </div>
            </div>
        @empty
            <x-soft.empty icon="bi-cash-stack" title="No payroll records found" message="Click &quot;Generate Payroll&quot; to calculate period earnings." />
        @endforelse
    </div>
    <x-soft.pagination :paginator="$payrolls" />
</div>

{{-- Owner-only overrides for the attendance summary saved with each payroll record --}}
@if(auth()->user()->role === 'Administrator / Owner')
    @foreach($payrolls as $pay)
        @php($summary = $pay->attendance_summary ?? [])
        @php($periodDays = (int) $pay->period_start->diffInDays($pay->period_end) + 1)
        @php($overrideAttempt = old('_payroll_override_id') == $pay->id)
        <div class="modal fade" id="overrideAttendanceModal_{{ $pay->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="post" action="{{ route('payroll.attendance-override', $pay->id) }}" class="modal-content">
                    @csrf
                    <input type="hidden" name="_payroll_override_id" value="{{ $pay->id }}">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit payroll days / hours</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @if($overrideAttempt && $errors->any())
                            <div class="alert alert-danger" role="alert">
                                <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                            </div>
                        @endif
                        <p class="text-secondary">Payroll {{ $pay->payroll_number }} · {{ $pay->employee?->name }} · {{ $periodDays }} days in period</p>
                        <div class="notice mb-3">This changes the attendance summary on this payroll and its payslip. It does not change the attendance register or the payment amount.</div>
                        <div class="row g-3">
                            <div class="col-6">
                                <label class="form-label" for="overridePresentDays_{{ $pay->id }}">Present days</label>
                                <input class="form-control" id="overridePresentDays_{{ $pay->id }}" type="number" name="present_days" min="0" max="{{ $periodDays }}" step="1" value="{{ $overrideAttempt ? old('present_days', $summary['present_days'] ?? 0) : ($summary['present_days'] ?? 0) }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="overrideAbsentDays_{{ $pay->id }}">Absent days</label>
                                <input class="form-control" id="overrideAbsentDays_{{ $pay->id }}" type="number" name="absent_days" min="0" max="{{ $periodDays }}" step="1" value="{{ $overrideAttempt ? old('absent_days', $summary['absent_days'] ?? 0) : ($summary['absent_days'] ?? 0) }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="overrideWorkingHours_{{ $pay->id }}">Total working hours</label>
                                <input class="form-control" id="overrideWorkingHours_{{ $pay->id }}" type="number" name="total_working_hours" min="0" max="{{ $periodDays * 24 }}" step="0.01" value="{{ $overrideAttempt ? old('total_working_hours', $summary['total_working_hours'] ?? 0) : ($summary['total_working_hours'] ?? 0) }}" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save override</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endif

{{-- Edit and cancel payroll modals --}}
@foreach($payrolls as $pay)
    @if(in_array(auth()->user()->role, ['Administrator / Owner', 'Manager', 'Accounts Staff']))
        @php($activeAdvanceTransactions = $pay->advanceTransactions->where('transaction_type', 'Deduction')->whereNull('reversed_at')->values())
        <div class="modal fade" id="editPayrollModal_{{ $pay->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <form method="post" action="{{ route('payroll.edit', $pay->id) }}" class="modal-content">
                    @csrf
                    <input type="hidden" name="_payroll_edit_id" value="{{ $pay->id }}">
                    <div class="modal-header"><h5 class="modal-title">Edit Payroll {{ $pay->payroll_number }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="notice mb-3">Changes are audited and any existing advance deductions will be recalculated. Paid payroll edits create a corrected salary payment record.</div>
                        <div class="row g-3">
                            <div class="col-md-4"><label class="form-label">Basic Pay *</label><input type="number" name="basic_pay" class="form-control" min="0" step="0.01" value="{{ $pay->basic_pay }}" required></div>
                            <div class="col-md-4"><label class="form-label">Bonuses</label><input type="number" name="bonuses" class="form-control" min="0" step="0.01" value="{{ $pay->bonuses }}"></div>
                            <div class="col-md-4"><label class="form-label">Other Deductions</label><input type="number" name="deductions" class="form-control" min="0" step="0.01" value="{{ $pay->deductions }}"></div>
                            <div class="col-12">
                                <label class="form-label">Advance Deductions</label>
                                @foreach(range(0, 2) as $i)
                                    @php($existing = $activeAdvanceTransactions->get($i))
                                    @php($existingAdvanceId = $existing?->advance_id)
                                    @php($existingAmount = $existing?->amount)
                                    <div class="row g-2 mb-2 edit-advance-row">
                                        <div class="col-md-8">
                                            <select name="advance_deductions[{{ $i }}][advance_id]" class="form-select edit-advance-select {{ (int)old('_payroll_edit_id') === (int)$pay->id && $errors->has('advance_deductions.'.$i.'.amount') ? 'is-invalid' : '' }}">
                                                <option value="">No advance deduction</option>
                                                @foreach($activePayrollAdvances ?? [] as $advance)
                                                    @if($advance->employee_id == $pay->employee_id)
                                                        <option value="{{ $advance->id }}" {{ ((int)old('_payroll_edit_id') === (int)$pay->id ? (int)old('advance_deductions.'.$i.'.advance_id', $existingAdvanceId) : (int)$existingAdvanceId) === $advance->id ? 'selected' : '' }}>{{ $advance->advance_number }} - Balance PKR {{ number_format($advance->remaining_balance, 2) }}</option>
                                                    @endif
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-4"><input type="number" name="advance_deductions[{{ $i }}][amount]" class="form-control edit-advance-amount {{ (int)old('_payroll_edit_id') === (int)$pay->id && $errors->has('advance_deductions.'.$i.'.amount') ? 'is-invalid' : '' }}" min="0.01" step="0.01" value="{{ (int)old('_payroll_edit_id') === (int)$pay->id ? old('advance_deductions.'.$i.'.amount', $existingAmount) : $existingAmount }}" placeholder="Amount"></div>
                                        @if((int)old('_payroll_edit_id') === (int)$pay->id && $errors->has('advance_deductions.'.$i.'.amount'))
                                            <div class="col-12"><div class="invalid-feedback d-block">{{ $errors->first('advance_deductions.'.$i.'.amount') }}</div></div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                            <div class="col-12"><label class="form-label">Payroll Notes</label><input type="text" name="notes" class="form-control" value="{{ $pay->notes }}"></div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save and Recalculate</button></div>
                </form>
            </div>
        </div>
        <div class="modal fade" id="cancelPayrollModal_{{ $pay->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="post" action="{{ route('payroll.cancel', $pay->id) }}" class="modal-content" data-confirm="Cancel and archive payroll {{ $pay->payroll_number }}? Advance deductions will be released and paid payroll records will be voided." onsubmit="return confirm(this.dataset.confirm)">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title">Cancel Payroll {{ $pay->payroll_number }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <p>Employee: <strong>{{ $pay->employee?->name }}</strong><br>Net pay: <strong>PKR {{ number_format($pay->net_pay, 2) }}</strong></p>
                        @if($pay->payment_status === 'Paid')<div class="alert alert-warning">This payroll is already paid. Cancellation will void the existing salary payment and create a financial correction trail.</div>@endif
                        <label class="form-label">Cancellation Reason *</label>
                        <textarea name="cancellation_reason" class="form-control" required minlength="3" maxlength="1000"></textarea>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button type="submit" class="btn btn-danger">Cancel and Archive</button></div>
                </form>
            </div>
        </div>
    @endif
@endforeach

{{-- Mark Paid Modals (rendered outside .card / .table-wrap stacking & overflow contexts) --}}
@foreach($payrolls as $pay)
    @if($pay->payment_status !== 'Paid' && in_array(auth()->user()->role, ['Administrator / Owner', 'Manager', 'Accounts Staff']))
        <div class="modal fade" id="markPaidModal_{{ $pay->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="post" action="/payroll/{{ $pay->id }}/paid" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Record Salary Payment</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-3">
                            Marking payroll <strong>{{ $pay->payroll_number }}</strong> (Amount: <strong>PKR {{ number_format($pay->net_pay, 2) }}</strong>) as Paid for <strong>{{ $pay->employee?->name }}</strong>.
                        </p>
                        <div class="mb-3">
                            <label class="form-label">Payment Date *</label>
                            <input type="date" name="paid_at" value="{{ today()->toDateString() }}" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Payment Method *</label>
                            <select name="payment_method" class="form-select" required>
                                <option value="Cash">Cash</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Cheque">Cheque</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <input type="text" name="notes" class="form-control" placeholder="Optional transaction note">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Confirm Payment</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endforeach

{{-- Generate Payroll Modal --}}
<div class="modal fade" id="generatePayrollModal" tabindex="-1" aria-labelledby="generateModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="post" action="/payroll/generate" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="generateModalTitle"><i class="bi bi-calculator me-2 text-primary"></i>Generate Period Payroll</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Pay Period Frequency *</label>
                        <select name="period_type" id="genPeriodType" class="form-select" onchange="adjustDates(this.value)" required>
                            <option value="monthly">Monthly</option>
                            <option value="weekly">Weekly</option>
                        </select>
                        <div class="form-text">Pulls eligible active staff on this pay cycle</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Target Employee(s) *</label>
                        <select name="employee_id" class="form-select" required>
                            <option value="all">All Active Staff (on selected pay type)</option>
                            @foreach($activeEmployees as $emp)
                                <option value="{{ $emp->id }}">
                                    {{ $emp->name }} ({{ $emp->employee_code ?: ('EMP-' . $emp->id) }} · {{ ucfirst($emp->pay_type) }} · PKR {{ number_format($emp->pay_amount ?: $emp->weekly_pay, 0) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Period Start Date *</label>
                        <input type="date" name="period_start" id="genStartDate" class="form-control" value="{{ now()->startOfMonth()->toDateString() }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Period End Date *</label>
                        <input type="date" name="period_end" id="genEndDate" class="form-control" value="{{ now()->endOfMonth()->toDateString() }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Bonus / Production Incentive (PKR)</label>
                        <input type="number" step="0.01" min="0" name="bonuses" value="0" class="form-control" placeholder="0.00">
                        <div class="form-text">Added to net pay (e.g. attendance bonus, overtime)</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Advance Deduction</label>
                        <select name="advance_deductions[0][advance_id]" class="form-select" id="generationAdvanceSelect">
                            <option value="">No employee advance deduction</option>
                            @foreach($activePayrollAdvances ?? [] as $advance)
                                <option value="{{ $advance->id }}">{{ $advance->employee?->name }} - {{ $advance->advance_number }} (Balance PKR {{ number_format($advance->remaining_balance, 2) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Advance Deduction Amount (PKR)</label>
                        <input type="number" step="0.01" min="0.01" name="advance_deductions[0][amount]" class="form-control" id="generationAdvanceAmount" placeholder="0.00">
                        <div class="form-text">Select one employee and one outstanding advance for this payroll run.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Payroll Notes / Remarks</label>
                        <input type="text" name="notes" class="form-control" placeholder="e.g. Regular monthly payroll run for floor staff">
                    </div>
                </div>

                <div class="notice mt-3">
                    <i class="bi bi-info-circle me-1"></i>
                    <strong>Important Factory Rule:</strong> Base pay rates are snapshotted onto each generated record. Future salary changes will never affect historical payroll. Attendance days and working hours are compiled from the shift register, and an Administrator / Owner can correct the saved summary.
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Generate Payroll Records</button>
            </div>
        </form>
    </div>
</div>

<script>
function adjustDates(type) {
    const start = document.getElementById('genStartDate');
    const end = document.getElementById('genEndDate');
    const now = new Date();
    const fmtDate = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    if (type === 'weekly') {
        const day = now.getDay();
        const diffToMonday = day === 0 ? -6 : 1 - day;
        const first = new Date(now.getFullYear(), now.getMonth(), now.getDate() + diffToMonday);
        const last = new Date(first.getFullYear(), first.getMonth(), first.getDate() + 6);
        start.value = fmtDate(first);
        end.value = fmtDate(last);
    } else {
        const first = new Date(now.getFullYear(), now.getMonth(), 1);
        const last = new Date(now.getFullYear(), now.getMonth() + 1, 0);
        start.value = fmtDate(first);
        end.value = fmtDate(last);
    }
}
</script>

<script>
(() => {
    const form = document.querySelector('#generatePayrollModal form');
    const advance = document.getElementById('generationAdvanceSelect');
    const amount = document.getElementById('generationAdvanceAmount');
    if (!form || !advance || !amount) return;
    const syncRequired = () => {
        amount.required = Boolean(advance.value);
        if (!advance.value) {
            amount.classList.remove('is-invalid');
        }
    };
    advance.addEventListener('change', syncRequired);
    form.addEventListener('submit', event => {
        syncRequired();
        if (advance.value && (!amount.value || Number(amount.value) <= 0)) {
            event.preventDefault();
            amount.classList.add('is-invalid');
            amount.reportValidity();
        }
    });
    syncRequired();
})();
</script>
<script>
document.querySelectorAll('.edit-advance-row').forEach(row => {
    const advance = row.querySelector('.edit-advance-select');
    const amount = row.querySelector('.edit-advance-amount');
    const form = row.closest('form');
    if (!advance || !amount || !form) return;
    const syncRequired = () => {
        amount.required = Boolean(advance.value);
        if (!advance.value) amount.classList.remove('is-invalid');
    };
    advance.addEventListener('change', syncRequired);
    form.addEventListener('submit', event => {
        syncRequired();
        const selectedRows = [...form.querySelectorAll('.edit-advance-row')];
        const invalid = selectedRows.find(item => {
            const selected = item.querySelector('.edit-advance-select').value;
            const value = item.querySelector('.edit-advance-amount').value;
            return selected && (!value || Number(value) <= 0);
        });
        if (invalid) {
            event.preventDefault();
            const invalidAmount = invalid.querySelector('.edit-advance-amount');
            invalidAmount.classList.add('is-invalid');
            invalidAmount.reportValidity();
        }
    });
    syncRequired();
});
</script>
@if(old('_payroll_edit_id') && $errors->any())
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById(@json('editPayrollModal_' . old('_payroll_edit_id')));
            if (modal) bootstrap.Modal.getOrCreateInstance(modal).show();
        });
    </script>
@endif
@if(old('_payroll_override_id') && $errors->any())
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById(@json('overrideAttendanceModal_' . old('_payroll_override_id')));
            if (modal) bootstrap.Modal.getOrCreateInstance(modal).show();
        });
    </script>
@endif
