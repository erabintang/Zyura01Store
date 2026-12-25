@extends('layouts.panel')

@section('title', $user->exists ? 'Edit Akun' : 'Akun Baru')
@section('heading', $user->exists ? 'Edit Akun' : 'Buat Akun')

@section('content')
    @php($isEdit = $user->exists)

    <div class="grid-side">
        <div class="card">
            <div class="card__head"><h2>{{ $isEdit ? $user->name : 'Data akun' }}</h2></div>
            <div class="card__body">
                <form method="POST" data-async action="{{ $isEdit ? route('admin.users.update', $user) : route('admin.users.store') }}">
                    @csrf
                    @if ($isEdit) @method('PUT') @endif

                    <div class="form-grid">
                        <div class="field">
                            <label for="name">Nama</label>
                            <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required>
                        </div>
                        <div class="field">
                            <label for="email">Email</label>
                            <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required>
                        </div>
                        <div class="field">
                            <label for="phone">No. HP</label>
                            <input id="phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}">
                        </div>
                        <div class="field">
                            <label for="role">Peran</label>
                            <select id="role" name="role" required>
                                @foreach ($roles as $value => $label)
                                    <option value="{{ $value }}" @selected(old('role', $user->role) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        @unless ($isEdit)
                            <div class="field">
                                <label for="password">Password awal</label>
                                <input id="password" type="text" name="password" value="{{ Str::random(10) }}" required minlength="8">
                                <div class="field__hint">Sampaikan ke pemilik akun; mereka bisa menggantinya di Profil.</div>
                            </div>
                            <div class="field">
                                <label for="business_name">Nama usaha (jika Mitra)</label>
                                <input id="business_name" type="text" name="business_name" value="{{ old('business_name') }}">
                            </div>
                            <div class="field">
                                <label for="store_name">Nama toko (jika Bakul)</label>
                                <input id="store_name" type="text" name="store_name" value="{{ old('store_name') }}">
                            </div>
                            <div class="field">
                                <label for="city">Kota</label>
                                <input id="city" type="text" name="city" value="{{ old('city', 'Kabupaten Brebes') }}">
                            </div>
                        @endunless
                    </div>

                    <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Simpan akun</button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn--outline">Kembali</a>
                </form>
            </div>
        </div>

        <aside>
            <div class="card">
                <div class="card__body small muted">
                    <h3 style="font-size:1rem;">Catatan</h3>
                    <p>Akun Mitra otomatis mendapat profil usaha; akun Bakul otomatis mendapat profil toko.</p>
                    <p class="mb-0">Email kredensial dikirim otomatis ke alamat yang diisi.</p>
                </div>
            </div>
        </aside>
    </div>
@endsection
