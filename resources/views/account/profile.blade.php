@extends('layouts.account')

@section('title', 'Profil Saya | SMEXPO')
@section('account_title', 'Profil saya')

@section('account_content')
    <div class="panel mb-3">
        <div class="panel-head">
            <h2 class="panel-title">Profil Saya</h2>
            <span class="text-muted-sm">Diperbarui {{ tanggal_id($user->updated_at) }}</span>
        </div>
        <div class="panel-body">
            <form method="POST" action="{{ route('account.profile.update') }}" enctype="multipart/form-data" novalidate>
                @csrf

                {{-- Avatar --}}
                <div class="avatar-upload mb-4">
                    <img src="{{ $user->avatarUrl() }}" alt="Foto profil {{ $user->name }}" id="avatar-preview">
                    <div class="flex-grow-1">
                        <label class="form-label mb-1" for="avatar">Foto Profil</label>
                        <input id="avatar" type="file" name="avatar" accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                               class="form-control form-control-sm @error('avatar') is-invalid @enderror" data-avatar-input>
                        @error('avatar')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        <div class="hint mt-1">
                            Format JPG/JPEG/PNG · maksimal {{ $avatarRules['max_kb'] }} KB (1 MB) ·
                            dimensi maksimal {{ $avatarRules['max_width'] }}×{{ $avatarRules['max_height'] }} piksel.
                        </div>
                    </div>
                    @if ($user->avatar)
                        <button type="submit" form="delete-avatar" class="btn btn-ghost btn-sm text-danger align-self-start">
                            <i class="fa-regular fa-trash-can"></i>
                        </button>
                    @endif
                </div>

                <div class="row g-2">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label" for="name">Nama Lengkap</label>
                            <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}"
                                   class="form-control @error('name') is-invalid @enderror" required maxlength="100">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label" for="email">Email</label>
                            <input id="email" type="email" value="{{ $user->email }}" class="form-control" readonly disabled
                                   style="background:#f8f9fa;cursor:not-allowed;">
                            <div class="form-text">Email tidak dapat diubah karena terhubung dengan akun Anda.</div>
                        </div>
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label" for="phone">Nomor Telepon</label>
                            <input id="phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   placeholder="08xxxxxxxxxx" inputmode="numeric">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label" for="birth_date">Tanggal Lahir</label>
                            <input id="birth_date" type="date" name="birth_date"
                                   value="{{ old('birth_date', $user->birth_date?->format('Y-m-d')) }}"
                                   class="form-control @error('birth_date') is-invalid @enderror"
                                   max="{{ now()->subDay()->format('Y-m-d') }}">
                            @error('birth_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label d-block">Jenis Kelamin</label>
                    <div class="d-flex gap-3">
                        <label class="d-flex align-items-center gap-2" style="font-size:12.5px;">
                            <input type="radio" name="gender" value="male" class="form-check-input mt-0"
                                   @checked(old('gender', $user->gender) === 'male')>
                            Laki-laki
                        </label>
                        <label class="d-flex align-items-center gap-2" style="font-size:12.5px;">
                            <input type="radio" name="gender" value="female" class="form-check-input mt-0"
                                   @checked(old('gender', $user->gender) === 'female')>
                            Perempuan
                        </label>
                    </div>
                    @error('gender')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-brand px-4">Simpan Perubahan</button>
                    <a href="{{ route('account.dashboard') }}" class="btn btn-ghost">Batal</a>
                </div>
            </form>

            @if ($user->avatar)
                <form method="POST" action="{{ route('account.profile.avatar.destroy') }}" id="delete-avatar" class="d-none">
                    @csrf
                    @method('DELETE')
                </form>
            @endif
        </div>
    </div>

    <div class="panel">
        <div class="panel-body d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <strong style="font-size:13px;">Keamanan akun</strong>
                <div class="text-muted-sm">Ganti password secara berkala untuk menjaga akun Anda.</div>
            </div>
            <a href="{{ route('account.password.edit') }}" class="btn btn-ghost btn-sm">
                <i class="fa-solid fa-lock me-1"></i> Ubah password
            </a>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var input = document.querySelector('[data-avatar-input]');
            var preview = document.getElementById('avatar-preview');
            if (!input || !preview) return;
            input.addEventListener('change', function () {
                var file = input.files && input.files[0];
                if (!file) return;
                preview.src = URL.createObjectURL(file);
            });
        })();
    </script>
@endpush
