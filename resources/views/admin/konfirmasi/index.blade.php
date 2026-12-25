@extends('layouts.panel')

@section('title', 'Dashboard Submission Pembayaran')
@section('heading', 'Dashboard Submission Pembayaran')

@section('content')
    <div class="stats mb-2">
        <x-stat label="Menunggu verifikasi" :value="$counts['pending']" icon="fa-hourglass-half" />
        <x-stat label="Terverifikasi" :value="$counts['verified']" icon="fa-circle-check" />
        <x-stat label="Ditolak" :value="$counts['rejected']" icon="fa-ban" />
        <x-stat label="Nilai terverifikasi" :value="rupiah($counts['nominal'])" icon="fa-money-bill-trend-up" />
    </div>

    <div class="card mb-2">
        <div class="card__body">
            <div class="tabs mb-2">
                <a href="{{ route('admin.payments.index') }}" class="{{ ! request('status') ? 'active' : '' }}">Semua</a>
                <a href="{{ route('admin.payments.index', ['status' => 'pending']) }}" class="{{ request('status') === 'pending' ? 'active' : '' }}">Menunggu</a>
                <a href="{{ route('admin.payments.index', ['status' => 'verified']) }}" class="{{ request('status') === 'verified' ? 'active' : '' }}">Terverifikasi</a>
                <a href="{{ route('admin.payments.index', ['status' => 'rejected']) }}" class="{{ request('status') === 'rejected' ? 'active' : '' }}">Ditolak</a>
            </div>

            <x-filter-bar
                :action="route('admin.payments.index')"
                search-placeholder="No. pesanan, pengirim, atau email…"
                search-name="cari"
                :fields="[
                    ['name' => 'status', 'label' => 'Status', 'options' => ['pending' => 'Menunggu', 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak']],
                    ['name' => 'metode', 'label' => 'Metode', 'options' => collect($methods)->map(fn ($m) => $m['label'])->all()],
                    ['name' => 'dari', 'label' => 'Dari tanggal', 'type' => 'date'],
                ]"
            />
        </div>
    </div>

    @if ($confirmations->isEmpty())
        <x-empty title="Tidak ada submission" text="Semua bukti transfer dari pembeli akan masuk ke halaman ini." icon="fa-money-check-dollar" />
    @else
        <div class="grid grid-2">
            @foreach ($confirmations as $confirmation)
                <div class="card">
                    <div class="card__head">
                        <div>
                            <a class="strong" href="{{ route('admin.orders.show', $confirmation->order->order_number) }}">#{{ $confirmation->order->order_number }}</a>
                            <div class="tiny muted">
                                {{ $confirmation->order->buyer?->name }} · {{ tanggal_waktu_id($confirmation->submitted_at ?? $confirmation->created_at) }}
                            </div>
                        </div>
                        <x-badge :label="$confirmation->statusLabel()" :tone="$confirmation->statusColor()" />
                    </div>
                    <div class="card__body">
                        <div class="row" style="align-items:flex-start;gap:14px;">
                            <div style="flex:0 0 96px;">
                                @if ($confirmation->proofUrl())
                                    @if ($confirmation->isPdf())
                                        <a href="{{ route('admin.payments.file', $confirmation->id) }}" target="_blank" rel="noopener"
                                           class="card center" style="padding:14px 6px;display:block;">
                                            <i class="fa-solid fa-file-pdf" style="font-size:24px;color:var(--red)"></i>
                                            <div class="tiny muted">PDF</div>
                                        </a>
                                    @else
                                        <a href="{{ route('admin.payments.file', $confirmation->id) }}" target="_blank" rel="noopener">
                                            <img src="{{ route('admin.payments.file', $confirmation->id) }}" alt="Bukti transfer"
                                                 style="width:96px;height:96px;object-fit:cover;border-radius:10px;border:1px solid var(--line);">
                                        </a>
                                    @endif
                                @else
                                    <div class="card center" style="padding:20px 6px;"><i class="fa-solid fa-paperclip muted"></i><div class="tiny muted">Tidak ada</div></div>
                                @endif
                            </div>

                            <div class="grow">
                                <div class="small"><span class="muted">Metode:</span> <strong>{{ $confirmation->methodLabel() }}</strong></div>
                                <div class="small"><span class="muted">Tujuan:</span> {{ $confirmation->payment_destination }}</div>
                                <div class="copyline mt-1">
                                    <code>{{ $confirmation->destinationNumber() ?? '-' }}</code>
                                    @if ($confirmation->destinationNumber())
                                        <button class="btn btn--xs btn--outline" type="button" data-copy="{{ $confirmation->destinationNumber() }}">Salin</button>
                                    @endif
                                </div>
                                <div class="small mt-1"><span class="muted">Nominal:</span> <strong>{{ rupiah($confirmation->amount) }}</strong></div>
                                <div class="tiny muted">Pengirim: {{ $confirmation->sender_name ?: '-' }} · Email: {{ $confirmation->buyer_email }}</div>
                            </div>
                        </div>

                        @if ($confirmation->notes)
                            <div class="money-box mt-2"><div class="tiny muted">Catatan pembeli</div><div class="small">{{ $confirmation->notes }}</div></div>
                        @endif

                        @if ($confirmation->proof_file)
                            <a href="{{ route('admin.payments.file', $confirmation->id) }}" target="_blank" rel="noopener"
                               class="row mt-2" style="gap:8px;align-items:center;text-decoration:none;">
                                <img src="{{ $confirmation->proofUrl() }}" alt="Bukti transfer"
                                     style="width:72px;height:72px;object-fit:cover;border-radius:10px;border:1px solid var(--line);">
                                <span class="tiny" style="font-weight:700;color:var(--brand-700);">Lihat bukti bayar</span>
                            </a>
                        @endif

                        <div class="row mt-2">
                            @if ($confirmation->isPending())
                                <form method="POST" action="{{ route('admin.payments.verify', $confirmation->id) }}" data-async>
                                    @csrf
                                    <button class="btn btn--sm btn--success" type="submit"><i class="fa-solid fa-check"></i> Verifikasi & proses</button>
                                </form>
                                <button class="btn btn--sm btn--outline" type="button" data-open-dialog="reject-{{ $confirmation->id }}">Tolak</button>
                            @elseif ($confirmation->confirmedBy)
                                <span class="tiny muted">Diproses oleh {{ $confirmation->confirmedBy->name }} · {{ tanggal_waktu_id($confirmation->verified_at) }}</span>
                            @endif

                            <a href="{{ route('admin.orders.show', $confirmation->order->order_number) }}" class="btn btn--sm btn--outline">Lihat order</a>
                        </div>

                        @if ($confirmation->rejection_reason)
                            <p class="tiny mt-1" style="color:var(--red)">Alasan ditolak: {{ $confirmation->rejection_reason }}</p>
                        @endif
                    </div>
                </div>

                <dialog class="sheet" id="reject-{{ $confirmation->id }}">
                    <form method="POST" action="{{ route('admin.payments.reject', $confirmation->id) }}" data-async>
                        @csrf
                        <div class="sheet__head">
                            <h2>Tolak submission</h2>
                            <button class="icon-btn" type="button" data-close-dialog aria-label="Tutup">×</button>
                        </div>
                        <div class="sheet__body">
                            <div class="field">
                                <label for="reason-{{ $confirmation->id }}">Alasan</label>
                                <input id="reason-{{ $confirmation->id }}" type="text" name="reason" required placeholder="Nominal tidak sesuai">
                            </div>
                            <p class="tiny muted mb-0">Order kembali ke status Menunggu Pembayaran dan pembeli menerima email untuk kirim ulang.</p>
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
