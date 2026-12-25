@props(['label', 'value', 'hint' => null, 'icon' => 'fa-chart-simple'])

<div class="stat">
    <div class="stat__icon"><i class="fa-solid {{ $icon }}"></i></div>
    <div class="stat__label">{{ $label }}</div>
    <div class="stat__value">{{ $value }}</div>
    @if ($hint)
        <div class="stat__hint">{{ $hint }}</div>
    @endif
</div>
