@props([
    'data' => [],
    'format' => 'rupiah',
    'emptyText' => 'Belum ada data pada periode ini.',
])

@php
    $max = max(1, collect($data)->max('value') ?? 0);
    $hasValue = collect($data)->contains(fn ($row) => (float) ($row['value'] ?? 0) > 0);
    $display = fn ($value) => $format === 'number'
        ? number_format((int) $value, 0, ',', '.')
        : rupiah((float) $value);
@endphp

@if ($hasValue)
    <div class="barchart">
        @foreach ($data as $row)
            <div class="barchart__col" title="{{ $row['label'] }} · {{ $display($row['value'] ?? 0) }}{{ isset($row['hint']) ? ' · ' . $row['hint'] : '' }}">
                <small class="barchart__value">{{ $display($row['value'] ?? 0) }}</small>
                <div class="barchart__track">
                    <span class="barchart__fill" style="height: {{ max(4, (int) round((((float) ($row['value'] ?? 0)) / $max) * 100)) }}%;"></span>
                </div>
                <small class="barchart__label">{{ $row['label'] }}</small>
            </div>
        @endforeach
    </div>
@else
    <p class="small muted mb-0">{{ $emptyText }}</p>
@endif
