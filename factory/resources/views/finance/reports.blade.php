<div class="heading">
    <div>
        <h1>Reports</h1>
        <p>Current account balances and business activity from recorded transactions.</p>
    </div>
    <button onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer"></i>Print report</button>
</div>

<div class="row g-4">
    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-head">
                <div>
                    <h2 class="section-title">Orders by status</h2>
                    <p class="section-sub">Order count and order value</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Status</th><th>Orders</th><th class="text-end">Total value</th></tr></thead>
                    <tbody>
                        @forelse($ordersByStatus as $r)
                            <tr>
                                <td><span class="status {{Str::slug($r->status)}}">{{$r->status}}</span></td>
                                <td>{{$r->count}}</td>
                                <td class="text-end"><strong>PKR {{number_format($r->total,2)}}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="3"><x-soft.empty icon="bi-bar-chart" title="No orders" message="No orders to report." /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-head">
                <div id="customer-balances">
                    <h2 class="section-title">Customer outstanding balances</h2>
                    <p class="section-sub">Active, non-cancelled orders</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Customer</th><th class="text-end">Billed</th><th class="text-end">Paid</th><th class="text-end">Balance</th></tr></thead>
                    <tbody>
                        @forelse($customerBalances as $c)
                            <tr>
                                <td><a href="/?page_name=customer&id={{$c->id}}">{{$c->name}}</a></td>
                                <td class="text-end">PKR {{number_format((float)$c->billed,0)}}</td>
                                <td class="text-end">PKR {{number_format((float)$c->paid,0)}}</td>
                                <td class="text-end"><strong>PKR {{number_format((float)$c->balance,0)}}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-secondary py-4">No customers recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-head">
                <div id="supplier-balances">
                    <h2 class="section-title">Supplier outstanding balances</h2>
                    <p class="section-sub">Recorded purchases less payments</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Supplier</th><th class="text-end">Purchased</th><th class="text-end">Paid</th><th class="text-end">Balance</th></tr></thead>
                    <tbody>
                        @forelse($supplierBalances as $s)
                            <tr>
                                <td><a href="/?page_name=supplier&id={{$s->id}}">{{$s->name}}</a></td>
                                <td class="text-end">PKR {{number_format((float)$s->billed,0)}}</td>
                                <td class="text-end">PKR {{number_format((float)$s->paid,0)}}</td>
                                <td class="text-end"><strong>PKR {{number_format((float)$s->balance,0)}}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-secondary py-4">No suppliers recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-head">
                <div><h2 class="section-title">Recent customer payments</h2></div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Date</th><th>Party ID</th><th>Method</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                        @forelse($customerPayments as $p)
                            <tr>
                                <td>{{\Carbon\Carbon::parse($p->paid_at)->format('d M Y')}}</td>
                                <td>{{$p->customer_id}}</td>
                                <td>{{$p->method}}</td>
                                <td class="text-end"><strong>PKR {{number_format($p->amount,2)}}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-secondary py-4">No payments recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
