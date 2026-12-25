@extends('layouts.panel')

@section('title', 'Kemitraan Bakul')
@section('heading', 'Kemitraan Saya')

@section('content')
    <div class="card mb-2">
        <div class="card__body row row--between">
            <div class="tabs">
                <a href="{{ route('bakul.partnerships.index') }}" class="{{ ! request('status') ? 'active' : '' }}">Semua</a>
                @foreach ($statuses as $key => $label)
                    <a href="{{ route('bakul.partnerships.index', ['status' => $key]) }}" class="{{ request('status') === $key ? 'active' : '' }}">{{ $label }}</a>
                @endforeach
            </div>
            <a href="{{ route('bakul.partnerships.create') }}" class="btn btn--sm"><i class="fa-solid fa-plus"></i> Ajukan ke Mitra</a>
        </div>
    </div>

    @if ($partnerships->isEmpty())
        <x-empty title="Belum ada kemitraan" text="Pilih Mitra UMKM yang ingin kamu ajak bekerja sama." icon="fa-handshake" :action="route('bakul.partnerships.create')" action-label="Cari Mitra" />
    @else
        <div class="grid grid-2">
            @foreach ($partnerships as $partnership)
                <div class="card">
                    <div class="card__head">
                        <div>
                            <h2 style="font-size:1rem;">{{ $partnership->umkmProfile?->business_name }}</h2>
                            <span class="tiny muted">Diajukan {{ tanggal_id($partnership->created_at) }}</span>
                        </div>
                        <x-badge :label="$partnership->statusLabel()" :tone="$partnership->statusColor()" />
                    </div>
                    <div class="card__body">
                        @if ($partnership->isApproved())
                            <div class="flash flash--info mb-2">
                                <i class="fa-solid fa-file-signature"></i>
                                <div>Mitra sudah menyetujui. Setujui perjanjian agar kemitraan aktif.</div>
                            </div>
                        @elseif ($partnership->isActive())
                            <p class="small muted">Kemitraan aktif. Kamu bisa menerima distribusi stok dan membuka etalase.</p>
                        @elseif ($partnership->isRejected())
                            <p class="small muted">Ditolak: {{ $partnership->rejection_reason }}</p>
                        @endif

                        <div class="row">
                            <a href="{{ route('bakul.partnerships.show', $partnership->id) }}" class="btn btn--sm btn--outline">Detail</a>
                            @if ($partnership->isApproved())
                                <a href="{{ route('bakul.partnerships.agreement', $partnership->id) }}" class="btn btn--sm">Baca & setujui perjanjian</a>
                            @elseif ($partnership->isActive())
                                <a href="{{ route('bakul.etalase.index') }}" class="btn btn--sm">Buka etalase</a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{ $partnerships->links() }}
    @endif
@endsection
