<div class="heading">
    <div>
        <h1>Employee Advances</h1>
        <p>Create, track, and reconcile salary advances independently of payroll.</p>
    </div>
    @if(in_array(auth()->user()->role, ['Administrator / Owner', 'Manager', 'Accounts Staff']))
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createAdvanceModal">
            <i class="bi bi-plus-lg me-1"></i>New Advance
        </button>
    @endif
</div>

<div class="soft-kpi-grid soft-kpi-grid-3">
    <x-soft.kpi label="Total Advances" :value="'PKR ' . number_format($advanceTotals['received'] ?? 0, 2)" note="Active and repaid advances" icon="bi-wallet2" gradient="indigo" />
    <x-soft.kpi label="Repaid Through Payroll" :value="'PKR ' . number_format($advanceTotals['deducted'] ?? 0, 2)" note="Committed payroll deductions" icon="bi-check-circle-fill" gradient="emerald" valueClass="text-success" />
    <x-soft.kpi label="Outstanding Balance" :value="'PKR ' . number_format($advanceTotals['outstanding'] ?? 0, 2)" note="Available for future payroll" icon="bi-clock-history" gradient="amber" :valueClass="($advanceTotals['outstanding'] ?? 0) > 0 ? 'text-warning' : ''" />
</div>

<div class="card mb-4">
    <form method="get" action="/" class="filters d-flex flex-wrap align-items-end gap-2">
        <input type="hidden" name="page_name" value="employee-advances">
        <div style="min-width:220px">
            <label class="form-label mb-1">Employee</label>
            <select name="employee_id" class="form-select" onchange="this.form.submit()">
                <option value="">All Employees</option>
                @foreach($activeEmployees as $employee)
                    <option value="{{ $employee->id }}" {{ (string) request('employee_id') === (string) $employee->id ? 'selected' : '' }}>
                        {{ $employee->name }} ({{ $employee->employee_code ?: 'EMP-'.$employee->id }})
                    </option>
                @endforeach
            </select>
        </div>
        <div style="min-width:180px">
            <label class="form-label mb-1">Status</label>
            <select name="status" class="form-select" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                @foreach(['Outstanding','Partially Repaid','Fully Repaid','Cancelled'] as $status)
                    <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>{{ $status }}</option>
                @endforeach
            </select>
        </div>
        <a href="/?page_name=employee-advances" class="btn btn-outline-secondary">Reset</a>
    </form>
</div>

@if(isset($selectedAdvanceEmployee))
    @php
        $employeeAdvances = $selectedAdvanceEmployee->advances;
        $employeeReceived = $employeeAdvances->whereNull('cancelled_at')->sum('amount');
        $employeeDeducted = $employeeAdvances->whereNull('cancelled_at')->sum('total_deducted');
        $employeeOutstanding = $employeeAdvances->whereNull('cancelled_at')->sum('remaining_balance');
    @endphp
    <div class="card mb-4">
        <div class="card-head">
            <div>
                <h2 class="section-title">{{ $selectedAdvanceEmployee->name }} - Advance History</h2>
                <p class="section-sub">Original advances, payroll deductions, reversals, and remaining balances.</p>
            </div>
        </div>
        <div class="p-3">
            <div class="row g-3 mb-3">
                <div class="col-md-4"><strong>Total Advances:</strong> PKR {{ number_format($employeeReceived, 2) }}</div>
                <div class="col-md-4"><strong>Total Repaid:</strong> PKR {{ number_format($employeeDeducted, 2) }}</div>
                <div class="col-md-4"><strong>Outstanding:</strong> PKR {{ number_format($employeeOutstanding, 2) }}</div>
            </div>
            @foreach($employeeAdvances as $advance)
                <div class="border rounded-3 p-3 mb-3">
                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <div>
                            <strong class="font-monospace">{{ $advance->advance_number }}</strong>
                            <span class="status ms-2 {{ $advance->status === 'Fully Repaid' ? 'Delivered' : ($advance->status === 'Cancelled' ? 'Cancelled' : 'Pending') }}">{{ $advance->status }}</span>
                        </div>
                        <div class="small text-secondary">{{ $advance->advance_date->format('d M Y') }}</div>
                    </div>
                    <div class="row g-2 mt-2 small">
                        <div class="col-md-3"><span class="text-secondary d-block">Original Amount</span><strong>PKR {{ number_format($advance->amount, 2) }}</strong></div>
                        <div class="col-md-3"><span class="text-secondary d-block">Deducted</span><strong>PKR {{ number_format($advance->total_deducted, 2) }}</strong></div>
                        <div class="col-md-3"><span class="text-secondary d-block">Balance</span><strong>PKR {{ number_format($advance->remaining_balance, 2) }}</strong></div>
                        <div class="col-md-3"><span class="text-secondary d-block">Created By</span><strong>{{ $advance->createdBy?->name ?: '-' }}</strong></div>
                    </div>
                    @if($advance->description)<div class="small text-secondary mt-2">{{ $advance->description }}</div>@endif
                    @foreach($advance->transactions as $transaction)
                        <div class="d-flex flex-wrap justify-content-between gap-2 border-top pt-2 mt-2 small">
                            <span>
                                {{ $transaction->transaction_type }}
                                @if($transaction->payroll) · {{ $transaction->payroll->payroll_number }} · {{ $transaction->payroll->period_start->format('d M') }}–{{ $transaction->payroll->period_end->format('d M Y') }} @endif
                            </span>
                            <strong class="{{ $transaction->transaction_type === 'Reverse' ? 'text-success' : 'text-danger' }}">PKR {{ number_format($transaction->amount, 2) }}</strong>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
