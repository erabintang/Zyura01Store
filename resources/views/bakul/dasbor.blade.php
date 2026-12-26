@extends('layouts.panel')

@section('title', 'Dasbor Bakul')
@section('heading', 'Dasbor ' . ($profile?->store_name ?? 'Bakul Ingser'))

@section('content')
    <div class="stats mb-2">
        <x-stat label="Produk tampil" :value="$stats['etalase']" icon="fa-store" hint="{{ $stats['stok'] }} unit stok" />
        <x-stat label="Perlu verifikasi" :value="$stats['perlu_verif']" icon="fa-money-check-dollar" />
        <x-stat label="Pesanan" :value="$stats['pesanan']" icon="fa-receipt" />
        <x-stat label="Omzet" :value="rupiah($stats['omzet'])" icon="fa-chart-line" hint="Setoran {{ rupiah($stats['setoran']) }}" />
    </div>

    <div class="card mb-2">
        <div class="card__head">
            <h2><i class="fa-solid fa-people-group" style="color:var(--brand);margin-right:6px;"></i>Ringkasan per Mitra</h2>
            <span class="tiny muted">Stok, laku, sisa utang, jatuh tempo</span>
        </div>
        <div class="card__body">
            @forelse ($mitraSummary as $row)
                <div class="list-item mb-1">
                    <div class="grow">
                        <div class="small strong">{{ $row['mitra'] }}</div>
                        <div class="tiny muted">
                            Stok {{ number_format($row['stock'], 0, ',', '.') }} unit · Laku {{ number_format($row['sold'], 0, ',', '.') }} unit
                            · Jatuh tempo {{ $row['next_due'] ? tanggal_id($row['next_due']) : '-' }}
                        </div>
                    </div>
                    <div class="right">
                        <div class="small strong">{{ rupiah($row['due']) }}</div>
                        <div class="tiny muted">{{ $row['due'] > 0 ? 'Sisa utang' : 'Lunas' }}</div>
                    </div>
                </div>
            @empty
                <p class="small muted mb-0">Belum ada kemitraan aktif.</p>
            @endforelse
        </div>
    </div>

    @if ($profile && $profile->status !== 'active')
        <div class="flash flash--warning">
            <i class="fa-solid fa-hourglass-half"></i>
            <div><strong>Akun toko belum terverifikasi.</strong> Admin akan memverifikasi sebelum etalase tampil publik.</div>
        </div>
    @endif

    <div class="analytics-grid mb-2">
        <div class="card analytics-card">
            <div class="card__head">
                <h2><i class="fa-solid fa-chart-pie" style="color:var(--brand);margin-right:6px;"></i>Status pesanan</h2>
                <span class="tiny muted">Etalase ini</span>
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
                    <h2>Konfirmasi pembayaran menunggu</h2>
                    <a href="{{ route('bakul.payments.index') }}" class="btn btn--xs btn--outline">Semua</a>
                </div>
                <div class="card__body">
                    @forelse ($konfirmasi as $confirmation)
                        <div class="list-item mb-1">
                            <i class="fa-solid fa-money-check-dollar" style="color:var(--brand)"></i>
                            <div class="grow">
                                <div class="small strong">#{{ $confirmation->order?->order_number }}</div>
                                <div class="tiny muted">{{ $confirmation->methodLabel() }} · {{ rupiah($confirmation->amount) }} · {{ $confirmation->sender_name }}</div>
                            </div>
                            <form method="POST" action="{{ route('bakul.payments.verify', $confirmation->id) }}" data-async>
                                @csrf
                                <button class="btn btn--xs btn--success" type="submit">Verifikasi</button>
                            </form>
                        </div>
                    @empty
                        <p class="small muted mb-0">Tidak ada bukti yang menunggu verifikasi.</p>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card__head"><h2>Pesanan butuh tindakan</h2><a href="{{ route('bakul.orders.index') }}" class="btn btn--xs btn--outline">Semua</a></div>
                <div class="card__body">
                    @forelse ($pesananBaru as $order)
                        <div class="list-item mb-1">
                            <div class="grow">
                                <a class="small strong" href="{{ route('bakul.orders.show', $order->order_number) }}">#{{ $order->order_number }}</a>
                                <div class="tiny muted">{{ $order->buyer?->name }} · {{ $order->items->sum('quantity') }} barang</div>
                            </div>
                            <strong class="small">{{ rupiah($order->total) }}</strong>
                            <x-badge :label="$order->statusLabel()" :tone="$order->statusColor()" />
                        </div>
                    @empty
                        <p class="small muted mb-0">Tidak ada pesanan baru.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <aside>
            <div class="card mb-2">
                <div class="card__head">
                    <h2 style="font-size:1rem;"><i class="fa-solid fa-clapperboard" style="color:var(--brand);margin-right:6px;"></i>Reels promosi</h2>
                    <a href="{{ route('bakul.reels.index') }}" class="tiny">Kelola</a>
                </div>
                <div class="card__body">
                    <p class="small muted">Buat video pendek berisi deskripsi dan tandai produkmu agar pembeli tertarik.</p>
                    <a href="{{ route('bakul.reels.create') }}" class="btn btn--sm btn--block"><i class="fa-solid fa-plus"></i> Buat Reels</a>
                </div>
            </div>

            <div class="card">
                <div class="card__head"><h2 style="font-size:1rem;">Kemitraan saya</h2><a href="{{ route('bakul.partnerships.index') }}" class="tiny">Semua</a></div>
                <div class="card__body">
                    @forelse ($kemitraan as $partnership)
                        <div class="list-item mb-1">
                            <div class="grow">
                                <div class="small strong truncate">{{ $partnership->umkmProfile?->business_name }}</div>
                                <div class="tiny muted">{{ $partnership->statusLabel() }}</div>
                            </div>
                            <x-badge :label="$partnership->statusLabel()" :tone="$partnership->statusColor()" />
                        </div>
                    @empty
                        <p class="small muted">Belum ada kemitraan.</p>
                        <a href="{{ route('bakul.partnerships.create') }}" class="btn btn--sm">Ajukan kemitraan</a>
                    @endforelse
                </div>
            </div>
        </aside>
    </div>
@endsection
