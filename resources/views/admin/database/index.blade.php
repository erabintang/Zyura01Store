@extends('layouts.panel')

@section('title', 'Basis Data')
@section('heading', 'Basis Data')

@section('content')
    <p class="small muted">
        Panel ini membaca database MySQL yang sedang dipakai aplikasi (tanpa phpMyAdmin).
        Isi tabel ditampilkan lewat Eloquent/query builder, jadi tidak ada perintah SQL bebas dari browser.
    </p>

    <div class="card mb-2">
        <div class="card__body">
            <div class="row row--between" style="flex-wrap:wrap;gap:12px;">
                <div class="row" style="gap:18px;flex-wrap:wrap;">
                    <div><div class="tiny muted">Driver</div><div class="strong">{{ $driver }}</div></div>
                    <div><div class="tiny muted">Database</div><div class="strong">{{ $database }}</div></div>
                    <div><div class="tiny muted">Host</div><div class="strong">{{ $host }}</div></div>
                </div>

                <div class="row" style="gap:6px;">
                    <a href="{{ route('admin.database.export') }}" class="btn btn--sm" data-no-instant>
                        <i class="fa-solid fa-download"></i> Ekspor cadangan .sql
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row row--between mb-2">
        <h2 style="font-size:1.1rem;margin:0;">{{ count($tables) }} tabel</h2>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Tabel</th><th class="num">Jumlah baris</th><th></th></tr>
            </thead>
            <tbody>
                @foreach ($tables as $table)
                    <tr>
                        <td class="strong">{{ $table['name'] }}</td>
                        <td class="num">{{ number_format($table['rows'], 0, ',', '.') }}</td>
                        <td class="right">
                            <a href="{{ route('admin.database.browse', $table['name']) }}" class="btn btn--xs btn--outline">Lihat isi</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <p class="tiny muted mt-2">
        Cadangan memakai format MySQL (DROP + CREATE TABLE + INSERT) sehingga bisa diimpor kembali lewat
        phpMyAdmin portabel di /phpmyadmin atau alat MySQL lain.
    </p>
@endsection
