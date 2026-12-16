@props([
    'label',
    'value',
    'note' => null,
    'icon' => 'bi-bar-chart',
    'gradient' => 'info',
    'valueClass' => '',
    'href' => null,
])
@php
    $gradClass = match ($gradient) {
        'emerald', 'green', 'teal' => 'soft-grad-emerald',
        'indigo', 'purple', 'primary' => 'soft-grad-indigo',
        'amber', 'warning', 'danger' => 'soft-grad-amber',
        'dark', 'slate' => 'soft-grad-dark',
        default => 'soft-grad-info',
    };
@endphp
@if($href)
<a href="{{ $href }}" class="card soft-kpi text-decoration-none">
@else
<div class="card soft-kpi">
@endif
    <div class="soft-kpi-top">
        <span class="soft-kpi-label">{{ $label }}</span>
        <span class="soft-kpi-icon {{ $gradClass }}" aria-hidden="true">
            <i class="bi {{ $icon }}"></i>
        </span>
    </div>
    <div class="soft-kpi-value tabular-nums {{ $valueClass }}">{{ $value }}</div>
    @if($note)
        <div class="soft-kpi-note">{{ $note }}</div>
    @endif
@if($href)
</a>
@else
</div>
@endif
