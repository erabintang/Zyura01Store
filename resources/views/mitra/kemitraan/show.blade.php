@extends('layouts.panel')

@section('title', 'Detail Kemitraan')
@section('heading', 'Detail Kemitraan')

@section('content')
    <div class="grid-side">
        <div>
            <div class="card mb-2">
                <div class="card__head">
                    <h2>{{ $partnership->bakulUser?->bakulProfile?->store_name ?? $partnership->bakulUser?->name }}</h2>
                    <x-badge :label="$partnership->statusLabel()" :tone="$partnership->statusColor()" />
                </div>
                <div class="card__body">
                    <div class="grid grid-2 small">
                        <div>
                            <div class="tiny muted">Nama Bakul</div>
                            <div class="strong">{{ $partnership->bakulUser?->name }}</div>
                            <div class="tiny muted mt-1">Email</div>
                            <div>{{ $partnership->bakulUser?->email }}</div>
                            <div class="tiny muted mt-1">No. WhatsApp (verifikasi)</div>
                            <div>
                                @if ($partnership->bakulUser?->phone)
                                    <a href="{{ wa_link($partnership->bakulUser->phone) }}" target="_blank" rel="noopener" style="font-weight:600;">
                                        <i class="fa-brands fa-whatsapp" style="color:#25D366;"></i> {{ $partnership->bakulUser->phone }}
                                    </a>
                                @else
                                    <span class="muted">Belum diisi Bakul</span>
                                @endif
                            </div>
                        </div>
                        <div>
                            <div class="tiny muted">Diajukan</div>
                            <div>{{ tanggal_waktu_id($partnership->created_at) }}</div>
                            <div class="tiny muted mt-1">Disetujui Mitra</div>
                            <div>{{ $partnership->mitra_approved_at ? tanggal_waktu_id($partnership->mitra_approved_at) : '-' }}</div>
                            <div class="tiny muted mt-1">Aktif</div>
                            <div>{{ $partnership->activated_at ? tanggal_waktu_id($partnership->activated_at) : 'Belum aktif' }}</div>
                        </div>
                    </div>

                    @if ($partnership->notes)
                        <div class="money-box mt-2"><div class="tiny muted">Catatan Bakul</div><div class="small">{{ $partnership->notes }}</div></div>
                    @endif

                    @if ($partnership->isPending())
                        @if ($partnership->bakulUser?->isPembeli())
                            <div class="money-box mt-2">
                                <div class="tiny muted">Pemohon masih berperan Pembeli</div>
                                <div class="small">Setelah disetujui, akun ini otomatis menjadi Bakul Ingser dengan toko di bawah. Email dapat dikoreksi bila keliru.</div>
                            </div>
                            <form method="POST" action="{{ route('mitra.partnerships.approve', $partnership->id) }}" class="mt-2" data-async>
                                @csrf
                                <div class="form-grid">
                                    <div class="field">
                                        <label for="store_name">Nama toko Bakul</label>
                                        <input id="store_name" type="text" name="store_name" value="{{ old('store_name', $partnership->bakulUser?->name) }}" required>
                                    </div>
                                    <div class="field">
                                        <label for="email">Email akun Bakul</label>
                                        <input id="email" type="email" name="email" value="{{ old('email', $partnership->bakulUser?->email) }}" required>
                                        <div class="field__hint">Notifikasi persetujuan dikirim ke email ini.</div>
                                    </div>
                                </div>
                                <button class="btn btn--success" type="submit"><i class="fa-solid fa-check"></i> Setujui & jadikan Bakul</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('mitra.partnerships.approve', $partnership->id) }}" class="mt-2" data-async>
                                @csrf
                                <button class="btn btn--success" type="submit"><i class="fa-solid fa-check"></i> Setujui permohonan</button>
                            </form>
                        @endif

                        <details class="reveal mt-2">
                            <summary>Tolak permohonan</summary>
                            <form method="POST" action="{{ route('mitra.partnerships.reject', $partnership->id) }}" class="row mt-1" data-async>
                                @csrf
                                <input type="text" name="reason" placeholder="Alasan penolakan" required style="max-width:280px;">
                                <button class="btn btn--sm btn--danger" type="submit">Tolak</button>
                            </form>
                        </details>
                    @endif

                    @if (in_array($partnership->status, ['pending', 'approved', 'active'], true))
                        <details class="reveal mt-2">
                            <summary>Keluarkan Bakul dari kemitraan</summary>
                            <form method="POST" action="{{ route('mitra.partnerships.terminate', $partnership->id) }}" class="row mt-1" data-async>
                                @csrf
                                <input type="text" name="reason" placeholder="Alasan (opsional)" maxlength="300" style="max-width:280px;">
                                <button class="btn btn--sm btn--danger" type="submit">Keluarkan</button>
                            </form>
                            <p class="tiny muted mt-1 mb-0">Jika Bakul tidak punya kemitraan lain, akunnya otomatis kembali menjadi Pembeli.</p>
                        </details>
                    @endif
                </div>
            </div>

            <div class="card mb-2">
                <div class="card__head"><h2>Perjanjian kemitraan</h2></div>
                <div class="card__body prose">
                    @if ($partnership->currentAgreement)
                        <div class="row mb-2">
                            <x-badge label="Versi {{ $partnership->currentAgreement->version }}" tone="brand" />
                            <x-badge :label="$partnership->currentAgreement->mitra_signed ? 'Mitra sudah setuju' : 'Mitra belum setuju'" :tone="$partnership->currentAgreement->mitra_signed ? 'success' : 'warning'" />
                            <x-badge :label="$partnership->currentAgreement->bakul_signed ? 'Bakul sudah setuju' : 'Bakul belum setuju'" :tone="$partnership->currentAgreement->bakul_signed ? 'success' : 'warning'" />
                        </div>
                        {!! html_clean($partnership->currentAgreement->content) !!}
                    @else
                        <p class="muted">Belum ada perjanjian.</p>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card__head"><h2>Riwayat distribusi</h2></div>
                <div class="card__body">
                    @forelse ($partnership->distributions as $distribution)
                        <div class="list-item mb-1">
                            <div class="grow">
                                <div class="small strong">{{ $distribution->product?->name }}</div>
                                <div class="tiny muted">{{ $distribution->quantity }} pcs · {{ rupiah($distribution->sell_price_snapshot) }}</div>
                            </div>
                            <span class="tiny muted">{{ tanggal_id($distribution->created_at) }}</span>
                        </div>
                    @empty
                        <p class="small muted mb-0">Belum ada distribusi stok.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <aside>
            <div class="card mb-2">
                <div class="card__head"><h2 style="font-size:1rem;">Etalase Bakul</h2></div>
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
                        <p class="small muted mb-0">Belum ada produk di etalase.</p>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card__head"><h2 style="font-size:1rem;">Tagihan setoran</h2></div>
                <div class="card__body">
                    @forelse ($partnership->settlements as $settlement)
                        <a class="list-item mb-1" href="{{ route('mitra.settlements.show', $settlement->id) }}">
                            <div class="grow">
                                <div class="small strong">{{ $settlement->settlement_number }}</div>
                                <div class="tiny muted">{{ rupiah($settlement->amount_due) }} · sisa {{ rupiah($settlement->remainingBalance()) }}</div>
                            </div>
                            <x-badge :label="$settlement->statusLabel()" :tone="$settlement->statusColor()" />
                        </a>
                    @empty
                        <p class="small muted mb-0">Belum ada tagihan.</p>
                    @endforelse
                </div>
            </div>
        </aside>
    </div>
@endsection
