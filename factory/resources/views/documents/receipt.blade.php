@extends('documents.layout', ['title' => 'Receipt ' . $payment->number])

@section('content')
@php
    $factoryAddress = $factoryAddress ?? 'Amin Colony Chowk, Kohat Road Peshawar.';
    $factoryAddress = $factoryAddress ?: 'Amin Colony Chowk, Kohat Road Peshawar.';
    $factoryPhone = $factoryPhone ?? null;

    $brandInitials = collect(preg_split('/\s+/', trim($companyName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_substr($part, 0, 1))
        ->implode('') ?: 'CO';

    $phones = $factoryPhone
        ? preg_split('/[\s,\/|]+/', trim($factoryPhone), -1, PREG_SPLIT_NO_EMPTY)
        : ['0321-9022723', '0314-9012177'];

    $allocList = collect($allocations)->values();
    $allocatedTotal = (float) $allocList->sum('amount');
    $unallocatedAmount = max(0, (float) $payment->amount - $allocatedTotal);

    $partyLine = trim(
        ($payment->party ?? '') .
        (!empty($payment->party_code) ? ' [' . $payment->party_code . ']' : '') .
        (!empty($payment->phone) ? ' · ' . $payment->phone : '')
    );

    $methodLine = trim(
        ($payment->method ?? '') .
        (!empty($payment->reference) ? ' (' . $payment->reference . ')' : '')
    );

    $phonePath = 'M6.62 10.79a15.05 15.05 0 006.59 6.59l2.2-2.2a1 1 0 011.01-.24c1.12.37 2.33.57 3.58.57a1 1 0 011 1V20a1 1 0 01-1 1C10.07 21 3 13.93 3 5a1 1 0 011-1h3.5a1 1 0 011 1c0 1.25.2 2.46.57 3.58a1 1 0 01-.24 1.01l-2.21 2.2z';
    $phoneImg = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"><circle cx="12" cy="12" r="12" fill="#2e8b3e"/><g transform="translate(5 5) scale(0.58)"><path fill="#ffffff" d="' . $phonePath . '"/></g></svg>');
    $pinImg = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"><path fill="#2e8b3e" d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5a2.5 2.5 0 110-5 2.5 2.5 0 010 5z"/></svg>');
    $ridgeImg = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="420" height="36" viewBox="0 0 105 9" preserveAspectRatio="none"><path fill="#26282b" d="M0 4.6 L5 2.6 L9 4 L15 1.2 L20 3.6 L26 2 L31 4 L38 1.5 L44 3.8 L50 2.4 L56 4.4 L58 5.6 L0 5.6 Z"/><path fill="#2e8b3e" d="M57 5.6 L60 2.4 L66 3.6 L72 1.4 L79 3.2 L86 1.8 L93 3.4 L99 1.6 L105 2.8 L105 9 L62 9 Z"/></svg>');
@endphp

<style>
    .abs { position: absolute; }
    .dot-v { position: absolute; top: 0; bottom: 0; width: 0; border-left: 1px solid #5b5f63; }

    .fp-monogram { font-size: 38px; font-weight: bold; letter-spacing: -2px; line-height: 38px; }
    .fp-brand-main { font-size: 19px; font-weight: bold; line-height: 19px; color: #26282b; }
    .fp-tagline { font-size: 6.2px; font-weight: bold; line-height: 8px; }

    .fp-line-table { width: 100%; border-collapse: collapse; }
    .fp-line-table td { padding: 0; vertical-align: bottom; font-size: 8px; font-weight: bold; }
    .fp-line-table td.fill { border-bottom: 1px solid #2b2d30; font-size: 8.4px; padding: 0 1.5mm 0.4mm; }

    table.fp-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    table.fp-table th { height: 6mm; padding: 0 1.5mm; font-size: 8px; font-weight: bold; text-align: center; vertical-align: middle; }
    table.fp-table td { height: 5.8mm; padding: 1.2mm 1.6mm; font-size: 8px; vertical-align: top; line-height: 10px; }
    .rc-idx { width: 14%; text-align: center; }
    .rc-doc { width: 58%; text-align: left; }
    .rc-amt { width: 28%; text-align: right; }

    .fp-label { font-size: 8px; font-weight: bold; text-align: right; width: 18mm; }
    .fp-box { border: 1px solid #5b5f63; border-radius: 1.6mm; height: 5mm; width: 24mm; padding: 0 2mm; text-align: right; font-size: 8.4px; font-weight: bold; line-height: 4mm; white-space: nowrap; }

    .fp-meta-title { font-size: 7.5px; font-weight: bold; line-height: 9px; border-bottom: 1px solid #5b5f63; margin-bottom: 0.8mm; }
    .fp-meta-row { font-size: 7.5px; line-height: 9.2px; color: #2b2d30; }
    .fp-meta-muted { font-size: 7.2px; color: #55595e; line-height: 8.8px; }

    .fp-totals { border-collapse: collapse; table-layout: fixed; width: 45mm; }
    .fp-totals td { padding: 0 0 0.8mm 0; vertical-align: middle; }
    .fp-totals td.fp-label { padding-right: 1.5mm; }

    .fp-phone { font-size: 8px; font-weight: bold; }
    .fp-phone img { width: 11px; height: 11px; vertical-align: middle; margin-right: 4px; }
    .fp-line { position: absolute; border-top: 1px solid #2e8b3e; height: 0; top: 128.4mm; }
    .fp-seg { position: absolute; top: 127.7mm; width: 2.6mm; height: 1.4mm; background: #26282b; transform: skewX(-25deg); }
    .fp-address { text-align: center; font-size: 8px; font-weight: bold; }
    .fp-address img { width: 11px; height: 11px; vertical-align: middle; margin-right: 3px; }
</style>

{{-- Ridge --}}
<img class="abs" src="{{ $ridgeImg }}" style="left:0; top:0; width:105mm; height:9mm;">

{{-- Brand --}}
<div class="abs fp-monogram" style="left:5mm; top:4.6mm;"><span style="color:#2e8b3e;">{{ mb_substr($brandInitials, 0, 1) }}</span><span style="color:#26282b;">{{ mb_substr($brandInitials, 1, 1) }}</span></div>
<div class="abs fp-brand-main" style="left:20mm; top:10mm; width:38mm; max-height:7mm; overflow:hidden; font-size:15px;">{{ $companyName }}</div>

{{-- Receipt Tag + Rcpt.No. --}}
<div class="abs" style="left:60mm; top:10.5mm; width:40mm;">
    <div class="fp-tagline">PAYMENT RECEIPT<br>CORRUGATED CARTONS &amp; SHEETS</div>
</div>
<div class="abs" style="left:60mm; top:18mm; width:40mm;">
    <table class="fp-line-table"><tr>
        <td style="width:12mm;">Rcpt.No.</td>
        <td class="fill" style="text-align:center; font-size:9.5px;">{{ $payment->number }}</td>
    </tr></table>
</div>

{{-- Party / Date --}}
<div class="abs" style="left:5mm; top:25.5mm; width:95mm;">
    <table class="fp-line-table"><tr>
        <td style="width:11mm;">Party</td>
        <td class="fill">{{ $partyLine ?: '—' }}</td>
        <td style="width:2mm;"></td>
        <td style="width:8mm;">Date</td>
        <td class="fill" style="width:22mm; text-align:center;">{{ \Carbon\Carbon::parse($payment->paid_at)->format('d/m/y') }}</td>
    </tr></table>
</div>

{{-- Allocations Table --}}
<div class="abs" style="left:5mm; top:32mm; width:95mm; height:64mm; border:1px solid #5b5f63; border-radius:3mm; overflow:hidden;">
    <div class="dot-v" style="left:14%;"></div>
    <div class="dot-v" style="left:72%;"></div>
    <div class="abs" style="left:0; right:0; top:6mm; border-top:1px solid #5b5f63; height:0;"></div>

    <table class="fp-table abs" style="left:0; top:0;">
        <thead>
            <tr>
                <th class="rc-idx">#</th>
                <th class="rc-doc">Document / Allocation</th>
                <th class="rc-amt">Allocated</th>
            </tr>
        </thead>
        <tbody>
            @forelse($allocList as $i => $allocation)
                <tr>
                    <td class="rc-idx">{{ $i + 1 }}</td>
                    <td class="rc-doc">{{ $allocation->reference }}</td>
                    <td class="rc-amt">{{ number_format($allocation->amount, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td class="rc-idx">—</td>
                    <td class="rc-doc"><span class="fp-meta-muted">Unallocated advance</span></td>
                    <td class="rc-amt">0.00</td>
                </tr>
            @endforelse
            @if(!empty($payment->notes))
                <tr>
                    <td class="rc-idx"></td>
                    <td class="rc-doc"><div class="fp-meta-muted">Note: {{ $payment->notes }}</div></td>
                    <td class="rc-amt"></td>
                </tr>
            @endif
        </tbody>
    </table>
</div>

{{-- Payment Details (left) --}}
<div class="abs" style="left:5mm; top:98mm; width:47mm; height:13mm; overflow:hidden;">
    <div class="fp-meta-title">Payment Details</div>
    <div class="fp-meta-row"><strong>Method:</strong> {{ $methodLine ?: '—' }}</div>
    <div class="fp-meta-row"><strong>Time:</strong> {{ \Carbon\Carbon::parse($payment->paid_at)->format('h:i A') }}</div>
    @if(!empty($payment->notes))
        <div class="fp-meta-muted" style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $payment->notes }}</div>
    @endif
</div>

{{-- Amounts (right) --}}
<div class="abs" style="left:55mm; top:98mm; width:45mm;">
    <table class="fp-totals">
        <tr>
            <td class="fp-label">Received</td>
            <td><div class="fp-box">{{ number_format($payment->amount, 2) }}</div></td>
        </tr>
        <tr>
            <td class="fp-label">Allocated</td>
            <td><div class="fp-box">{{ number_format($allocatedTotal, 2) }}</div></td>
        </tr>
        <tr>
            <td class="fp-label">Unallocated</td>
            <td><div class="fp-box">{{ number_format($unallocatedAmount, 2) }}</div></td>
        </tr>
    </table>
</div>

{{-- Signature --}}
<div class="abs" style="left:5mm; top:112.6mm; width:45mm; font-size:8px; font-weight:bold;">
    Signature:
    <span style="display:inline-block; width:24mm; border-bottom:1px solid #5b5f63;">&nbsp;</span>
</div>

{{-- Phones --}}
@foreach(array_slice($phones, 0, 2) as $i => $phone)
    <div class="abs fp-phone" style="left:5mm; top:{{ 117.5 + $i * 4.6 }}mm;">
        <img src="{{ $phoneImg }}"> {{ $phone }}
    </div>
@endforeach

{{-- Divider: green line, black slanted blocks, green line --}}
<div class="fp-line" style="left:5mm; width:33.5mm;"></div>
@for($i = 0; $i < 8; $i++)
    <div class="fp-seg" style="left:{{ 39.6 + $i * 3.2 }}mm;"></div>
@endfor
<div class="fp-line" style="left:66.5mm; width:33.5mm;"></div>

{{-- Address --}}
<div class="abs fp-address" style="left:5mm; top:132mm; width:95mm;">
    <img src="{{ $pinImg }}"> {{ $factoryAddress }}
</div>
@if(!empty($autoprint))
    <script>
        window.addEventListener('load', () => document.fonts.ready.then(() => window.print()));
    </script>
@endif
@endsection