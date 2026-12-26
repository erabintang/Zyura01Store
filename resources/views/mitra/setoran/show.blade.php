@extends('layouts.panel')

@section('title', 'Setoran ' . $settlement->settlement_number)
@section('heading', 'Detail Setoran')

@section('content')
    <div class="grid-side">
        <div>
            <div class="card mb-2">
                <div class="card__head">
                    <h2>{{ $settlement->settlement_number }}</h2>
                    <x-badge :label="$settlement->statusLabel()" :tone="$settlement->statusColor()" />
                </div>
                <div class="card__body">
                    <div class="money-row"><span>Total penjualan</span><strong>{{ rupiah($settlement->total_sales) }}</strong></div>
                    <div class="money-row"><span>Komisi Bakul</span><strong>{{ rupiah($settlement->total_commission) }}</strong></div>
                    <div class="money-row"><span>Biaya layanan</span><strong>{{ rupiah($settlement->platform_fee_total) }}</strong></div>
                    <div class="money-row"><span>Jatuh tempo</span><strong>{{ tanggal_id($settlement->due_date) }}</strong></div>
                    <div class="money-row total"><span>Sisa tagihan</span><span>{{ rupiah($settlement->remainingBalance()) }}</span></div>
                </div>
            </div>

            <div class="card mb-2">
                <div class="card__head"><h2>Rincian per pesanan</h2></div>
                <div class="card__body">
                    <div class="table-wrap" style="border:0;">
                        <table class="table" style="min-width:0;">
                            <thead><tr><th>Pesanan</th><th class="num">Jual</th><th class="num">Modal</th><th class="num">Komisi</th><th class="num">Setor</th></tr></thead>
                            <tbody>
                                @foreach ($settlement->details as $detail)
                                    <tr>
                                        <td class="tiny">
                                            @if ($detail->order)
                                                {{ $detail->order->order_number }}
                                            @elseif ($detail->offlineSale)
                                                Luar website: {{ $detail->offlineSale->product?->name ?? '-' }} ({{ $detail->offlineSale->channelLabel() }})
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="num">{{ rupiah($detail->sell_price) }}</td>
                                        <td class="num">{{ rupiah($detail->base_price) }}</td>
                                        <td class="num">{{ rupiah($detail->commission) }}</td>
                                        <td class="num">{{ rupiah($detail->amount_to_mitra) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <aside>
            <div class="card">
                <div class="card__head"><h2 style="font-size:1rem;">Bukti setoran Bakul</h2></div>
                <div class="card__body">
                    @forelse ($settlement->payments as $payment)
                        <div class="list-item mb-1">
                            <div class="grow">
                                <div class="small strong">{{ rupiah($payment->amount) }}</div>
                                <div class="tiny muted">{{ $payment->payment_method }} · {{ tanggal_waktu_id($payment->created_at) }}</div>
                            </div>
                            <div class="right">
                                <x-badge :label="ucfirst($payment->status)" :tone="$payment->status === 'verified' ? 'success' : ($payment->status === 'rejected' ? 'danger' : 'warning')" />
                                @if ($payment->proofUrl())
                                    <a href="{{ $payment->proofUrl() }}" target="_blank" rel="noopener" class="tiny" style="display:block;">Lihat bukti</a>
                                @endif
                                @if ($payment->status === 'pending')
                                    <form method="POST" action="{{ route('mitra.settlements.verify', [$settlement->id, $payment->id]) }}" data-async class="mt-1">
                                        @csrf
                                        <button class="btn btn--xs btn--success" type="submit">Verifikasi</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="small muted mb-0">Belum ada bukti setoran.</p>
                    @endforelse
                </div>
            </div>
        </aside>
    </div>
@endsection
