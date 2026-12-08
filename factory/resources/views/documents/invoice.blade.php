@extends('documents.layout', ['title' => 'Invoice ' . $order->number])

@section('content')
@php
    $factoryName = DB::table('business_settings')->where('key', 'factory_name')->value('value') ?: 'Factory';
    $factoryAddress = DB::table('business_settings')->where('key', 'factory_address')->value('value');
    $factoryPhone = DB::table('business_settings')->where('key', 'factory_phone')->value('value');

    $balanceDue = max(0, (float) $order->total - (float) $paid);

    if ($paid >= $order->total && $order->total > 0) {
        $paymentLabel = 'PAID';
        $badgeBg = '#dcfce7';
        $badgeColor = '#166534';
        $badgeBorder = '#bbf7d0';
    } elseif ($paid > 0) {
        $paymentLabel = 'PARTIALLY PAID';
        $badgeBg = '#fef3c7';
        $badgeColor = '#92400e';
        $badgeBorder = '#fde68a';
    } else {
        $paymentLabel = 'UNPAID';
        $badgeBg = '#fee2e2';
        $badgeColor = '#991b1b';
        $badgeBorder = '#fecaca';
    }
@endphp

<style>
    .inv-sheet {
        max-width: 900px;
        margin: 0 auto;
        background: #ffffff;
        color: #0f172a;
        font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        font-size: 13px;
        line-height: 1.5;
        padding: 36px 40px;
        box-sizing: border-box;
    }

    .inv-tabular {
        font-variant-numeric: tabular-nums;
    }

    .inv-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 24px;
        padding-bottom: 24px;
        border-bottom: 2px solid #0f172a;
    }

    .inv-brand {
        font-size: 20px;
        font-weight: 800;
        letter-spacing: -0.02em;
        color: #0f172a;
        margin-bottom: 6px;
    }

    .inv-factory-line {
        font-size: 12px;
        color: #475569;
        line-height: 1.55;
    }

    .inv-doc-meta {
        text-align: right;
        min-width: 210px;
    }

    .inv-title {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: #64748b;
        margin: 0 0 4px 0;
    }

    .inv-number {
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.01em;
    }

    .inv-date {
        font-size: 12px;
        color: #475569;
        margin-top: 4px;
    }

    .inv-status-pill {
        display: inline-block;
        margin-top: 10px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        background: {{ $badgeBg }};
        color: {{ $badgeColor }};
        border: 1px solid {{ $badgeBorder }};
    }

    .inv-grid {
        display: grid;
        grid-template-columns: 1.4fr 1fr 1fr;
        gap: 20px;
        padding: 20px 0;
        border-bottom: 1px solid #e2e8f0;
    }

    .inv-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 14px 16px;
    }

    .inv-label {
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #64748b;
        margin-bottom: 6px;
    }

    .inv-strong {
        font-weight: 700;
        color: #0f172a;
        font-size: 13.5px;
    }

    .inv-subline {
        font-size: 12px;
        color: #475569;
        margin-top: 2px;
    }

    .inv-kv-row {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        font-size: 12px;
        padding: 3px 0;
    }

    .inv-kv-key {
        color: #64748b;
    }

    .inv-kv-val {
        font-weight: 600;
        color: #0f172a;
        text-align: right;
    }

    .inv-table-wrap {
        margin-top: 24px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
    }

    table.inv-table {
        width: 100%;
        border-collapse: collapse;
    }

    table.inv-table thead th {
        background: #f1f5f9;
        color: #334155;
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        text-align: left;
        padding: 11px 14px;
        border-bottom: 1px solid #cbd5e1;
    }

    table.inv-table thead th.num,
    table.inv-table tbody td.num {
        text-align: right;
    }

    table.inv-table tbody td {
        padding: 12px 14px;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: top;
        font-size: 12.5px;
        color: #1e293b;
    }

    table.inv-table tbody tr:last-child td {
        border-bottom: none;
    }

    table.inv-table tbody tr {
        page-break-inside: avoid;
        break-inside: avoid;
    }

    .inv-item-title {
        font-weight: 700;
        color: #0f172a;
    }

    .inv-item-sub {
        font-size: 11.5px;
        color: #64748b;
        margin-top: 3px;
    }

    .inv-bottom {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 28px;
        margin-top: 24px;
        page-break-inside: avoid;
        break-inside: avoid;
    }

    .inv-notes {
        flex: 1 1 52%;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 14px 16px;
        font-size: 12px;
        color: #334155;
    }

    .inv-summary {
        flex: 0 0 310px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
        background: #ffffff;
    }

    .inv-sum-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 16px;
        font-size: 12.5px;
        border-bottom: 1px solid #e2e8f0;
        color: #334155;
    }

    .inv-sum-row.grand {
        background: #0f172a;
        color: #ffffff;
        border-bottom: none;
        padding: 12px 16px;
        font-size: 13.5px;
        font-weight: 700;
    }

    @media (max-width: 720px) {
        .inv-sheet {
            padding: 20px 16px;
        }
        .inv-header,
        .inv-bottom {
            flex-direction: column;
        }
        .inv-doc-meta {
            text-align: left;
        }
        .inv-grid {
            grid-template-columns: 1fr;
        }
        .inv-summary {
            width: 100%;
            flex-basis: auto;
        }
    }

    @media print {
        @page {
            margin: 12mm;
        }
        body {
            background: #ffffff !important;
        }
        .inv-sheet {
            max-width: 100%;
            padding: 0;
            box-shadow: none;
        }
        .inv-box,
        .inv-notes,
        table.inv-table thead th {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>

<div class="inv-sheet inv-tabular">
    <header class="inv-header">
        <div>
            <div class="inv-brand">{{ $factoryName }}</div>
            @if($factoryAddress)
                <div class="inv-factory-line">{{ $factoryAddress }}</div>
            @endif
            @if($factoryPhone)
                <div class="inv-factory-line">Tel: {{ $factoryPhone }}</div>
            @endif
        </div>

        <div class="inv-doc-meta">
            <h1 class="inv-title">Tax / Commercial Invoice</h1>
            <div class="inv-number">{{ $order->number }}</div>
            <div class="inv-date">Issued: {{ \Carbon\Carbon::parse($order->ordered_at)->format('d M Y, h:i A') }}</div>
            <div class="inv-status-pill">{{ $paymentLabel }}</div>
        </div>
    </header>

    <section class="inv-grid">
        <div class="inv-box">
            <div class="inv-label">Bill To</div>
            <div class="inv-strong">{{ $order->customer }}</div>
            @if(!empty($order->business_name))
                <div class="inv-subline">{{ $order->business_name }}</div>
            @endif
            @if(!empty($order->address))
                <div class="inv-subline">{{ $order->address }}</div>
            @endif
            @if(!empty($order->phone))
                <div class="inv-subline">{{ $order->phone }}</div>
            @endif
        </div>

        <div class="inv-box">
            <div class="inv-label">Account &amp; Schedule</div>
            <div class="inv-kv-row">
                <span class="inv-kv-key">Customer ID</span>
                <span class="inv-kv-val">{{ $order->code }}</span>
            </div>
            <div class="inv-kv-row">
                <span class="inv-kv-key">Expected Date</span>
                <span class="inv-kv-val">{{ $order->expected_at ? \Carbon\Carbon::parse($order->expected_at)->format('d M Y') : '—' }}</span>
            </div>
        </div>

        <div class="inv-box">
            <div class="inv-label">Order &amp; Dispatch</div>
            <div class="inv-kv-row">
                <span class="inv-kv-key">Order Status</span>
                <span class="inv-kv-val">{{ $order->status }}</span>
            </div>
            <div class="inv-kv-row">
                <span class="inv-kv-key">Delivery</span>
                <span class="inv-kv-val">{{ $order->delivery_status }}</span>
            </div>
        </div>
    </section>

    <div class="inv-table-wrap">
        <table class="inv-table">
            <thead>
                <tr>
                    <th>Product / Specification</th>
                    <th>Dimensions</th>
                    <th class="num">Qty</th>
                    <th class="num">Unit Price</th>
                    <th class="num">Line Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                    @php
                        $specDetails = collect([
                            $item->product_name ? $item->product_type : null,
                            $item->paper_type,
                            $item->paper_grade,
                            $item->notes,
                        ])->filter()->implode(' · ');
                    @endphp
                    <tr>
                        <td>
                            <div class="inv-item-title">
                                {{ $item->product_code ? $item->product_code . ' · ' : '' }}{{ $item->product_name ?: $item->product_type }}
                            </div>
                            @if($specDetails !== '')
                                <div class="inv-item-sub">{{ $specDetails }}</div>
                            @endif
                        </td>
                        <td>{{ $item->length }} × {{ $item->width }} × {{ $item->height }} {{ $item->unit }}</td>
                        <td class="num">{{ $item->quantity }}</td>
                        <td class="num">PKR {{ number_format($item->unit_price, 2) }}</td>
                        <td class="num"><strong>PKR {{ number_format($item->line_total, 2) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="inv-bottom">
        <div class="inv-notes">
            <div class="inv-label">Order Notes &amp; Remarks</div>
            <div>{{ $order->notes ?: '—' }}</div>
        </div>

        <div class="inv-summary">
            <div class="inv-sum-row">
                <span>Order Total</span>
                <strong>PKR {{ number_format($order->total, 2) }}</strong>
            </div>
            <div class="inv-sum-row">
                <span>Payments Allocated</span>
                <span>PKR {{ number_format($paid, 2) }}</span>
            </div>
            <div class="inv-sum-row grand">
                <span>Balance Due</span>
                <span>PKR {{ number_format($balanceDue, 2) }}</span>
            </div>
        </div>
    </div>
</div>
@endsection