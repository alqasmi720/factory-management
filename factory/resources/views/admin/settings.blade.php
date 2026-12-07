<div class="heading">
    <div>
        <h1>System Settings</h1>
        <p>Configure factory details, documents, and employee attendance modes.</p>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-head">
                <div>
                    <h2 class="section-title"><i class="bi bi-clock-history me-2 text-primary"></i>Attendance & Shift Settings</h2>
                    <p class="section-sub">Configure attendance method and standard working hours for the factory.</p>
                </div>
            </div>
            <div class="p-3">
                @php
                    $attMethod = optional($settings->firstWhere('key','attendance_method'))->value ?: 'check_in_out';
                    $workingHours = optional($settings->firstWhere('key','standard_working_hours'))->value ?: '9';
                    $startTime = optional($settings->firstWhere('key','work_start_time'))->value ?: '08:00';
                    $endTime = optional($settings->firstWhere('key','work_end_time'))->value ?: '17:00';
                @endphp

                <form method="post" action="/settings" class="mb-3 p-3 border rounded-3 bg-light">
                    @csrf
                    <input type="hidden" name="key" value="attendance_method">
                    <label class="form-label d-block fw-bold mb-1">Attendance Recording Method</label>
                    <p class="text-secondary small mb-2">Select how the factory records staff daily attendance:</p>
                    <div class="d-flex gap-2 align-items-center">
                        <select name="value" class="form-select flex-grow-1">
                            <option value="check_in_out" {{ $attMethod === 'check_in_out' ? 'selected' : '' }}>
                                Mode B: Check In / Check Out (records times & calculates working hours)
                            </option>
                            <option value="present_absent" {{ $attMethod === 'present_absent' ? 'selected' : '' }}>
                                Mode A: Present / Absent (simple quick status)
                            </option>
                        </select>
                        <button class="btn btn-primary">Save Method</button>
                    </div>
                </form>

                <form method="post" action="/settings" class="mb-3 p-3 border rounded-3 bg-light">
                    @csrf
                    <input type="hidden" name="key" value="standard_working_hours">
                    <label class="form-label d-block fw-bold mb-1">Standard Daily Working Hours</label>
                    <p class="text-secondary small mb-2">Default target hours per shift (e.g. 8 or 9 hours):</p>
                    <div class="d-flex gap-2 align-items-center">
                        <input type="number" step="0.5" min="1" max="24" name="value" value="{{ $workingHours }}" class="form-control" required style="max-width:140px">
                        <span class="text-secondary small">hours / day</span>
                        <button class="btn btn-outline-primary ms-auto">Save Hours</button>
                    </div>
                </form>

                <div class="row g-2">
                    <div class="col-sm-6">
                        <form method="post" action="/settings" class="p-3 border rounded-3 bg-light h-100">
                            @csrf
                            <input type="hidden" name="key" value="work_start_time">
                            <label class="form-label fw-bold mb-1">Shift Start Time</label>
                            <div class="d-flex gap-2">
                                <input type="time" name="value" value="{{ $startTime }}" class="form-control" required>
                                <button class="btn btn-sm btn-outline-primary">Save</button>
                            </div>
                        </form>
                    </div>
                    <div class="col-sm-6">
                        <form method="post" action="/settings" class="p-3 border rounded-3 bg-light h-100">
                            @csrf
                            <input type="hidden" name="key" value="work_end_time">
                            <label class="form-label fw-bold mb-1">Shift End Time</label>
                            <div class="d-flex gap-2">
                                <input type="time" name="value" value="{{ $endTime }}" class="form-control" required>
                                <button class="btn btn-sm btn-outline-primary">Save</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-head">
                <div>
                    <h2 class="section-title"><i class="bi bi-buildings me-2 text-primary"></i>Factory Business Details</h2>
                    <p class="section-sub">Company details used across invoices, payslips, and printouts.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Setting</th>
                            <th>Value</th>
                            <th style="width:100px">Update</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach([
                            'factory_name'=>'Factory Name',
                            'factory_address'=>'Factory Address',
                            'factory_phone'=>'Factory Phone',
                            'currency'=>'Currency Code',
                            'timezone'=>'Timezone',
                            'document_footer'=>'Document Footer'
                        ] as $key => $label)
                            <tr>
                                <td><span class="fw-semibold">{{ $label }}</span></td>
                                <td>
                                    <form id="settingForm_{{ $key }}" class="d-flex gap-2" method="post" action="/settings">
                                        @csrf
                                        <input type="hidden" name="key" value="{{ $key }}">
                                        <input class="form-control form-control-sm" name="value" value="{{ optional($settings->firstWhere('key',$key))->value }}" required>
                                    </form>
                                </td>
                                <td>
                                    <button form="settingForm_{{ $key }}" class="btn btn-sm btn-outline-primary w-100">Save</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
