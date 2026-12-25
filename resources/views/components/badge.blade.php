@props(['label', 'tone' => 'muted'])

@php
    $toneMap = [
        'success' => 'success', 'active' => 'success', 'paid' => 'success', 'verified' => 'success', 'selesai' => 'success',
        'warning' => 'warning', 'pending' => 'warning', 'open' => 'warning',
        'danger' => 'danger', 'rejected' => 'danger', 'cancelled' => 'danger', 'overdue' => 'danger', 'suspended' => 'danger',
        'info' => 'info', 'approved' => 'info', 'partial' => 'info',
        'brand' => 'brand', 'shipped' => 'brand', 'primary' => 'primary', 'processing' => 'primary',
    ];
@endphp

<span class="badge badge--{{ $toneMap[$tone] ?? 'muted' }}">{{ $label }}</span>
