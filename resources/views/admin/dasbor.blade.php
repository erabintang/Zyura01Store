@extends('layouts.panel')

@section('title', 'Dasbor Admin Web')
@section('heading', 'Dasbor Admin Web')

@section('content')
    <div class="stats mb-2">
        <x-stat label="Pesanan" :value="$stats['pesanan']" icon="fa-receipt" hint="Omzet {{ rupiah($stats['omzet']) }}" />
        <x-stat label="Submission bayar" :value="$stats['pending']" icon="fa-money-check-dollar" hint="Menunggu verifikasi" />
        <x-stat label="Mitra / Bakul" :value="$stats['mitra'] . ' / ' . $stats['bakul']" icon="fa-store" :hint="$stats['pembeli'] . ' pembeli'" />
        <x-stat label="Biaya layanan" :value="rupiah($stats['biaya'])" icon="fa-percent" hint="Piutang setoran {{ rupiah($stats['piutang']) }}" />
    </div>

    @if ($stats['pending'] > 0)
        <div class="flash flash--warning">
            <i class="fa-solid fa-bell"></i>
            <div>
                <strong>{{ $stats['pending'] }} submission pembayaran menunggu verifikasi.</strong>
                <a href="{{ route('admin.payments.index', ['status' => 'pending']) }}" class="btn btn--xs btn--cocoa mt-1">Buka dashboard</a>
            </div>
        </div>
    @endif

    <div class="analytics-grid mb-2">
        <div class="card analytics-card">
            <div class="card__head">
                <h2><i class="fa-solid fa-chart-pie" style="color:var(--brand);margin-right:6px;"></i>Komposisi status pesanan</h2>
                <span class="tiny muted">Semua pesanan</span>
            </div>
            <div class="card__body">
                <x-donut-chart :data="$statusDonut" :center-value="number_format($stats['pesanan'], 0, ',', '.')" center-label="pesanan" />
            </div>
        </div>

        <div class="card analytics-card">
            <div class="card__head">
                <h2><i class="fa-solid fa-chart-column" style="color:var(--brand);margin-right:6px;"></i>Omzet 7 hari terakhir</h2>
                <span class="badge badge--brand">{{ rupiah($totalOmzetHarian) }}</span>
            </div>
            <div class="card__body">
                <x-bar-chart :data="$omzetHarian" format="rupiah" empty-text="Belum ada omzet dalam 7 hari terakhir." />
            </div>
        </div>
    </div>

    <div class="grid-side">
        <div>
            <div class="card mb-2">
                <div class="card__head">
                    <h2>Submission pembayaran terbaru</h2>
                    <a href="{{ route('admin.payments.index') }}" class="btn btn--xs btn--outline">Semua</a>
                </div>
                <div class="card__body">
                    @forelse ($submissions as $confirmation)
                        <div class="list-item mb-1">
                            <i class="fa-solid {{ config('zyura.payment_methods.' . $confirmation->payment_method . '.icon', 'fa-receipt') }}" style="color:var(--brand)"></i>
                            <div class="grow">
                                <div class="small strong">#{{ $confirmation->order?->order_number }} · {{ rupiah($confirmation->amount) }}</div>
                                <div class="tiny muted">{{ $confirmation->order?->buyer?->name }} · {{ $confirmation->methodLabel() }} · {{ tanggal_waktu_id($confirmation->submitted_at ?? $confirmation->created_at) }}</div>
                            </div>
                            <x-badge :label="$confirmation->statusLabel()" :tone="$confirmation->statusColor()" />
                            @if ($confirmation->isPending())
                                <form method="POST" action="{{ route('admin.payments.verify', $confirmation->id) }}" data-async>
                                    @csrf
                                    <button class="btn btn--xs btn--success" type="submit">Verifikasi</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="small muted mb-0">Belum ada submission.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <aside>
            <div class="card mb-2">
                <div class="card__head"><h2 style="font-size:1rem;">Komposisi pengguna</h2></div>
                <div class="card__body">
                    <x-donut-chart :data="$peranDonut" :size="148" center-label="akun" />
                </div>
            </div>

            <div class="card mb-2">
                <div class="card__head"><h2 style="font-size:1rem;">Permohonan kemitraan</h2></div>
                <div class="card__body">
                    @forelse ($menungguVerifikasi as $partnership)
                        <div class="list-item mb-1">
                            <div class="grow">
                                <div class="small strong truncate">{{ $partnership->bakulUser?->bakulProfile?->store_name ?? $partnership->bakulUser?->name }}</div>
                                <div class="tiny muted">→ {{ $partnership->umkmProfile?->business_name }}</div>
                            </div>
                            <x-badge :label="$partnership->statusLabel()" :tone="$partnership->statusColor()" />
                        </div>
                    @empty
                        <p class="small muted mb-0">Tidak ada permohonan baru.</p>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card__head"><h2 style="font-size:1rem;">Mitra teratas</h2></div>
                <div class="card__body">
                    @php($maxKemitraan = max(1, (int) $mitraTeratas->max('partnerships_count')))
                    <div class="hbar">
                        @forelse ($mitraTeratas as $mitra)
                            <div class="hbar__row">
                                <div class="hbar__head">
                                    <span class="small strong truncate">{{ $mitra->business_name }}</span>
                                    <span class="tiny muted nowrap">{{ $mitra->partnerships_count }} kemitraan</span>
                                </div>
                                <div class="hbar__track">
                                    <span class="hbar__fill" style="width: {{ max(4, (int) round(($mitra->partnerships_count / $maxKemitraan) * 100)) }}%;"></span>
                                </div>
                                <div class="tiny muted">Piutang {{ rupiah($mitra->piutang ?? 0) }}</div>
                            </div>
                        @empty
                            <p class="small muted mb-0">Belum ada mitra.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </aside>
    </div>
@endsection
