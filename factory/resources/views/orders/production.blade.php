<div class="heading">
    <div>
        <h1>Production queue</h1>
        <p>Prioritize active orders and promised dates.</p>
    </div>
</div>
<div class="card">
    <div class="table-wrap d-none d-md-block">
        <table class="table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Due date</th>
                    <th>Production status</th>
                    <th>Delivery status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $r)
                    <tr>
                        <td><a href="/?page_name=order&id={{$r->id}}">{{$r->number}}</a></td>
                        <td>{{$r->customer}}</td>
                        <td>{{$r->expected_at?\Carbon\Carbon::parse($r->expected_at)->format('d M Y'):'—'}}</td>
                        <td><span class="status {{Str::slug($r->status)}}">{{$r->status}}</span></td>
                        <td>{{$r->delivery_status}}</td>
                        <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="/?page_name=order&id={{$r->id}}">Update</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-soft.empty icon="bi-gear" title="No active production orders" message="Orders in Pending, In Production, or Ready for Delivery appear here." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mobile-list d-md-none">
        @forelse($orders as $r)
            <div class="mobile-record-card">
                <div class="mobile-record-top">
                    <div class="min-w-0">
                        <a class="mobile-record-title d-block" href="/?page_name=order&id={{$r->id}}">{{$r->number}}</a>
                        <div class="mobile-record-sub text-truncate">{{$r->customer}}</div>
                    </div>
                    <span class="status {{Str::slug($r->status)}}">{{$r->status}}</span>
                </div>
                <div class="mobile-record-grid">
                    <div>
                        <span class="label">Due date</span>
                        <strong>{{$r->expected_at?\Carbon\Carbon::parse($r->expected_at)->format('d M Y'):'—'}}</strong>
                    </div>
                    <div>
                        <span class="label">Delivery</span>
                        <strong>{{$r->delivery_status}}</strong>
                    </div>
                </div>
                <div class="mobile-record-actions">
                    <a class="btn btn-sm btn-outline-primary" href="/?page_name=order&id={{$r->id}}">Update status</a>
                </div>
            </div>
        @empty
            <x-soft.empty icon="bi-gear" title="No active production orders" message="Orders in Pending, In Production, or Ready for Delivery appear here." />
        @endforelse
    </div>

    <x-soft.pagination :paginator="$orders" />
</div>
