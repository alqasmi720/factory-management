<div class="heading">
    <div>
        <h1>Attendance Management</h1>
        <p>Daily shift recording, check-in/out tracking, and historical attendance logs.</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <a href="/?page_name=attendance&view=daily&date={{ $selectedDate }}" class="btn {{ $viewMode === 'daily' ? 'btn-primary' : 'btn-outline-secondary' }}">
            <i class="bi bi-calendar-day me-1"></i>Daily Attendance
        </a>
        <a href="/?page_name=attendance&view=history" class="btn {{ $viewMode === 'history' ? 'btn-primary' : 'btn-outline-secondary' }}">
            <i class="bi bi-clock-history me-1"></i>Attendance History
        </a>
        @if(auth()->user()->role === 'Administrator / Owner')
            <a href="/?page_name=settings" class="btn btn-outline-secondary" title="Configure Attendance Mode">
                <i class="bi bi-sliders me-1"></i>Settings
            </a>
        @endif
    </div>
</div>

{{-- VIEW 1: DAILY ATTENDANCE --}}
@if($viewMode === 'daily')
    {{-- Mode Indicator Alert --}}
    <div class="d-flex justify-content-between align-items-center p-3 mb-3 bg-white rounded-3 border">
        <div class="d-flex align-items-center gap-2">
            <span class="badge rounded-pill text-bg-primary px-3 py-2" style="font-size:12px">
                <i class="bi {{ $attendanceMethod === 'check_in_out' ? 'bi-stopwatch' : 'bi-check2-square' }} me-1"></i>
                Active Mode: {{ $attendanceMethod === 'check_in_out' ? 'Mode B (Check In / Check Out)' : 'Mode A (Present / Absent)' }}
            </span>
            <span class="text-secondary small">
                {{ $attendanceMethod === 'check_in_out' ? 'Records exact timestamps and computes working hours.' : 'Quickly records Present / Absent statuses.' }}
            </span>
        </div>
        @if(in_array(auth()->user()->role, ['Administrator / Owner', 'Manager', 'Operational Staff']))
            <form method="post" action="/attendance/bulk" onsubmit="return confirm('Mark all {{ $dailyTotalActive }} active staff as Present for {{ $selectedDate }}?')">
                @csrf
                <input type="hidden" name="work_date" value="{{ $selectedDate }}">
                <input type="hidden" name="action" value="all_present">
                <button type="submit" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-check-all me-1"></i>Mark All Present
                </button>
            </form>
        @endif
    </div>

    {{-- Daily Metrics --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card metric">
                <div class="metric-top"><span>Active Staff</span><span class="metric-icon tint-blue"><i class="bi bi-people"></i></span></div>
                <div class="metric-value">{{ $dailyTotalActive }}</div>
                <div class="metric-note">Expected workforce</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card metric">
                <div class="metric-top"><span>Present</span><span class="metric-icon tint-teal"><i class="bi bi-check2-circle"></i></span></div>
                <div class="metric-value text-success">{{ $dailyPresent }}</div>
                <div class="metric-note">{{ $dailyCheckedIn }} checked in on floor</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card metric">
                <div class="metric-top"><span>Absent</span><span class="metric-icon tint-purple"><i class="bi bi-x-circle"></i></span></div>
                <div class="metric-value text-danger">{{ $dailyAbsent }}</div>
                <div class="metric-note">Marked absent today</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card metric">
                <div class="metric-top"><span>Not Marked</span><span class="metric-icon tint-amber"><i class="bi bi-hourglass-split"></i></span></div>
                <div class="metric-value text-warning">{{ $dailyNotMarked }}</div>
                <div class="metric-note">Pending attendance entry</div>
            </div>
        </div>
    </div>

    {{-- Date Selection & Filter Card --}}
    <div class="card mb-4">
        <form method="get" action="/" class="filters d-flex flex-wrap align-items-center justify-content-between">
            <input type="hidden" name="page_name" value="attendance">
            <input type="hidden" name="view" value="daily">
            <div class="d-flex flex-wrap gap-2 align-items-center flex-grow-1">
                <div style="min-width: 170px;">
                    <label class="visually-hidden" for="attendanceDate">Attendance Date</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-calendar3 text-secondary"></i></span>
                        <input type="date" name="date" id="attendanceDate" value="{{ $selectedDate }}" class="form-control border-start-0" onchange="this.form.submit()">
                    </div>
                </div>
                <div style="min-width: 180px;">
                    <select name="department_id" class="form-select" onchange="this.form.submit()">
                        <option value="">All Departments</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>
                                {{ $dept->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div style="min-width: 220px; max-width: 320px;">
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search employee...">
                </div>
                <button type="submit" class="btn btn-outline-secondary">Filter</button>
                @if(request('date') != today()->toDateString() || request('department_id') || request('search'))
                    <a href="/?page_name=attendance&view=daily" class="btn btn-light text-secondary">Today</a>
                @endif
            </div>
            <div class="text-secondary small mt-2 mt-md-0">
                Date: <strong>{{ \Carbon\Carbon::parse($selectedDate)->format('l, d F Y') }}</strong>
            </div>
        </form>
    </div>

    {{-- Daily Attendance Table --}}
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="section-title">Staff Attendance Sheet</h2>
                <p class="section-sub">Quick action buttons allow instant check-in, check-out, or status updates without opening individual cards.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Department</th>
                        <th>Status</th>
                        <th>Check In</th>
                        <th>Check Out</th>
                        <th>Working Hours</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dailyEmployees as $emp)
                        @php($att = $dateAttendances->get($emp->id))
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center text-primary fw-bold" style="width: 34px; height: 34px; background: #e8effe; font-size: 13px; border: 1px solid #c7d7fc;">
                                        {{ strtoupper(substr($emp->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <a href="/?page_name=employee&id={{ $emp->id }}" class="fw-bold text-dark text-decoration-none">
                                            {{ $emp->name }}
                                        </a>
                                        <small class="d-block text-secondary font-monospace">{{ $emp->employee_code ?: ('EMP-' . $emp->id) }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="text-secondary small">{{ $emp->department?->name ?: 'General' }}</span>
                            </td>
                            <td>
                                @if(!$att)
                                    <span class="badge bg-light text-secondary border">Not Marked</span>
                                @elseif($att->status === 'Absent')
                                    <span class="status Cancelled">Absent</span>
                                @elseif($att->checked_in_at && !$att->checked_out_at)
                                    <span class="status In-Production">Checked In</span>
                                @else
                                    <span class="status Delivered">Present</span>
                                @endif
                            </td>
                            <td>
                                {{ $att?->checked_in_at ? \Carbon\Carbon::parse($att->checked_in_at)->format('h:i A') : '—' }}
                            </td>
                            <td>
                                {{ $att?->checked_out_at ? \Carbon\Carbon::parse($att->checked_out_at)->format('h:i A') : '—' }}
                            </td>
                            <td>
                                @if($att && $att->working_hours > 0)
                                    <strong class="text-dark">{{ $att->formatted_working_hours }}</strong>
                                    <span class="text-secondary small">({{ $att->working_hours }}h)</span>
                                @elseif($att && $att->checked_in_at && !$att->checked_out_at)
                                    <span class="text-primary small"><i class="bi bi-clock me-1"></i>Working...</span>
                                @else
                                    <span class="text-secondary">—</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1 align-items-center">
                                    @if($attendanceMethod === 'check_in_out')
                                        {{-- Mode B: Check In / Check Out --}}
                                        @if(!$att || !$att->checked_in_at)
                                            <form method="post" action="/employees/{{ $emp->id }}/attendance">
                                                @csrf
                                                <input type="hidden" name="work_date" value="{{ $selectedDate }}">
                                                <input type="hidden" name="action" value="check_in">
                                                <button type="submit" class="btn btn-sm btn-outline-primary" title="Check In Now">
                                                    Check In
                                                </button>
                                            </form>
                                        @elseif($att->checked_in_at && !$att->checked_out_at)
                                            <form method="post" action="/employees/{{ $emp->id }}/attendance">
                                                @csrf
                                                <input type="hidden" name="work_date" value="{{ $selectedDate }}">
                                                <input type="hidden" name="action" value="check_out">
                                                <button type="submit" class="btn btn-sm btn-outline-success" title="Check Out Now">
                                                    Check Out
                                                </button>
                                            </form>
                                        @endif

                                        <form method="post" action="/employees/{{ $emp->id }}/attendance">
                                            @csrf
                                            <input type="hidden" name="work_date" value="{{ $selectedDate }}">
                                            <input type="hidden" name="action" value="absent">
                                            <button type="submit" class="btn btn-sm {{ $att?->status === 'Absent' ? 'btn-danger' : 'btn-outline-secondary' }}" title="Mark Absent">
                                                Absent
                                            </button>
                                        </form>

                                        {{-- Custom time edit button --}}
                                        <button type="button" class="btn btn-sm btn-light border text-secondary" title="Edit Times"
                                            data-time="{{ json_encode([
                                                'empId' => $emp->id,
                                                'name' => $emp->name,
                                                'date' => $selectedDate,
                                                'status' => $att?->status ?? 'Present',
                                                'checkIn' => $att?->checked_in_at ? \Carbon\Carbon::parse($att->checked_in_at)->format('H:i') : '',
                                                'checkOut' => $att?->checked_out_at ? \Carbon\Carbon::parse($att->checked_out_at)->format('H:i') : '',
                                                'notes' => $att?->notes ?? '',
                                            ]) }}"
                                            onclick="openTimeModal(JSON.parse(this.dataset.time))">
                                            <i class="bi bi-clock-history"></i>
                                        </button>
                                    @else
                                        {{-- Mode A: Present / Absent --}}
                                        <form method="post" action="/employees/{{ $emp->id }}/attendance">
                                            @csrf
                                            <input type="hidden" name="work_date" value="{{ $selectedDate }}">
                                            <input type="hidden" name="action" value="present">
                                            <button type="submit" class="btn btn-sm {{ $att?->status === 'Present' ? 'btn-success' : 'btn-outline-success' }}">
                                                Present
                                            </button>
                                        </form>
                                        <form method="post" action="/employees/{{ $emp->id }}/attendance">
                                            @csrf
                                            <input type="hidden" name="work_date" value="{{ $selectedDate }}">
                                            <input type="hidden" name="action" value="absent">
                                            <button type="submit" class="btn btn-sm {{ $att?->status === 'Absent' ? 'btn-danger' : 'btn-outline-secondary' }}">
                                                Absent
                                            </button>
                                        </form>
                                    @endif

                                    @if($att)
                                        <form method="post" action="/employees/{{ $emp->id }}/attendance" data-confirm="{{ 'Clear attendance record for ' . $emp->name . '?' }}" onsubmit="return confirm(this.dataset.confirm)">
                                            @csrf
                                            <input type="hidden" name="work_date" value="{{ $selectedDate }}">
                                            <input type="hidden" name="action" value="clear">
                                            <button type="submit" class="btn btn-sm btn-light text-danger border-0 p-1" title="Clear Record">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty">
                                <i class="bi bi-people"></i>
                                <p>No active employees found.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Custom Time Modal --}}
    <div class="modal fade" id="customTimeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="post" id="customTimeForm" class="modal-content">
                @csrf
                <input type="hidden" name="action" value="custom_time">
                <input type="hidden" name="work_date" id="modalWorkDate">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEmpTitle">Record Working Hours</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Attendance Status</label>
                        <select name="status" id="modalStatus" class="form-select">
                            <option value="Present">Present</option>
                            <option value="Absent">Absent</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Check In Time</label>
                            <input type="time" name="check_in" id="modalCheckIn" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Check Out Time</label>
                            <input type="time" name="check_out" id="modalCheckOut" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Shift Notes / Reason</label>
                        <input type="text" name="notes" id="modalNotes" class="form-control" placeholder="e.g. Approved late arrival, overtime 1h">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Times</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function openTimeModal(data) {
        document.getElementById('customTimeForm').action = '/employees/' + data.empId + '/attendance';
        document.getElementById('modalEmpTitle').textContent = 'Attendance Times: ' + data.name;
        document.getElementById('modalWorkDate').value = data.date;
        document.getElementById('modalStatus').value = data.status;
        document.getElementById('modalCheckIn').value = data.checkIn;
        document.getElementById('modalCheckOut').value = data.checkOut;
        document.getElementById('modalNotes').value = data.notes;
        const modal = new bootstrap.Modal(document.getElementById('customTimeModal'));
        modal.show();
    }
    </script>

{{-- VIEW 2: OVERALL ATTENDANCE HISTORY --}}
@else
    <div class="card mb-4">
        <form method="get" action="/" class="filters d-flex flex-wrap align-items-center gap-2">
            <input type="hidden" name="page_name" value="attendance">
            <input type="hidden" name="view" value="history">

            <div style="min-width: 170px;">
                <label class="form-label small mb-1">Month:</label>
                <input type="month" name="month" value="{{ $historyMonth }}" class="form-control form-control-sm" onchange="this.form.submit()">
            </div>
            <div style="min-width: 200px;">
                <label class="form-label small mb-1">Employee:</label>
                <select name="employee_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Employees</option>
                    @foreach($allEmployeesList as $e)
                        <option value="{{ $e->id }}" {{ request('employee_id') == $e->id ? 'selected' : '' }}>
                            {{ $e->name }} ({{ $e->employee_code ?: ('EMP-' . $e->id) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div style="min-width: 180px;">
                <label class="form-label small mb-1">Department:</label>
                <select name="department_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Departments</option>
                    @foreach($departments as $d)
                        <option value="{{ $d->id }}" {{ request('department_id') == $d->id ? 'selected' : '' }}>
                            {{ $d->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div style="min-width: 140px;">
                <label class="form-label small mb-1">Status:</label>
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="Present" {{ request('status') === 'Present' ? 'selected' : '' }}>Present</option>
                    <option value="Absent" {{ request('status') === 'Absent' ? 'selected' : '' }}>Absent</option>
                </select>
            </div>
            <div class="d-flex align-items-end pt-3">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Apply Filters</button>
                @if(request('employee_id') || request('department_id') || request('status'))
                    <a href="/?page_name=attendance&view=history" class="btn btn-sm btn-light ms-1">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="section-title">Historical Shift & Attendance Logs</h2>
                <p class="section-sub">Preserved attendance records for all active and archived factory personnel.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Employee</th>
                        <th>Department</th>
                        <th>Status</th>
                        <th>Check In</th>
                        <th>Check Out</th>
                        <th>Working Hours</th>
                        <th>Recorded By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($historyRecords as $hist)
                        <tr>
                            <td>
                                <strong>{{ $hist->work_date->format('d M Y') }}</strong>
                                <small class="d-block text-secondary">{{ $hist->work_date->format('l') }}</small>
                            </td>
                            <td>
                                <a href="/?page_name=employee&id={{ $hist->employee_id }}" class="fw-bold text-dark text-decoration-none">
                                    {{ $hist->employee?->name ?? 'Former Employee #' . $hist->employee_id }}
                                </a>
                                <small class="d-block text-secondary font-monospace">{{ $hist->employee?->employee_code ?: ('EMP-' . $hist->employee_id) }}</small>
                            </td>
                            <td>{{ $hist->employee?->department?->name ?: 'General' }}</td>
                            <td>
                                <span class="status {{ $hist->status === 'Present' ? 'Delivered' : 'Cancelled' }}">
                                    {{ $hist->status }}
                                </span>
                            </td>
                            <td>{{ $hist->checked_in_at ? \Carbon\Carbon::parse($hist->checked_in_at)->format('h:i A') : '—' }}</td>
                            <td>{{ $hist->checked_out_at ? \Carbon\Carbon::parse($hist->checked_out_at)->format('h:i A') : '—' }}</td>
                            <td>
                                @if($hist->working_hours > 0)
                                    <strong>{{ $hist->formatted_working_hours }}</strong>
                                    <small class="text-secondary">({{ $hist->working_hours }} hrs)</small>
                                @else
                                    <span class="text-secondary">—</span>
                                @endif
                            </td>
                            <td class="text-secondary small">{{ $hist->recordedBy?->name ?: 'System' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty">
                                <i class="bi bi-clock-history"></i>
                                <p>No attendance logs match the filter criteria.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">
            {{ $historyRecords->links() }}
        </div>
    </div>
@endif
