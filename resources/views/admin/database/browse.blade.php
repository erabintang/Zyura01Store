@extends('layouts.panel')

@section('title', 'Tabel '.$table)
@section('heading', 'Tabel '.$table)

@section('content')
    <div class="row row--between mb-2" style="flex-wrap:wrap;gap:8px;">
        <p class="small muted" style="margin:0;">
            {{ $rows->total() }} baris · {{ count($columns) }} kolom · {{ $database }}
        </p>
        <a href="{{ route('admin.database.index') }}" class="btn btn--sm btn--outline" data-no-instant>
            <i class="fa-solid fa-arrow-left"></i> Daftar tabel
        </a>
    </div>

    <div class="card mb-2">
        <div class="card__body">
            <form method="GET" action="{{ route('admin.database.browse', $table) }}" class="row" style="gap:8px;flex-wrap:wrap;">
                <input type="search" name="q" value="{{ $search }}" placeholder="Cari isi kolom…" style="flex:1;min-width:220px;">
                <button class="btn btn--sm" type="submit">Cari</button>
                @if ($search)
                    <a href="{{ route('admin.database.browse', $table) }}" class="btn btn--sm btn--ghost" data-no-instant>Reset</a>
                @endif
            </form>
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    @foreach ($columns as $column)
                        <th>
                            <a href="{{ route('admin.database.browse', ['table' => $table, 'q' => $search, 'sort' => $column['name'], 'arah' => $sort === $column['name'] && $arah === 'asc' ? 'desc' : 'asc']) }}"
                               title="{{ $column['type'] }}{{ $column['nullable'] ? ' · nullable' : '' }}">
                                {{ $column['name'] }}
                                @if ($sort === $column['name'])
                                    <i class="fa-solid fa-caret-{{ $arah === 'asc' ? 'up' : 'down' }}"></i>
                                @endif
                            </a>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        @foreach ($columns as $column)
                            @php($value = data_get($row, $column['name']))
                            <td class="tiny">
                                @if (is_null($value))
                                    <span class="muted">NULL</span>
                                @else
                                    {{ Str::limit((string) $value, 90) }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($columns) }}" class="muted">Tabel ini belum punya baris.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $rows->links() }}
@endsection
