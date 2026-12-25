@props(['title' => 'Belum ada data', 'text' => null, 'icon' => 'fa-seedling', 'action' => null, 'actionLabel' => null])

<div class="empty">
    <i class="fa-solid {{ $icon }}"></i>
    <h3>{{ $title }}</h3>
    @if ($text)
        <p>{{ $text }}</p>
    @endif
    @if ($action && $actionLabel)
        <a href="{{ $action }}" class="btn btn--sm">{{ $actionLabel }}</a>
    @endif
</div>
