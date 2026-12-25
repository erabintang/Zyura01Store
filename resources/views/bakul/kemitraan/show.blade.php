@extends('layouts.panel')

@section('title', 'Detail Kemitraan')
@section('heading', 'Detail Kemitraan')

@section('content')
    <div class="grid-side">
        <div>
            <div class="card mb-2">
                <div class="card__head">
                    <div>
                        <h2>{{ $partnership->umkmProfile?->business_name }}</h2>
                        <span class="tiny muted">Kemitraan #{{ $partnership->id }} · diajukan {{ tanggal_id($partnership->created_at) }}</span>
                    </div>
                    <x-badge :label="$partnership->statusLabel()" :tone="$partnership->statusColor()" />
                </div>
                <div class="card__body">
                    <div class="grid grid-2 small">
                        <div>
                            <div class="tiny muted">Mitra</div>
                            <div class="strong">{{ $partnership->umkmProfile?->business_name }}</div>
                            <div class="tiny muted mt-1">Kota</div>
                            <div>{{ $partnership->umkmProfile?->city ?: 'Brebes' }}</div>
                        </div>
                        <div>
                            <div class="tiny muted">Persetujuan Mitra</div>
                            <div>{{ $partnership->mitra_approved_at ? tanggal_waktu_id($partnership->mitra_approved_at) : 'Belum' }}</div>
                            <div class="tiny muted mt-1">Persetujuan kamu</div>
                            <div>{{ $partnership->bakul_approved_at ? tanggal_waktu_id($partnership->bakul_approved_at) : 'Belum' }}</div>
                        </div>
                    </div>

                    @if ($partnership->isApproved())
                        <a href="{{ route('bakul.partnerships.agreement', $partnership->id) }}" class="btn mt-2">
                            <i class="fa-solid fa-file-signature"></i> Baca & setujui perjanjian
                        </a>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card__head"><h2>Perjanjian</h2></div>
                <div class="card__body prose">
                    @if ($partnership->currentAgreement)
                        <p class="tiny muted">
                            Versi {{ $partnership->currentAgreement->version }} ·
                            Mitra: {{ $partnership->currentAgreement->mitra_signed ? 'setuju' : 'belum' }} ·
                            Bakul: {{ $partnership->currentAgreement->bakul_signed ? 'setuju' : 'belum' }}
                        </p>
                        {!! html_clean($partnership->currentAgreement->content) !!}
                    @else
                        <p class="muted">Belum ada perjanjian.</p>
                    @endif
                </div>
            </div>
        </div>

        <aside>
            <div class="card">
                <div class="card__head"><h2 style="font-size:1rem;">Produk diterima</h2></div>
                <div class="card__body">
                    @forelse ($partnership->resellerProducts as $item)
                        <div class="list-item mb-1">
                            <div class="grow">
                                <div class="small strong truncate">{{ $item->product?->name }}</div>
                                <div class="tiny muted">Stok {{ $item->stock_available }} · {{ rupiah($item->sellPrice()) }}</div>
                            </div>
                            <x-badge :label="$item->is_listed ? 'Tampil' : 'Sembunyi'" :tone="$item->is_listed ? 'success' : 'muted'" />
                        </div>
                    @empty
                        <p class="small muted mb-0">Belum ada distribusi produk.</p>
                    @endforelse
                </div>
            </div>
        </aside>
    </div>
@endsection
