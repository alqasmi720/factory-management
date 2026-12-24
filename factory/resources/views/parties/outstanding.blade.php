@php($customerView = $outstandingCustomer)
@php($basePage = $customerView ? 'customer-outstanding' : 'supplier-outstanding')
<div class="page-heading d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div><h1>{{ $customerView ? 'Customer' : 'Supplier' }} Outstanding</h1><p class="text-secondary mb-0">Read only summary from existing orders, purchases, and non-voided payments.</p></div>
    @if($outstandingRecord)<a class="btn btn-outline-secondary" href="/?page_name={{ $basePage }}">Back to list</a>@endif
</div>
@if($outstandingRecord)
    <div class="card p-4 mb-4">
        <h2 class="h4">{{ $outstandingRecord->name }}</h2>
        <p class="text-secondary">{{ $outstandingRecord->business_name }} @if($outstandingRecord->phone) · {{ $outstandingRecord->phone }} @endif</p>
        <div class="row g-3">
            <div class="col-md-4"><strong>Total amount</strong><div>PKR {{ number_format((float)$outstandingTotal, 2) }}</div></div>
            <div class="col-md-4"><strong>Paid amount</strong><div>PKR {{ number_format((float)$outstandingPaid, 2) }}</div></div>
            <div class="col-md-4"><strong>Remaining amount</strong><div>PKR {{ number_format((float)bcsub($outstandingTotal, $outstandingPaid, 2), 2) }}</div></div>
        </div>
    </div>
    <div class="card p-4"><h2 class="h5">Payment history</h2><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Date</th><th>Amount</th><th>Method</th><th>Reference</th><th>Related {{ $customerView ? 'order' : 'purchase' }}</th><th>Notes</th></tr></thead><tbody>
        @forelse($outstandingPayments as $payment)<tr><td>{{ $payment->paid_at }}</td><td>PKR {{ number_format((float)$payment->amount, 2) }}</td><td>{{ $payment->method ?: '—' }}</td><td>{{ $payment->reference ?: '—' }}</td><td>{{ $payment->document_number ?: 'Unallocated' }}</td><td>{{ $payment->notes ?: '—' }}</td></tr>@empty<tr><td colspan="6" class="text-secondary">No payments recorded.</td></tr>@endforelse
    </tbody></table></div></div>
@else
    <form class="mb-3" method="get"><input type="hidden" name="page_name" value="{{ $basePage }}"><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Search {{ strtolower($customerView ? 'customers' : 'suppliers') }}"></form>
    <div class="card p-3"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>{{ $customerView ? 'Customer' : 'Supplier' }}</th><th class="text-end">Total Amount</th><th class="text-end">Paid Amount</th><th class="text-end">Remaining Amount</th></tr></thead><tbody>
        @forelse($outstandingRows as $party)<tr><td><a href="/?page_name={{ $basePage }}&id={{ $party->id }}">{{ $party->name }}</a><small class="d-block text-secondary">{{ $party->business_name ?: $party->code }}</small></td><td class="text-end">PKR {{ number_format((float)$party->total_amount, 2) }}</td><td class="text-end">PKR {{ number_format((float)$party->paid_amount, 2) }}</td><td class="text-end fw-semibold">PKR {{ number_format((float)$party->remaining_amount, 2) }}</td></tr>@empty<tr><td colspan="4" class="text-secondary">No matching records.</td></tr>@endforelse
    </tbody></table></div></div>
@endif
