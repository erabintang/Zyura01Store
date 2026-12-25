@props([
    'data' => [],
    'centerValue' => null,
    'centerLabel' => 'Total',
    'size' => 168,
])

@php
    $total = collect($data)->sum('value');
    $segments = [];
    $offset = 0;

    foreach ($data as $item) {
        $value = (float) ($item['value'] ?? 0);
        if ($value <= 0 || $total <= 0) {
            continue;
        }
        $start = ($offset / $total) * 100;
        $offset += $value;
        $end = ($offset / $total) * 100;
        $segments[] = sprintf('%s %.4f%% %.4f%%', $item['color'] ?? 'var(--brand)', $start, $end);
    }

    $gradient = $segments ? 'conic-gradient(' . implode(', ', $segments) . ')' : 'conic-gradient(var(--line-strong) 0% 100%)';
@endphp

<div class="donut">
    <div class="donut__ring" style="--donut: {{ $gradient }}; --donut-size: {{ $size }}px;">
        <div class="donut__hole">
            <strong>{{ $centerValue ?? number_format($total, 0, ',', '.') }}</strong>
            <small>{{ $centerLabel }}</small>
        </div>
    </div>

    <ul class="donut__legend">
        @forelse ($data as $item)
            <li>
                <span class="donut__dot" style="background: {{ $item['color'] ?? 'var(--brand)' }}"></span>
                <span class="grow truncate">{{ $item['label'] }}</span>
                <strong>{{ number_format((int) $item['value'], 0, ',', '.') }}</strong>
                <span class="muted donut__pct">{{ $total > 0 ? (int) round(($item['value'] / $total) * 100) : 0 }}%</span>
            </li>
        @empty
            <li class="muted small">Belum ada data.</li>
        @endforelse
    </ul>
</div>
