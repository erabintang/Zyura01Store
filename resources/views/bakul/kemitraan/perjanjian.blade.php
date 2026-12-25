@extends('layouts.panel')

@section('title', 'Perjanjian Kemitraan')
@section('heading', 'Perjanjian Kemitraan')

@section('content')
    <div class="grid-side">
        <div class="card">
            <div class="card__head">
                <h2>{{ $partnership->umkmProfile?->business_name }}</h2>
                <span class="badge badge--{{ $partnership->isActive() ? 'success' : 'warning' }}">{{ $partnership->statusLabel() }}</span>
            </div>
            <div class="card__body prose">
                {!! html_clean($partnership->currentAgreement?->content ?? '<p>Perjanjian belum tersedia.</p>') !!}
            </div>

            @if (! $partnership->isActive())
                <div class="card__foot">
                    <form method="POST" action="{{ route('bakul.partnerships.sign', $partnership->id) }}" data-async>
                        @csrf
                        <label class="check mb-2">
                            <input type="checkbox" name="setuju" value="1" required>
                            <span class="small">Saya sudah membaca dan menyetujui seluruh isi perjanjian kemitraan ini.</span>
                        </label>
                        <button class="btn btn--success" type="submit"><i class="fa-solid fa-signature"></i> Setujui perjanjian</button>
                    </form>
                </div>
            @else
                <div class="card__foot">
                    <div class="flash flash--success mb-0">
                        <i class="fa-solid fa-circle-check"></i>
                        <div>Kemitraan sudah aktif. Kamu bisa membuka etalase dan memilih opsi harga.</div>
                    </div>
                </div>
            @endif
        </div>

        <aside>
            <div class="card">
                <div class="card__body small muted">
                    <h3 style="font-size:1rem;">Sebelum menyetujui</h3>
                    <ul style="padding-left:18px;">
                        <li>Harga jual dipilih dari opsi yang disediakan Mitra.</li>
                        <li>Wajib menyetor hasil penjualan sesuai jadwal.</li>
                        <li>Stok diterima lewat distribusi Mitra dan dicatat sistem.</li>
                    </ul>
                </div>
            </div>
        </aside>
    </div>
@endsection
