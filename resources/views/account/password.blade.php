@extends('layouts.account')

@section('title', 'Ubah Password | SMEXPO')
@section('account_title', 'Ubah password')

@section('account_content')
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title">Ubah Password</h2>
            <span class="text-muted-sm">Keamanan akun</span>
        </div>
        <div class="panel-body">
            <form method="POST" action="{{ route('account.password.update') }}" novalidate>
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label" for="current_password">Password Saat Ini</label>
                    <input id="current_password" type="password" name="current_password"
                           class="form-control @error('current_password') is-invalid @enderror"
                           placeholder="Masukkan password saat ini" required autocomplete="current-password">
                    @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label" for="password">Password Baru</label>
                    <input id="password" type="password" name="password"
                           class="form-control @error('password') is-invalid @enderror"
                           placeholder="Minimal 8 karakter, kombinasi huruf & angka" required autocomplete="new-password">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Gunakan minimal 8 karakter dengan huruf dan angka.</div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="password_confirmation">Konfirmasi Password Baru</label>
                    <input id="password_confirmation" type="password" name="password_confirmation"
                           class="form-control" placeholder="Ulangi password baru" required autocomplete="new-password">
                </div>

                <div class="alert alert-info">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    Setelah password diubah, gunakan password baru pada login berikutnya.
                </div>

                <button type="submit" class="btn btn-brand px-4">Simpan Password</button>
            </form>
        </div>
    </div>
@endsection
