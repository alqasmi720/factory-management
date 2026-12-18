@extends('documents.layout', ['title' => 'Payslip ' . $payroll->payroll_number])

@section('content')
@php
    $factoryAddress = $factoryAddress ?? 'Amin Colony Chowk, Kohat Road Peshawar.';
    $factoryAddress = $factoryAddress ?: 'Amin Colony Chowk, Kohat Road Peshawar.';
    $factoryPhone = $factoryPhone ?? null;

    $brandInitials = collect(preg_split('/\s+/', trim($factoryName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_substr($part, 0, 1))
        ->implode('') ?: 'CO';

    $phones = $factoryPhone
        ? preg_split('/\s*[,\/|]+\s*/', trim($factoryPhone), -1, PREG_SPLIT_NO_EMPTY)
        : ['0321-9022723', '0314-9012177'];

    $summary = $payroll->attendance_summary ?? [];
    $periodDays = isset($summary['period_days']) ? (int) round((float) $summary['period_days']) : null;
    $presentDays = isset($summary['present_days']) ? (int) round((float) $summary['present_days']) : 0;
    $absentDays = isset($summary['absent_days']) ? (int) round((float) $summary['absent_days']) : 0;
    $workingHours = number_format((float) ($summary['total_working_hours'] ?? 0), 2);

    $grossPay = (float) $payroll->basic_pay + (float) $payroll->bonuses;
    $deductionsAbs = abs((float) $payroll->deductions);
    $advanceDeductionsAbs = abs((float) $payroll->advance_deductions);
    $totalDeductions = $deductionsAbs + $advanceDeductionsAbs;
    $isPaid = strcasecmp((string) $payroll->payment_status, 'Paid') === 0;

    $phonePath = 'M6.62 10.79a15.05 15.05 0 006.59 6.59l2.2-2.2a1 1 0 011.01-.24c1.12.37 2.33.57 3.58.57a1 1 0 011 1V20a1 1 0 01-1 1C10.07 21 3 13.93 3 5a1 1 0 011-1h3.5a1 1 0 011 1c0 1.25.2 2.46.57 3.58a1 1 0 01-.24 1.01l-2.21 2.2z';
    $phoneImg = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"><circle cx="12" cy="12" r="12" fill="#2e8b3e"/><g transform="translate(5 5) scale(0.58)"><path fill="#ffffff" d="' . $phonePath . '"/></g></svg>');
    $pinImg = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"><path fill="#2e8b3e" d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5a2.5 2.5 0 110-5 2.5 2.5 0 010 5z"/></svg>');
    $ridgeImg = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="420" height="36" viewBox="0 0 105 9" preserveAspectRatio="none"><path fill="#26282b" d="M0 4.6 L5 2.6 L9 4 L15 1.2 L20 3.6 L26 2 L31 4 L38 1.5 L44 3.8 L50 2.4 L56 4.4 L58 5.6 L0 5.6 Z"/><path fill="#2e8b3e" d="M57 5.6 L60 2.4 L66 3.6 L72 1.4 L79 3.2 L86 1.8 L93 3.4 L99 1.6 L105 2.8 L105 9 L62 9 Z"/></svg>');
@endphp

<style>
    .ps-stage {
        width: 105mm;
    }
    .ps-print-bar {
        display: flex;
        justify-content: flex-end;
        padding: 2mm 0;
    }
    .ps-print-btn {
        background: #2e8b3e;
        color: #ffffff;
        border: none;
        border-radius: 4px;
        padding: 5px 10px;
        font-size: 11px;
        font-weight: bold;
        cursor: pointer;
    }
    .ps-print-btn:hover { background: #246f31; }
    @media print { .ps-print-bar { display: none !important; } }

    .ps-wrap {
    position: relative;
    width: 105mm;
    height: 147mm;
    padding: 9mm 4.5mm 2.5mm;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    color: #26282b;
    }
    .ps-ridge {
        position: absolute;
        left: 0;
        top: 0;
        width: 105mm;
        height: 8.5mm;
    }

    /* Header */
    .ps-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        border-bottom: 1.5px solid #2e8b3e;
        padding-bottom: 1.5mm;
    }
    .ps-brand {
        display: flex;
        align-items: center;
        gap: 2mm;
    }
    .ps-monogram {
        font-size: 26px;
        font-weight: bold;
        letter-spacing: -1.5px;
        line-height: 24px;
    }
    .ps-company {
        font-size: 12px;
        font-weight: bold;
        line-height: 13px;
        color: #26282b;
    }
    .ps-sub {
        font-size: 6.2px;
        font-weight: bold;
        letter-spacing: 0.4px;
        color: #55595e;
        text-transform: uppercase;
    }
    .ps-doc-meta {
        text-align: right;
    }
    .ps-doc-title {
        font-size: 10px;
        font-weight: bold;
        letter-spacing: 0.5px;
        color: #26282b;
        line-height: 11px;
    }
    .ps-doc-num {
        font-size: 8px;
        font-weight: bold;
        color: #2e8b3e;
        line-height: 10px;
    }
    .ps-badge {
        display: inline-block;
        margin-top: 0.6mm;
        padding: 0.4mm 2mm;
        border-radius: 2mm;
        font-size: 6.2px;
        font-weight: bold;
        letter-spacing: 0.4px;
    }
    .ps-badge-paid { background: #e6f4ea; color: #2e8b3e; border: 1px solid #2e8b3e; }
    .ps-badge-unpaid { background: #fff4e5; color: #9a5b00; border: 1px solid #d9822b; }

    /* Employee & Period Card */
    .ps-info-grid {
        display: table;
        width: 100%;
        table-layout: fixed;
        border: 1px solid #5b5f63;
        border-radius: 2mm;
        background: #fafcfb;
    }
    .ps-info-col {
        display: table-cell;
        vertical-align: top;
        padding: 1.5mm 2mm;
        font-size: 7.2px;
        line-height: 9.5px;
    }
    .ps-info-col + .ps-info-col {
        border-left: 1px solid #d0d4d9;
    }
    .ps-kicker {
        font-size: 6px;
        font-weight: bold;
        text-transform: uppercase;
        color: #2e8b3e;
        letter-spacing: 0.3px;
        margin-bottom: 0.5mm;
    }
    .ps-emp-name {
        font-size: 8.8px;
        font-weight: bold;
        color: #26282b;
        line-height: 10.5px;
    }
    .ps-muted { color: #55595e; }

    /* Attendance Strip */
    .ps-att-strip {
        display: table;
        width: 100%;
        table-layout: fixed;
        border: 1px solid #2e8b3e;
        border-radius: 2mm;
        background: #f2f8f3;
    }
    .ps-att-cell {
        display: table-cell;
        text-align: center;
        padding: 1mm 1mm;
        font-size: 6.6px;
        line-height: 8.5px;
    }
    .ps-att-cell + .ps-att-cell {
        border-left: 1px solid #cbe3cf;
    }
    .ps-att-val {
        display: block;
        font-size: 8px;
        font-weight: bold;
        color: #26282b;
    }

    /* Ledger Table */
    .ps-ledger-box {
        border: 1px solid #5b5f63;
        border-radius: 2mm;
        overflow: hidden;
    }
    table.ps-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }
    table.ps-table th {
        background: #26282b;
        color: #ffffff;
        font-size: 7px;
        font-weight: bold;
        padding: 1.2mm 2mm;
        text-align: left;
    }
    table.ps-table th.num, table.ps-table td.num {
        text-align: right;
    }
    table.ps-table th.type, table.ps-table td.type {
        text-align: center;
        width: 18%;
    }
    table.ps-table td {
        padding: 1.4mm 2mm;
        font-size: 7.4px;
        line-height: 9.2px;
        border-bottom: 1px solid #e2e5e9;
        vertical-align: top;
    }
    table.ps-table tr:last-child td {
        border-bottom: none;
    }
    .ps-item-title { font-weight: bold; color: #26282b; }
    .ps-item-sub { font-size: 6.3px; color: #55595e; }

    /* Summary & Notes Row */
    .ps-bottom-row {
        display: table;
        width: 100%;
        table-layout: fixed;
    }
    .ps-notes-col {
        display: table-cell;
        width: 52%;
        vertical-align: top;
        padding-right: 2mm;
        font-size: 7px;
        line-height: 9px;
    }
    .ps-totals-col {
        display: table-cell;
        width: 48%;
        vertical-align: top;
    }
    .ps-sum-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 7.4px;
    }
    .ps-sum-table td {
        padding: 0.7mm 1.5mm;
    }
    .ps-sum-table td.val {
        text-align: right;
        font-weight: bold;
    }
    .ps-net-row td {
        background: #2e8b3e;
        color: #ffffff;
        font-weight: bold;
        font-size: 8.4px;
        padding: 1.2mm 1.8mm;
    }
    .ps-net-row td:first-child { border-radius: 1.5mm 0 0 1.5mm; }
    .ps-net-row td:last-child { border-radius: 0 1.5mm 1.5mm 0; }

    /* Signatures */
    .ps-sign-row {
    display: table;
    width: 100%;
    table-layout: fixed;
    margin-top: 1mm;
}
    .ps-sign-cell {
        display: table-cell;
        width: 50%;
        text-align: center;
        padding: 0 4mm;
    }
    .ps-sign-line {
        border-top: 1px solid #5b5f63;
        padding-top: 0.8mm;
        font-size: 7px;
        font-weight: bold;
        color: #26282b;
    }
    .ps-sign-sub {
        font-size: 6px;
        color: #55595e;
    }

    /* Footer matching Invoice */
    .ps-footer {
        font-size: 7px;
        font-weight: bold;
    }
    .ps-phones {
    display: flex;
    justify-content: space-between;
    gap: 2mm;
    margin-bottom: 0.8mm;
}
    .ps-phones img, .ps-address img {
        width: 9.5px;
        height: 9.5px;
        vertical-align: middle;
        margin-right: 2px;
    }
    .ps-phones span {
    white-space: nowrap;
}
    .ps-divider {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin: 0.8mm 0;
    }
    .ps-div-line {
        flex: 1;
        border-top: 1px solid #2e8b3e;
    }
    .ps-div-blocks {
        display: flex;
        gap: 1.2mm;
        padding: 0 1.5mm;
    }
    .ps-div-seg {
        width: 2.2mm;
        height: 1.2mm;
        background: #26282b;
        transform: skewX(-25deg);
    }
    .ps-address {
        text-align: center;
        font-size: 7.2px;
    }
</style>

<div class="ps-stage">
    <div class="ps-print-bar">
        <button type="button" class="ps-print-btn" onclick="window.print()">Print Payslip</button>
    </div>

    <div class="ps-wrap">
        <img class="ps-ridge" src="{{ $ridgeImg }}" alt="">

        {{-- Header --}}
        <div class="ps-header">
            <div class="ps-brand">
                <div class="ps-monogram">
                    <span style="color:#2e8b3e;">{{ mb_substr($brandInitials, 0, 1) }}</span><span style="color:#26282b;">{{ mb_substr($brandInitials, 1, 1) }}</span>
                </div>
                <div>
                    <div class="ps-company">{{ $factoryName }}</div>
                    <div class="ps-sub">Corrugated Cartons &amp; Sheets</div>
                </div>
            </div>
            <div class="ps-doc-meta">
                <div class="ps-doc-title">EMPLOYEE PAYSLIP</div>
                <div class="ps-doc-num">{{ $payroll->payroll_number }}</div>
                <div>
                    <span class="ps-badge {{ $isPaid ? 'ps-badge-paid' : 'ps-badge-unpaid' }}">
                        {{ strtoupper($payroll->payment_status) }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Employee & Period Details --}}
        <div class="ps-info-grid">
            <div class="ps-info-col" style="width:56%;">
                <div class="ps-kicker">Employee Details</div>
                <div class="ps-emp-name">{{ $payroll->employee->name }}</div>
                @if($payroll->employee->father_name)
                    <div class="ps-muted">S/O, D/O, W/O: {{ $payroll->employee->father_name }}</div>
                @endif
                <div><strong>ID:</strong> {{ $payroll->employee->employee_code ?: ('EMP-' . $payroll->employee->id) }} · <strong>{{ $payroll->employee->position ?: ($payroll->employee->role ?: 'Factory Staff') }}</strong></div>
                <div><strong>Dept:</strong> {{ $payroll->employee->department?->name ?: 'General' }}@if($payroll->employee->phone) · {{ $payroll->employee->phone }}@endif</div>
                @if($payroll->employee->cnic)
                    <div class="ps-muted">CNIC: {{ $payroll->employee->cnic }}</div>
                @endif
            </div>
            <div class="ps-info-col" style="width:44%;">
                <div class="ps-kicker">Pay Period &amp; Settlement</div>
                <div><strong>From:</strong> {{ \Carbon\Carbon::parse($payroll->period_start)->format('d M Y') }}</div>
                <div><strong>To:</strong> {{ \Carbon\Carbon::parse($payroll->period_end)->format('d M Y') }}</div>
                <div><strong>Cycle:</strong> <span style="text-transform:capitalize;">{{ $payroll->period_type }}</span></div>
                @if($payroll->paid_at)
                    <div><strong>Paid:</strong> {{ \Carbon\Carbon::parse($payroll->paid_at)->format('d M Y') }} ({{ $payroll->payment_method }})</div>
                @else
                    <div class="ps-muted">Generated: {{ \Carbon\Carbon::parse($payroll->created_at)->format('d/m/y h:i A') }}</div>
                @endif
            </div>
        </div>

        {{-- Attendance Summary --}}
        <div class="ps-att-strip">
            <div class="ps-att-cell">
                <span class="ps-muted">Period Days</span>
                <span class="ps-att-val">{{ $periodDays !== null ? $periodDays : '—' }}</span>
            </div>
            <div class="ps-att-cell">
                <span class="ps-muted">Present</span>
                <span class="ps-att-val" style="color:#2e8b3e;">{{ $presentDays }} d</span>
            </div>
            <div class="ps-att-cell">
                <span class="ps-muted">Absent</span>
                <span class="ps-att-val" style="color:#c62828;">{{ $absentDays }} d</span>
            </div>
            <div class="ps-att-cell">
                <span class="ps-muted">Work Hours</span>
                <span class="ps-att-val">{{ $workingHours }} hrs</span>
            </div>
        </div>

        {{-- Earnings & Deductions Table --}}
        <div class="ps-ledger-box">
            <table class="ps-table">
                <thead>
                    <tr>
                        <th style="width:54%;">Pay Component</th>
                        <th class="type">Type</th>
                        <th class="num" style="width:28%;">Amount ({{ $currency }})</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="ps-item-title">Basic Salary / Standard Pay</div>
                            <div class="ps-item-sub">Agreed {{ $payroll->period_type }} base rate</div>
                        </td>
                        <td class="type">Earnings</td>
                        <td class="num"><strong>{{ number_format((float) $payroll->basic_pay, 2) }}</strong></td>
                    </tr>
                    @if($payroll->bonuses > 0)
                        <tr>
                            <td>
                                <div class="ps-item-title">Bonus / Production Incentive</div>
                                <div class="ps-item-sub">Allowance or overtime bonus</div>
                            </td>
                            <td class="type" style="color:#2e8b3e; font-weight:bold;">Addition</td>
                            <td class="num" style="color:#2e8b3e; font-weight:bold;">+ {{ number_format((float) $payroll->bonuses, 2) }}</td>
                        </tr>
                    @endif
                    @if($payroll->deductions != 0)
                        <tr>
                            <td>
                                <div class="ps-item-title">Other Deductions</div>
                                <div class="ps-item-sub">Salary deductions</div>
                            </td>
                            <td class="type" style="color:#c62828; font-weight:bold;">Deduction</td>
                            <td class="num" style="color:#c62828; font-weight:bold;">- {{ number_format($deductionsAbs, 2) }}</td>
                        </tr>
                    @endif
                    @if($advanceDeductionsAbs > 0)
                        <tr>
                            <td>
                                <div class="ps-item-title">Employee Advance Deduction</div>
                                <div class="ps-item-sub">Deducted against outstanding employee advance</div>
                            </td>
                            <td class="type" style="color:#c62828; font-weight:bold;">Advance</td>
                            <td class="num" style="color:#c62828; font-weight:bold;">- {{ number_format($advanceDeductionsAbs, 2) }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        {{-- Totals & Notes --}}
        <div class="ps-bottom-row">
            <div class="ps-notes-col">
                @if($payroll->notes)
                    <div class="ps-kicker">Remarks / Notes</div>
                    <div class="ps-muted">{{ $payroll->notes }}</div>
                @else
                    <div class="ps-kicker">Declaration</div>
                    <div class="ps-muted">Computer-generated factory payslip for the stated pay cycle.</div>
                @endif
            </div>
            <div class="ps-totals-col">
                <table class="ps-sum-table">
                    <tr>
                        <td class="ps-muted">Gross Earnings</td>
                        <td class="val">{{ $currency }} {{ number_format($grossPay, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="ps-muted">Total Deductions</td>
                        <td class="val" style="color:#c62828;">- {{ $currency }} {{ number_format($totalDeductions, 2) }}</td>
                    </tr>
                    <tr class="ps-net-row">
                        <td>NET PAYABLE</td>
                        <td class="val">{{ $currency }} {{ number_format((float) $payroll->net_pay, 2) }}</td>
                    </tr>
                </table>
            </div>
        </div>

        {{-- Dual Signatures --}}
        <div class="ps-sign-row">
            <div class="ps-sign-cell">
                <div class="ps-sign-line">Employee Signature</div>
                <div class="ps-sign-sub">Received salary in full</div>
            </div>
            <div class="ps-sign-cell">
                <div class="ps-sign-line">Authorized Factory Officer</div>
                <div class="ps-sign-sub">Factory Management / Accounts</div>
            </div>
        </div>

        {{-- Footer --}}
        <div class="ps-footer">
            <div class="ps-phones">
                @foreach(array_slice($phones, 0, 2) as $phone)
                    <span><img src="{{ $phoneImg }}" alt="">{{ $phone }}</span>
                @endforeach
            </div>
            <div class="ps-divider">
                <div class="ps-div-line"></div>
                <div class="ps-div-blocks">
                    @for($i = 0; $i < 6; $i++)
                        <div class="ps-div-seg"></div>
                    @endfor
                </div>
                <div class="ps-div-line"></div>
            </div>
            <div class="ps-address">
                <img src="{{ $pinImg }}" alt="">{{ $factoryAddress }}
            </div>
        </div>
    </div>
</div>

@if(!empty($autoprint))
    <script>
        window.addEventListener('load', () => document.fonts.ready.then(() => window.print()));
    </script>
@endif
@endsection