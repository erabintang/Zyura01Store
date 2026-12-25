@extends('layouts.panel')

@section('title', 'Ajukan Kemitraan')
@section('heading', 'Cari Mitra UMKM')

@section('content')
    <div class="card mb-2">
        <div class="card__body">
            <form method="GET" action="{{ route('bakul.partnerships.create') }}" class="filters" style="grid-template-columns:1.6fr auto;">
                <div class="field">
                    <label for="q">Cari Mitra</label>
                    <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Nama usaha mitra…">
                </div>
                <div class="field"><button class="btn btn--cocoa" type="submit">Cari</button></div>
            </form>
        </div>
    </div>

    <div class="flash flash--info mb-2">
        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
        <div>
            Sebelum mengajukan, pastikan <strong>nomor WhatsApp</strong> dan alamat toko sudah diisi di
            <a href="{{ route('bakul.shop.edit') }}">Profil Toko</a>. Mitra memakai nomor WA itu untuk verifikasi kemitraan.
        </div>
    </div>

    @if ($mitra->isEmpty())
        <x-empty title="Mitra tidak ditemukan" text="Coba kata kunci lain." icon="fa-store" />
    @else
        <div class="grid grid-2">
            @foreach ($mitra as $row)
                <div class="card">
                    <div class="card__head">
                        <div>
                            <h2 style="font-size:1rem;">{{ $row->business_name }}</h2>
                            <span class="tiny muted">{{ $row->city ?: 'Kabupaten Brebes' }} · {{ $row->products_count }} produk</span>
                        </div>
                        @if (isset($existing[$row->id]))
                            <x-badge :label="config('zyura.partnership_status.' . $existing[$row->id], $existing[$row->id])" tone="info" />
                        @endif
                    </div>
                    <div class="card__body">
                        @if ($row->description)
                            <p class="small muted">{{ Str::limit(strip_tags($row->description), 130) }}</p>
                        @endif

                        @if (isset($existing[$row->id]))
                            <p class="tiny muted mb-0">Sudah ada pengajuan/kemitraan dengan Mitra ini.</p>
                        @else
                            <form method="POST" action="{{ route('bakul.partnerships.store') }}" class="stack-sm" data-async>
                                @csrf
                                <input type="hidden" name="umkm_profile_id" value="{{ $row->id }}">
                                <div class="field mb-0">
                                    <label for="notes-{{ $row->id }}">Pesan untuk Mitra (opsional)</label>
                                    <input id="notes-{{ $row->id }}" type="text" name="notes" maxlength="300" placeholder="Saya ingin menjual produk Anda di Brebes.">
                                </div>
                                <button class="btn btn--sm" type="submit">Ajukan kemitraan</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        {{ $mitra->links() }}
    @endif
@endsection
