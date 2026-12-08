<div class="heading">
    <div>
        <h1>{{$record->number}}</h1>
        <p><a class="party-link" href="/?page_name=customer&id={{$record->customer_id}}">{{$record->customer}}</a> · Placed {{\Carbon\Carbon::parse($record->ordered_at)->format('d M Y, h:i A')}}</p>
    </div>
    <div class="quick"><span class="status {{Str::slug($record->status)}}">{{$record->status}}</span>@if(auth()->user()->role!=="Operational Staff" && $record->status==="Pending")<a class="btn btn-outline-primary" href="/?page_name=edit-order&id={{$record->id}}">Edit order</a>@endif
        <button
        class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>
    </div>
</div>@if(auth()->user()->role!=="Operational Staff")
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card metric">
            <div class="metric-top">Order total<span class="metric-icon tint-blue"><i class="bi bi-receipt"></i></span></div>
            <div class="metric-value">PKR {{number_format($record->total,2)}}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card metric">
            <div class="metric-top">Total paid<span class="metric-icon tint-teal"><i class="bi bi-check2-circle"></i></span></div>
            <div class="metric-value">PKR {{number_format($paid,2)}}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card metric">
            <div class="metric-top">Outstanding<span class="metric-icon tint-amber"><i class="bi bi-wallet2"></i></span></div>
            @php($orderBalance = bccomp((string)$record->total, (string)$paid, 2) > 0 ? bcsub((string)$record->total, (string)$paid, 2) : '0.00')
            <div class="metric-value">PKR {{number_format((float)$orderBalance,2)}}</div>
        </div>
    </div>
