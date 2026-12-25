@extends('layouts.panel')

@section('title', 'Profil Toko Bakul')
@section('heading', 'Profil Toko')

@section('content')
    <div class="grid-side">
        <div>
            <div class="card mb-2">
                <div class="card__head">
                    <h2>Informasi toko</h2>
                    <span class="badge badge--{{ $bakul?->status === 'active' ? 'success' : 'warning' }}">{{ $bakul?->status === 'active' ? 'Terverifikasi' : 'Menunggu verifikasi' }}</span>
                </div>
                <div class="card__body">
                    <form method="POST" action="{{ route('bakul.shop.update') }}" enctype="multipart/form-data" data-async>
                        @csrf
                        @method('PUT')

                        <div class="form-grid">
                            <div class="field field--full">
                                <label for="name">Nama pemilik akun</label>
                                <input id="name" type="text" name="name" value="{{ old('name', $bakul?->user?->name ?? auth()->user()->name) }}" required>
                                <div class="field__hint">Nama penanggung jawab toko.</div>
                            </div>
                            <div class="field field--full">
                                <label for="store_name">Nama toko</label>
                                <input id="store_name" type="text" name="store_name" value="{{ old('store_name', $bakul?->store_name) }}" required>
                                <div class="field__hint">Slug publik: /toko/{{ $bakul?->slug }}</div>
                            </div>
                            <div class="field">
                                <label for="phone">No. WhatsApp (wajib)</label>
                                <input id="phone" type="tel" name="phone" value="{{ old('phone', $bakul?->phone) }}" required placeholder="0812xxxxxxx">
                                <div class="field__hint">Mitra memakai nomor ini untuk verifikasi kemitraan.</div>
                            </div>
                            <div class="field">
                                <label for="city">Kota/Kabupaten</label>
                                <input id="city" type="text" name="city" value="{{ old('city', $bakul?->city) }}" required>
                            </div>
                            <div class="field">
                                <label for="province">Provinsi</label>
                                <input id="province" type="text" name="province" value="{{ old('province', $bakul?->province) }}" required>
                            </div>
                            <div class="field">
                                <label for="logo">Logo toko</label>
                                <input id="logo" type="file" name="logo" accept="image/*">
                            </div>
                            <div class="field field--full">
                                <label for="address">Alamat toko</label>
                                <input id="address" type="text" name="address" value="{{ old('address', $bakul?->address) }}" required placeholder="Jl. Pasar Brebes No. 5">
                            </div>
                        </div>

                        <x-wysiwyg name="description" :value="$bakul?->description" label="Deskripsi toko (WYSIWYG)" />

                        <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Simpan profil</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card__head"><h2>Rekening penerima pembayaran</h2></div>
                <div class="card__body">
                    <p class="small muted">
                        Rekening di sini otomatis muncul di form konfirmasi pembayaran pembeli — tidak perlu mengirim ulang lewat chat.
                    </p>

                    @forelse ($banks as $bank)
                        <div class="list-item mb-1">
                            <i class="fa-solid fa-building-columns" style="color:var(--brand)"></i>
                            <div class="grow">
                                <div class="small strong">{{ $bank->bank_name }} · {{ $bank->account_number }}</div>
                                <div class="tiny muted">a.n. {{ $bank->account_holder }}</div>
                            </div>
                            @if ($bank->is_primary)
                                <x-badge label="Utama" tone="brand" />
                            @endif
                            <form method="POST" action="{{ route('bakul.banks.destroy', $bank->id) }}" data-async data-confirm="Hapus rekening ini?">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn--xs btn--ghost" type="submit">Hapus</button>
                            </form>
                        </div>
                    @empty
                        <p class="small muted">Belum ada rekening. Pembeli belum bisa transfer bank.</p>
                    @endforelse

                    <form method="POST" action="{{ route('bakul.banks.store') }}" class="form-grid mt-2" data-async>
                        @csrf
                        <div class="field">
                            <label for="bank_name">Bank</label>
                            <select id="bank_name" name="bank_name" required>
                                @foreach ($bankList as $bankName)
                                    <option value="{{ $bankName }}">{{ $bankName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="account_number">Nomor rekening</label>
                            <input id="account_number" type="text" name="account_number" required>
                        </div>
                        <div class="field">
                            <label for="account_holder">Atas nama</label>
                            <input id="account_holder" type="text" name="account_holder" required>
                        </div>
                        <div class="field">
                            <label class="check" style="margin-top:28px;"><input type="checkbox" name="is_primary" value="1"> <span>Utama</span></label>
                        </div>
                        <div class="field field--full">
                            <button class="btn btn--sm" type="submit">Tambah rekening</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card mt-2">
                <div class="card__head">
                    <h2>Barcode merchant (QRIS)</h2>
                    <span class="tiny muted">Tampil di halaman pembayaran pembeli</span>
                </div>
                <div class="card__body">
                    @if ($bakul?->qris_image)
                        <img src="{{ asset('storage/' . $bakul->qris_image) }}" alt="Barcode QRIS {{ $bakul->store_name }}"
                             style="width:180px;max-width:100%;border:1px solid var(--line);border-radius:10px;background:#fff;padding:6px;" class="mb-2">
                    @endif

                    <form method="POST" action="{{ route('bakul.shop.qris') }}" enctype="multipart/form-data" class="stack-sm" data-async>
                        @csrf
                        <div class="field mb-0">
                            <label for="qris_payload">Payload QRIS statis</label>
                            <textarea id="qris_payload" name="qris_payload" placeholder="00020101021126...">{{ old('qris_payload', $bakul?->qris_payload) }}</textarea>
                            <div class="field__hint">Tempel string QRIS dari bank/e-wallet merchant. Nominal pesanan otomatis disisipkan saat pembeli membuka halaman bayar.</div>
                        </div>
                        <div class="field mb-0">
                            <label for="qris_image">Foto barcode merchant</label>
                            <input id="qris_image" type="file" name="qris_image" accept="image/*">
                            <div class="field__hint">JPG/PNG maksimal 2 MB. Foto barcode yang dipakai pembeli saat memilih QRIS.</div>
                        </div>
                        <button class="btn btn--sm btn--cocoa" type="submit">Simpan QRIS</button>
                    </form>
                </div>
            </div>

            <div class="card mt-2">
                <div class="card__head"><h2>Ubah password</h2></div>
                <div class="card__body">
                    <form method="POST" action="{{ route('account.password') }}" data-async>
                        @csrf
                        @method('PUT')
                        <div class="form-grid">
                            <div class="field field--full">
                                <label for="current_password">Password sekarang</label>
                                <input id="current_password" type="password" name="current_password" required autocomplete="current-password">
                            </div>
                            <div class="field">
                                <label for="password">Password baru</label>
                                <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password">
                            </div>
                            <div class="field">
                                <label for="password_confirmation">Ulangi password baru</label>
                                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
                            </div>
                        </div>
                        <button class="btn btn--cocoa" type="submit"><i class="fa-solid fa-key"></i> Ubah password</button>
                    </form>
                </div>
            </div>
        </div>

        <aside>
            <div class="card">
                <div class="card__body small muted">
                    <h3 style="font-size:1rem;">Toko publik</h3>
                    <p>Pembeli melihat nama toko, kota, dan produk yang kamu tampilkan.</p>
                    <a href="{{ route('storefront.bakul', $bakul?->slug) }}" class="btn btn--sm btn--outline" target="_blank" rel="noopener">Lihat toko publik</a>
                </div>
            </div>
        </aside>
    </div>
@endsection
