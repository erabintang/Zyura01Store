@props([
    'action',
    'fields' => [],
    'searchName' => 'q',
    'searchPlaceholder' => 'Cari…',
    'searchValue' => null,
    'buttonLabel' => 'Terapkan',
])

<form method="GET" action="{{ $action }}" class="filters" role="search">
    @if ($searchName)
        <div class="field">
            <label for="filter-{{ $searchName }}">Pencarian</label>
            <input id="filter-{{ $searchName }}" type="search" name="{{ $searchName }}"
                   value="{{ $searchValue ?? request($searchName) }}" placeholder="{{ $searchPlaceholder }}">
        </div>
    @endif

    @foreach ($fields as $field)
        @php($name = $field['name'] ?? '')
        <div class="field">
            <label for="filter-{{ $name }}">{{ $field['label'] ?? $name }}</label>

            @if (($field['type'] ?? 'select') === 'select')
                <select id="filter-{{ $name }}" name="{{ $name }}">
                    <option value="">{{ $field['placeholder'] ?? 'Semua' }}</option>
                    @foreach (($field['options'] ?? []) as $value => $label)
                        <option value="{{ $value }}" @selected((string) request($name) === (string) $value)>{{ $label }}</option>
                    @endforeach
                </select>
            @elseif (($field['type'] ?? '') === 'date')
                <input id="filter-{{ $name }}" type="date" name="{{ $name }}" value="{{ request($name) }}">
            @else
                <input id="filter-{{ $name }}" type="{{ $field['type'] ?? 'text' }}" name="{{ $name }}"
                       value="{{ request($name) }}" placeholder="{{ $field['placeholder'] ?? '' }}">
            @endif
        </div>
    @endforeach

    <div class="field">
        <button class="btn btn--cocoa" type="submit">
            <i class="fa-solid fa-filter"></i> {{ $buttonLabel }}
        </button>
    </div>
</form>