</div>@endif
<div class="row g-3">
    <div class="col-xl-8">
        <div class="card mb-3">
            <div class="card-head">
                <div>
                    <h2 class="section-title">Order items</h2>
                    <p class="section-sub">Product details and approved pricing</p>
                </div>@if(auth()->user()->role!=="Operational Staff")
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#paymentModal"><i class="bi bi-plus-lg me-1"></i>Record Payment</button>@endif</div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Product / Grade</th>
                            <th>Dimensions</th>
                            <th>Qty</th>@if(auth()->user()->role!=="Operational Staff")
                            <th>Unit price</th>
                            <th>Line total</th>@endif</tr>
                    </thead>
                    <tbody>@foreach($items as $item)
                        <tr>
                            <td>@if($item->product_code)<span class="pill me-1">{{$item->product_code}}</span>@endif<strong>{{$item->product_name ?: $item->product_type}}</strong><small class="d-block text-secondary">{{collect([$item->product_name ? $item->product_type : null, $item->paper_type, $item->paper_grade])->filter()->implode(' · ')}}</small>@if($item->notes)
                                <small
                                class="d-block text-muted">{{$item->notes}}</small>@endif</td>
                            <td>{{$item->length?:'—'}} × {{$item->width?:'—'}} × {{$item->height?:'—'}} {{$item->unit}}</td>
                            <td>{{number_format($item->quantity)}}</td>@if(auth()->user()->role!=="Operational Staff")
                            <td>PKR {{number_format($item->unit_price,2)}}</td>
                            <td>PKR {{number_format($item->line_total,2)}}</td>@endif</tr>@endforeach</tbody>
                </table>
            </div>
        </div>@if(auth()->user()->role!=="Operational Staff")
        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="section-title">Payment history</h2>
                    <p class="section-sub">Financial lifecycle stays separate from delivery status.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date / time</th>
                            <th>Method</th>
                            <th>Reference</th>
                            <th>Notes</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>@forelse($payments as $p)
                        <tr>
                            <td>{{\Carbon\Carbon::parse($p->paid_at)->format('d M Y · h:i A')}}</td>
                            <td>{{$p->method}}</td>
                            <td>{{$p->reference?:'—'}}</td>
                            <td>{{$p->notes?:'—'}}</td>
                            <td>PKR {{number_format($p->amount,2)}}</td>
                        </tr>@empty
                        <tr>
                            <td colspan="5" class="text-center text-secondary py-4">No payments recorded.</td>
                        </tr>@endforelse</tbody>
                </table>
            </div>
        </div>
    </div>@endif
    <div class="col-xl-4">
        <div class="card p-4 mb-3">
            <h2 class="section-title mb-3">Production and delivery</h2>
            <form method="post" action="/orders/{{$record->id}}">@csrf
                <div class="mb-3">
                    <label class="form-label">Order status</label>
                    <select class="form-select" name="status">@foreach(['Pending','In Production','Ready for Delivery','Delivered','Cancelled'] as $st)
                        <option @selected($record->status===$st)>{{$st}}</option>@endforeach</select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Delivery status</label>
                    <select class="form-select" name="delivery_status">@foreach(['Pending','Scheduled','Delivered','Collected'] as $deliveryState)
                        <option @selected(($record->delivery_status?:'Pending')===$deliveryState)>{{$deliveryState}}</option>@endforeach</select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Delivery method</label>
                    <input class="form-control" name="delivery_method" value="{{$record->delivery_method}}" placeholder="Delivery or collection">
                </div>
                <div class="mb-3">
                    <label class="form-label">Dispatch / collection date</label>
                    <input class="form-control" type="datetime-local" name="dispatched_at" value="{{$record->dispatched_at?\Carbon\Carbon::parse($record->dispatched_at)->format('Y-m-d\TH:i'):''}}">
                </div>
                <div class="mb-3">
                    <label class="form-label">Delivery notes</label>
                    <textarea class="form-control" name="delivery_notes" rows="2">{{$record->delivery_notes}}</textarea>
                </div>
                <button class="btn btn-outline-primary w-100">Save status and delivery</button>
            </form>
            <div class="border-top mt-3 pt-3"><span class="detail-label">Expected date</span>
                <div class="detail-value">{{$record->expected_at?\Carbon\Carbon::parse($record->expected_at)->format('d M Y'):'Not set'}}</div><span class="detail-label d-block mt-3">Order notes</span>
                <div class="detail-value">{{$record->notes?:'No notes'}}</div>
            </div>
        </div>
        @if(auth()->user()->role!=="Operational Staff")
        <div class="card p-4">
            <h2 class="section-title">Invoice</h2>
            <p class="section-sub mb-3">Print or save this order detail as a PDF.</p><a class="btn btn-outline-primary w-100 mb-2" href="/documents/orders/{{$record->id}}/invoice.pdf"><i class="bi bi-file-pdf me-1"></i>Download invoice PDF</a>
            <button class="btn btn-outline-secondary w-100"
            onclick="window.print()"><i class="bi bi-printer me-1"></i>Print order details</button>
        </div>
        @endif
    </div>
</div>
@if(auth()->user()->role!=="Operational Staff")
<div class="modal fade" id="paymentModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="/payments/customer">@csrf
                <input type="hidden" name="party_id" value="{{$record->customer_id}}">
                <input type="hidden" name="order_id" value="{{$record->id}}">
                <div class="modal-header">
                    <h5 class="modal-title">Record customer payment</h5>
                    <button class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="notice mb-3">Outstanding balance: <strong>PKR {{number_format(max(0,$record->total-$paid),2)}}</strong></div>
                    <div class="mb-3">
                        <label class="form-label">Amount (PKR)</label>
                        <input class="form-control" name="amount" type="number" step=".01" min=".01" max="{{max(0,$record->total-$paid)}}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date and time</label>
                        <input class="form-control" type="datetime-local" name="paid_at" value="{{now()->format('Y-m-d\TH:i')}}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Payment method</label>
                        <select class="form-select" name="method">
                            <option>Cash</option>
                            <option>Bank transfer</option>
                            <option>Cheque</option>
                            <option>Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reference</label>
                        <input class="form-control" name="reference">
                    </div>
                    <label class="form-label">Notes</label>
                    <textarea class="form-control" name="notes" rows="2"></textarea>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-primary">Save payment</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endif