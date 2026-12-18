<div class="heading">
    <div>
        <h1>Archived Payroll</h1>
        <p>Cancelled payroll records, cancellation history, and controlled restoration.</p>
    </div>
    <a href="/?page_name=payroll" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Active Payroll</a>
</div>

<div class="card">
    <div class="card-head"><div><h2 class="section-title">Cancelled Payroll Records</h2><p class="section-sub">Financial records are preserved and never deleted.</p></div></div>
    <div class="table-wrap d-none d-md-block">
        <table class="table">
            <thead><tr><th>Payroll</th><th>Employee</th><th>Period</th><th>Net Pay</th><th>Cancelled</th><th>Reason</th><th>By</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($archivedPayrolls as $payroll)
                    <tr>
                        <td><strong class="font-monospace text-primary">{{ $payroll->payroll_number }}</strong></td>
                        <td>{{ $payroll->employee?->name }}</td>
                        <td>{{ $payroll->period_start->format('d M') }}-{{ $payroll->period_end->format('d M Y') }}</td>
                        <td>PKR {{ number_format($payroll->net_pay, 2) }}</td>
                        <td>{{ $payroll->cancelled_at?->format('d M Y, h:i A') }}</td>
                        <td class="text-secondary">{{ $payroll->cancellation_reason }}</td>
                        <td>{{ $payroll->cancelledBy?->name ?: '-' }}</td>
                        <td>
                            @if(in_array(auth()->user()->role, ['Administrator / Owner','Manager','Accounts Staff']))
                                <form method="post" action="{{ route('payroll.restore', $payroll->id) }}" class="d-inline" data-confirm="Restore this payroll? Advance and payment balances will be reconciled." onsubmit="return confirm(this.dataset.confirm)">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-success">Restore</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8"><x-soft.empty icon="bi-archive" title="No archived payroll" message="Cancelled payroll records will appear here." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-soft.pagination :paginator="$archivedPayrolls" />
</div>
