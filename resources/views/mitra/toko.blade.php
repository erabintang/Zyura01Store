@extends('layouts.panel')

@section('title', 'Profil Toko Mitra')
@section('heading', 'Profil Usaha')

@section('content')
    <div class="grid-side">
        <div>
            <div class="card mb-2">
                <div class="card__head">
                    <h2>Informasi usaha</h2>
                    <span class="badge badge--{{ $umkm->status === 'active' ? 'success' : 'warning' }}">{{ $umkm->status === 'active' ? 'Terverifikasi' : 'Menunggu verifikasi' }}</span>
                </div>
                <div class="card__body">
                    <form method="POST" action="{{ route('mitra.shop.update') }}" enctype="multipart/form-data" data-async>
                        @csrf
                        @method('PUT')

                        <div class="form-grid">
                            <div class="field field--full">
                                <label for="name">Nama pemilik akun</label>
                                <input id="name" type="text" name="name" value="{{ old('name', $umkm->user->name ?? auth()->user()->name) }}" required>
                                <div class="field__hint">Nama penanggung jawab usaha.</div>
                            </div>
                            <div class="field field--full">
                                <label for="business_name">Nama usaha</label>
                                <input id="business_name" type="text" name="business_name" value="{{ old('business_name', $umkm->business_name) }}" required>
                                <div class="field__hint">Slug publik: /umkm/{{ $umkm->slug }}</div>
                            </div>
                            <div class="field">
                                <label for="phone">No. WhatsApp (wajib)</label>
                                <input id="phone" type="tel" name="phone" value="{{ old('phone', $umkm->phone) }}" required placeholder="0812xxxxxxx">
                                <div class="field__hint">Dipakai Admin & Bakul untuk verifikasi.</div>
                            </div>
                            <div class="field">
                                <label for="city">Kota/Kabupaten</label>
                                <input id="city" type="text" name="city" value="{{ old('city', $umkm->city) }}" required>
                            </div>
                            <div class="field">
                                <label for="province">Provinsi</label>
                                <input id="province" type="text" name="province" value="{{ old('province', $umkm->province) }}" required>
                            </div>
                            <div class="field">
                                <label for="postal_code">Kode pos</label>
                                <input id="postal_code" type="text" name="postal_code" value="{{ old('postal_code', $umkm->postal_code) }}" required>
                            </div>
                            <div class="field field--full">
                                <label for="address">Alamat usaha</label>
                                <input id="address" type="text" name="address" value="{{ old('address', $umkm->address) }}" required placeholder="Jl. Raya Brebes No. 10">
                            </div>
                            <div class="field field--full">
                                <label for="logo">Logo usaha</label>
                                <input id="logo" type="file" name="logo" accept="image/*">
                            </div>
                        </div>

                        <x-wysiwyg name="description" :value="$umkm->description" label="Deskripsi usaha (WYSIWYG)" hint="Tampil di halaman publik Mitra dan dipakai mesin rekomendasi." />

                        <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Simpan profil</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card__head"><h2>Rekening pembayaran</h2><span class="tiny muted">Dipakai otomatis di form konfirmasi Bakul</span></div>
                <div class="card__body">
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
                            <form method="POST" action="{{ route('mitra.banks.destroy', $bank->id) }}" data-async data-confirm="Hapus rekening ini?">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn--xs btn--ghost" type="submit">Hapus</button>
                            </form>
                        </div>
                    @empty
                        <p class="small muted">Belum ada rekening.</p>
                    @endforelse

                    <form method="POST" action="{{ route('mitra.banks.store') }}" class="form-grid mt-2" data-async>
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
                            <label class="check" style="margin-top:28px;">
                                <input type="checkbox" name="is_primary" value="1"> <span>Jadikan utama</span>
                            </label>
                        </div>
                        <div class="field field--full">
                            <button class="btn btn--sm" type="submit">Tambah rekening</button>
                        </div>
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
                <div class="card__head"><h2 style="font-size:1rem;">QRIS merchant</h2></div>
                <div class="card__body">
                    @if ($umkm->qris_image)
                        <img src="{{ asset('storage/' . $umkm->qris_image) }}" alt="QRIS toko" style="width:100%;max-width:220px;border-radius:10px;border:1px solid var(--line);">
                    @endif

                    <form method="POST" action="{{ route('mitra.shop.qris') }}" enctype="multipart/form-data" class="stack-sm mt-2" data-async>
                        @csrf
                        <div class="field mb-0">
                            <label for="qris_payload">Payload QRIS statis</label>
                            <textarea id="qris_payload" name="qris_payload" placeholder="00020101021126...">{{ $umkm->qris_payload }}</textarea>
                            <div class="field__hint">Tempel string QRIS dari bank/e-wallet merchant. Nominal otomatis disisipkan saat pembeli membuka halaman bayar.</div>
                        </div>
                        <div class="field mb-0">
                            <label for="qris_image">Atau unggah gambar QRIS</label>
                            <input id="qris_image" type="file" name="qris_image" accept="image/*">
                        </div>
                        <button class="btn btn--sm btn--cocoa" type="submit">Simpan QRIS</button>
                    </form>
                </div>
            </div>
        </aside>
    </div>
@endsection