@endif

<div class="card">
    <div class="card-head"><div><h2 class="section-title">Advance Records</h2></div></div>
    <div class="table-wrap d-none d-md-block">
        <table class="table">
            <thead><tr><th>Advance</th><th>Employee</th><th>Advance Date</th><th>Original</th><th>Deducted</th><th>Balance</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($advances as $advance)
                    <tr>
                        <td><strong class="font-monospace text-primary">{{ $advance->advance_number }}</strong></td>
                        <td><strong>{{ $advance->employee?->name }}</strong><small class="d-block text-secondary">{{ $advance->employee?->employee_code }}</small></td>
                        <td>{{ $advance->advance_date->format('d M Y') }}</td>
                        <td>PKR {{ number_format($advance->amount, 2) }}</td>
                        <td>PKR {{ number_format($advance->total_deducted, 2) }}</td>
                        <td><strong>PKR {{ number_format($advance->remaining_balance, 2) }}</strong></td>
                        <td><span class="status {{ $advance->status === 'Fully Repaid' ? 'Delivered' : ($advance->status === 'Cancelled' ? 'Cancelled' : 'Pending') }}">{{ $advance->status }}</span></td>
                        <td>
                            <a class="btn btn-sm btn-outline-secondary" href="/?page_name=employee-advances&employee_id={{ $advance->employee_id }}">History</a>
                            @if(!$advance->cancelled_at && $advance->total_deducted == 0 && in_array(auth()->user()->role, ['Administrator / Owner','Manager']))
                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelAdvance_{{ $advance->id }}">Cancel</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8"><x-soft.empty icon="bi-wallet2" title="No advances found" message="Create an employee advance to begin tracking." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mobile-list d-md-none">
        @forelse($advances as $advance)
            <div class="mobile-record-card">
                <div class="mobile-record-top">
                    <div class="min-w-0">
                        <strong class="mobile-record-title d-block text-truncate">{{ $advance->employee?->name ?: 'Employee #' . $advance->employee_id }}</strong>
                        <div class="mobile-record-sub font-monospace">{{ $advance->advance_number }} · {{ $advance->advance_date->format('d M Y') }}</div>
                    </div>
                    <span class="status {{ $advance->status === 'Fully Repaid' ? 'Delivered' : ($advance->status === 'Cancelled' ? 'Cancelled' : 'Pending') }}">
                        {{ $advance->status }}
                    </span>
                </div>
                <div class="mobile-record-grid">
                    <div>
                        <span class="label">Original Amount</span>
                        <strong>PKR {{ number_format($advance->amount, 2) }}</strong>
                    </div>
                    <div>
                        <span class="label">Deducted</span>
                        <strong>PKR {{ number_format($advance->total_deducted, 2) }}</strong>
                    </div>
                    <div>
                        <span class="label">Balance</span>
                        <strong>PKR {{ number_format($advance->remaining_balance, 2) }}</strong>
                    </div>
                    <div>
                        <span class="label">Employee Code</span>
                        <strong>{{ $advance->employee?->employee_code ?: ('EMP-' . $advance->employee_id) }}</strong>
                    </div>
                </div>
                @if($advance->description)
                    <div class="small text-secondary mt-2">{{ $advance->description }}</div>
                @endif
                <div class="mobile-record-actions">
                    <a class="btn btn-sm btn-outline-secondary" href="/?page_name=employee-advances&employee_id={{ $advance->employee_id }}">View History</a>
                    @if(!$advance->cancelled_at && $advance->total_deducted == 0 && in_array(auth()->user()->role, ['Administrator / Owner','Manager']))
                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelAdvance_{{ $advance->id }}">Cancel</button>
                    @endif
                </div>
            </div>
        @empty
            <x-soft.empty icon="bi-wallet2" title="No advances found" message="Create an employee advance to begin tracking." />
        @endforelse
    </div>
    <x-soft.pagination :paginator="$advances" />
</div>

<div class="modal fade" id="createAdvanceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="{{ route('employee-advances.store') }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Create Employee Advance</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label">Employee *</label>
                    <select name="employee_id" class="form-select" required>
                        <option value="">Select employee</option>
                        @foreach($activeEmployees as $employee)<option value="{{ $employee->id }}">{{ $employee->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-6"><label class="form-label">Advance Amount (PKR) *</label><input type="number" name="amount" class="form-control" min="0.01" step="0.01" required></div>
                <div class="col-md-6"><label class="form-label">Advance Date *</label><input type="date" name="advance_date" class="form-control" value="{{ today()->toDateString() }}" required></div>
                <div class="col-12"><label class="form-label">Description / Remarks</label><textarea name="description" class="form-control" rows="3" maxlength="1000"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Create Advance</button></div>
        </form>
    </div>
</div>

@foreach($advances as $advance)
    @if(!$advance->cancelled_at && $advance->total_deducted == 0)
        <div class="modal fade" id="cancelAdvance_{{ $advance->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="post" action="{{ route('employee-advances.cancel', $advance->id) }}" class="modal-content">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title">Cancel Advance</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body"><p>Cancel {{ $advance->advance_number }} for <strong>{{ $advance->employee?->name }}</strong>?</p><label class="form-label">Cancellation Reason *</label><textarea name="cancel_reason" class="form-control" required minlength="3" maxlength="1000"></textarea></div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button type="submit" class="btn btn-danger">Cancel Advance</button></div>
                </form>
            </div>
        </div>
    @endif
@endforeach
