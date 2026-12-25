@extends('layouts.panel')

@section('title', 'Setoran ' . $settlement->settlement_number)
@section('heading', 'Setoran ke ' . $settlement->umkmProfile?->business_name)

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
                    <div class="money-row"><span>Keuntungan kamu</span><strong>{{ rupiah($settlement->total_commission) }}</strong></div>
                    <div class="money-row"><span>Sudah disetor</span><strong>{{ rupiah($settlement->amount_paid) }}</strong></div>
                    <div class="money-row total"><span>Sisa tagihan</span><span>{{ rupiah($settlement->remainingBalance()) }}</span></div>
                    <p class="tiny muted mt-1 mb-0">Jatuh tempo {{ tanggal_id($settlement->due_date) }}.</p>
                </div>
            </div>

            <div class="card">
                <div class="card__head"><h2>Kirim bukti setoran</h2></div>
                <div class="card__body">
                    @if ($settlement->remainingBalance() <= 0)
                        <div class="flash flash--success mb-0"><i class="fa-solid fa-circle-check"></i><div>Setoran sudah lunas. Terima kasih!</div></div>
                    @else
                        <form method="POST" action="{{ route('bakul.settlements.pay', $settlement->id) }}" enctype="multipart/form-data" class="form-grid" data-async>
                            @csrf
                            <div class="field">
                                <label for="amount">Nominal disetor</label>
                                <input id="amount" type="number" name="amount" min="1" max="{{ (int) $settlement->remainingBalance() }}" value="{{ (int) $settlement->remainingBalance() }}" required>
                            </div>
                            <div class="field">
                                <label for="payment_method">Metode</label>
                                <select id="payment_method" name="payment_method" required>
                                    <option value="Transfer Bank">Transfer Bank</option>
                                    <option value="QRIS">QRIS</option>
                                    <option value="Tunai">Tunai</option>
                                </select>
                            </div>
                            <div class="field field--full">
                                <label for="proof_file">Bukti setor</label>
                                <input id="proof_file" type="file" name="proof_file" accept=".jpg,.jpeg,.png,.pdf" required>
                            </div>
                            <div class="field field--full">
                                <label for="notes">Catatan</label>
                                <input id="notes" type="text" name="notes" maxlength="300">
                            </div>
                            <div class="field field--full">
                                <button class="btn" type="submit"><i class="fa-solid fa-paper-plane"></i> Kirim bukti setoran</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <aside class="card">
            <div class="card__head"><h2 style="font-size:1rem;">Riwayat setoran</h2></div>
            <div class="card__body">
                @forelse ($settlement->payments as $payment)
                    <div class="list-item mb-1">
                        <div class="grow">
                            <div class="small strong">{{ rupiah($payment->amount) }}</div>
                            <div class="tiny muted">{{ tanggal_waktu_id($payment->created_at) }}</div>
                        </div>
                        <x-badge :label="ucfirst($payment->status)" :tone="$payment->status === 'verified' ? 'success' : ($payment->status === 'rejected' ? 'danger' : 'warning')" />
                    </div>
                @empty
                    <p class="small muted mb-0">Belum ada setoran.</p>
                @endforelse
            </div>
        </aside>
    </div>
@endsection
