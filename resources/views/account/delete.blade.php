@extends('layouts.account')

@section('title', 'Hapus Akun | SMEXPO')
@section('account_title', 'Hapus Akun')

@section('account_content')
    <div class="panel" style="border-color:#f5c2c4;">
        <div class="panel-head" style="background:#fdf3f3;">
            <h2 class="panel-title text-danger"><i class="fa-regular fa-trash-can me-2"></i>Hapus Akun</h2>
        </div>
        <div class="panel-body">
            <p style="font-size:13px;color:#3c4653;">
                Hai <strong>{{ $user->name }}</strong>, menghapus akun bersifat permanen dan tidak dapat dibatalkan.
                Data berikut akan ikut terhapus:
            </p>
            <ul style="font-size:12.5px;color:#5c6875;line-height:1.9;">
                <li>Profil, foto, dan kredensial login Anda.</li>
                <li>Riwayat pesanan, ulasan, wishlist, serta percakapan dengan penjual.</li>
                <li>Daftar alamat dan rekening bank tersimpan.</li>
                @if ($user->isSeller())
                    <li><strong>Toko "{{ $user->store?->name }}"</strong> beserta seluruh produknya.</li>
                @endif
            </ul>

            <div class="alert alert-warning">
                <i class="fa-solid fa-triangle-exclamation me-1"></i>
                Pastikan tidak ada pesanan aktif yang masih diproses sebelum menghapus akun.
            </div>

            <form method="POST" action="{{ route('account.destroy') }}" class="mt-3">
                @csrf
                @method('DELETE')

                <div class="mb-3" style="max-width:360px;">
                    <label class="form-label" for="password">Konfirmasi Password</label>
                    <input id="password" type="password" name="password"
                           class="form-control @error('password') is-invalid @enderror"
                           placeholder="Masukkan password Anda" required autocomplete="current-password">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <label class="d-flex gap-2 align-items-start mb-3" style="font-size:12px;color:#5c6875;max-width:520px;">
                    <input type="checkbox" name="confirm" value="1" class="form-check-input mt-0" required>
                    <span>Saya memahami bahwa penghapusan akun bersifat permanen dan seluruh data saya akan hilang.</span>
                </label>
                @error('confirm')<div class="text-danger small mb-2">{{ $message }}</div>@enderror

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-danger" onclick="return confirm('Hapus akun secara permanen?')">
                        Hapus Akun Saya
                    </button>
                    <a href="{{ route('account.dashboard') }}" class="btn btn-ghost">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
