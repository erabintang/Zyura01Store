@extends('layouts.panel')

@section('title', 'Profil Akun')
@section('heading', 'Profil Akun')

@section('content')
    <div class="grid-side">
        <div>
            <div class="card mb-2">
                <div class="card__head">
                    <h2>Data profil</h2>
                    <span class="badge badge--brand"><i class="fa-solid fa-envelope"></i> Setiap perubahan dikirim ke email</span>
                </div>
                <div class="card__body">
                    <form method="POST" action="{{ route('buyer.profile.update') }}" enctype="multipart/form-data" data-async>
                        @csrf
                        @method('PUT')

                        <div class="row mb-2">
                            @if ($user->avatar)
                                <img class="avatar" style="width:58px;height:58px;" src="{{ asset('storage/' . $user->avatar) }}" alt="{{ $user->name }}">
                            @else
                                <span class="avatar" style="width:58px;height:58px;font-size:18px;">{{ initials($user->name) }}</span>
                            @endif
                            <div class="grow">
                                <label for="avatar">Foto profil</label>
                                <input id="avatar" type="file" name="avatar" accept="image/*">
                                <div class="field__hint">JPG/PNG/WebP maks. 2 MB.</div>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="field">
                                <label for="name">Nama lengkap</label>
                                <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required>
                            </div>
                            <div class="field">
                                <label for="email">Email (tidak dapat diubah)</label>
                                <input id="email" type="email" value="{{ $user->email }}" readonly>
                            </div>
                            <div class="field">
                                <label for="phone">No. WhatsApp (wajib)</label>
                                <input id="phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" required placeholder="0812xxxxxxx">
                                <div class="field__hint">Dipakai kurir, Bakul, dan notifikasi pesanan.</div>
                            </div>
                            <div class="field">
                                <label for="gender">Jenis kelamin</label>
                                <select id="gender" name="gender">
                                    <option value="">Tidak diisi</option>
                                    <option value="male" @selected($user->gender === 'male')>Laki-laki</option>
                                    <option value="female" @selected($user->gender === 'female')>Perempuan</option>
                                    <option value="other" @selected($user->gender === 'other')>Lainnya</option>
                                </select>
                            </div>
                            <div class="field">
                                <label for="birth_date">Tanggal lahir</label>
                                <input id="birth_date" type="date" name="birth_date" value="{{ $user->birth_date?->format('Y-m-d') }}">
                            </div>
                            <div class="field">
                                <label>Peran akun</label>
                                <input type="text" value="{{ $user->roleLabel() }}" readonly>
                            </div>
                        </div>

                        <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Simpan profil</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card__head"><h2>Ubah password</h2></div>
                <div class="card__body">
                    <form method="POST" action="{{ route('buyer.profile.password') }}" data-async>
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
                        <p class="tiny muted mt-1 mb-0">Notifikasi keamanan akan dikirim ke {{ mask_email($user->email) }}.</p>
                    </form>
                </div>
            </div>
        </div>

        <aside>
            <div class="card">
                <div class="card__body">
                    <h3 style="font-size:1rem;">Email notifikasi</h3>
                    <p class="small muted">
                        Semua perubahan berikut dikirim otomatis ke email kamu:
                    </p>
                    <div class="stack-sm small muted">
                        <div><i class="fa-solid fa-check" style="color:var(--green)"></i> Perubahan profil</div>
                        <div><i class="fa-solid fa-check" style="color:var(--green)"></i> Password diubah</div>
                        <div><i class="fa-solid fa-check" style="color:var(--green)"></i> Pesanan dibuat & status berubah</div>
                        <div><i class="fa-solid fa-check" style="color:var(--green)"></i> Paket dikirim & diterima</div>
                        <div><i class="fa-solid fa-check" style="color:var(--green)"></i> Bukti bayar diverifikasi/ditolak</div>
                    </div>
                </div>
            </div>
        </aside>
    </div>
@endsection
