@extends('layouts.panel')

@section('title', 'Konfirmasi Pembayaran')
@section('heading', 'Konfirmasi Pembayaran')

@section('content')
    <div class="stats mb-2" style="grid-template-columns:repeat(3,minmax(0,1fr));">
        <x-stat label="Menunggu verifikasi" :value="$counts['pending']" icon="fa-hourglass-half" />
        <x-stat label="Terverifikasi" :value="$counts['verified']" icon="fa-circle-check" />
        <x-stat label="Ditolak" :value="$counts['rejected']" icon="fa-ban" />
    </div>

    <div class="card mb-2">
        <div class="card__body">
            <div class="tabs mb-2">
                <a href="{{ route('bakul.payments.index') }}" class="{{ ! request('status') ? 'active' : '' }}">Semua</a>
                <a href="{{ route('bakul.payments.index', ['status' => 'pending']) }}" class="{{ request('status') === 'pending' ? 'active' : '' }}">Menunggu</a>
                <a href="{{ route('bakul.payments.index', ['status' => 'verified']) }}" class="{{ request('status') === 'verified' ? 'active' : '' }}">Terverifikasi</a>
                <a href="{{ route('bakul.payments.index', ['status' => 'rejected']) }}" class="{{ request('status') === 'rejected' ? 'active' : '' }}">Ditolak</a>
            </div>

            <x-filter-bar
                :action="route('bakul.payments.index')"
                search-placeholder="Nomor pesanan atau nama pembeli…"
                search-name="cari"
                :fields="[
                    ['name' => 'status', 'label' => 'Status', 'options' => ['pending' => 'Menunggu', 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak']],
                    ['name' => 'metode', 'label' => 'Metode', 'options' => collect(config('zyura.payment_methods'))->map(fn ($m) => $m['label'])->all()],
                    ['name' => 'dari', 'label' => 'Dari tanggal', 'type' => 'date'],
                ]"
            />
        </div>
    </div>

    @if ($confirmations->isEmpty())
        <x-empty title="Tidak ada konfirmasi" text="Bukti transfer dari pembeli akan muncul di sini." icon="fa-money-check-dollar" />
    @else
        <div class="grid grid-2">
            @foreach ($confirmations as $confirmation)
                <div class="card">
                    <div class="card__head">
                        <div>
                            <a class="strong" href="{{ route('bakul.orders.show', $confirmation->order->order_number) }}">#{{ $confirmation->order->order_number }}</a>
                            <div class="tiny muted">{{ $confirmation->order->buyer?->name }} · {{ tanggal_waktu_id($confirmation->submitted_at ?? $confirmation->created_at) }}</div>
                        </div>
                        <x-badge :label="$confirmation->statusLabel()" :tone="$confirmation->statusColor()" />
                    </div>
                    <div class="card__body">
                        <div class="grid grid-2" style="gap:12px;">
                            <div>
                                <div class="tiny muted">Metode</div>
                                <div class="small strong">{{ $confirmation->methodLabel() }}</div>
                                <div class="tiny muted mt-1">Tujuan</div>
                                <div class="small">{{ $confirmation->payment_destination }}</div>
                                <div class="copyline mt-1">
                                    <code>{{ $confirmation->destinationNumber() ?? '-' }}</code>
                                    @if ($confirmation->destinationNumber())
                                        <button class="btn btn--xs btn--outline" type="button" data-copy="{{ $confirmation->destinationNumber() }}">Salin</button>
                                    @endif
                                </div>
                            </div>
                            <div>
                                <div class="tiny muted">Nominal</div>
                                <div class="small strong">{{ rupiah($confirmation->amount) }}</div>
                                <div class="tiny muted mt-1">Pengirim</div>
                                <div class="small">{{ $confirmation->sender_name ?: '-' }}</div>
                                <div class="tiny muted mt-1">Email pemesan</div>
                                <div class="small">{{ $confirmation->buyer_email }}</div>
                            </div>
                        </div>

                        @if ($confirmation->notes)
                            <div class="money-box mt-2"><div class="tiny muted">Catatan pembeli</div><div class="small">{{ $confirmation->notes }}</div></div>
                        @endif

                        <div class="row mt-2">
                            @if ($confirmation->proofUrl())
                                @if ($confirmation->isPdf())
                                    <a href="{{ $confirmation->proofUrl() }}" target="_blank" rel="noopener" class="btn btn--sm btn--outline">
                                        <i class="fa-solid fa-file-pdf"></i> Buka PDF
                                    </a>
                                @else
                                    <a href="{{ $confirmation->proofUrl() }}" target="_blank" rel="noopener">
                                        <img src="{{ $confirmation->proofUrl() }}" alt="Bukti transfer" style="width:86px;height:86px;object-fit:cover;border-radius:10px;border:1px solid var(--line);">
                                    </a>
                                @endif
                            @endif

                            @if ($confirmation->isPending())
                                <form method="POST" action="{{ route('bakul.payments.verify', $confirmation->id) }}" data-async>
                                    @csrf
                                    <button class="btn btn--sm btn--success" type="submit"><i class="fa-solid fa-check"></i> Terverifikasi</button>
                                </form>

                                <button class="btn btn--sm btn--outline" type="button" data-open-dialog="reject-{{ $confirmation->id }}">
                                    Tolak
                                </button>
                            @endif
                        </div>

                        @if ($confirmation->rejection_reason)
                            <p class="tiny mt-1" style="color:var(--red)">Alasan ditolak: {{ $confirmation->rejection_reason }}</p>
                        @endif
                    </div>
                </div>

                <dialog class="sheet" id="reject-{{ $confirmation->id }}">
                    <form method="POST" action="{{ route('bakul.payments.reject', $confirmation->id) }}" data-async>
                        @csrf
                        <div class="sheet__head">
                            <h2>Tolak bukti pembayaran</h2>
                            <button class="icon-btn" type="button" data-close-dialog aria-label="Tutup">×</button>
                        </div>
                        <div class="sheet__body">
                            <div class="field">
                                <label for="reason-{{ $confirmation->id }}">Alasan penolakan</label>
                                <input id="reason-{{ $confirmation->id }}" type="text" name="reason" required placeholder="Nominal tidak sesuai / bukti tidak jelas">
                            </div>
                            <p class="tiny muted mb-0">Pembeli akan menerima email untuk mengirim ulang bukti.</p>
                        </div>
                        <div class="sheet__foot">
                            <button class="btn btn--sm btn--outline" type="button" data-close-dialog>Batal</button>
                            <button class="btn btn--sm btn--danger" type="submit">Tolak</button>
                        </div>
                    </form>
                </dialog>
            @endforeach
        </div>

        {{ $confirmations->links() }}
    @endif
@endsection
