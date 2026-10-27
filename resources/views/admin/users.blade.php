@extends('layouts.panel')

@section('title', 'Kelola Pengguna | Admin SMEXPO')
@section('panel_title', 'Kelola Pengguna')
@section('panel_sidebar')
    @include('partials.admin-sidebar')
@endsection

@section('panel_content')
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title"><i class="fa-solid fa-users me-2 text-warning"></i>Pengguna</h2>
            <a href="{{ route('admin.users.create') }}" class="btn btn-sm btn-brand"><i class="fa-solid fa-plus me-1"></i>Buat Akun</a>
        </div>
        <div class="panel-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-6">
                    <input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Cari nama atau email…">
                </div>
                <div class="col-md-4">
                    <select name="role" class="form-select form-select-sm">
                        <option value="">Semua peran</option>
                        @foreach (['customer' => 'Pembeli', 'seller' => 'Penjual', 'admin' => 'Admin'] as $key => $label)
                            <option value="{{ $key }}" @selected($role === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-sm btn-outline-secondary w-100"><i class="fa-solid fa-magnifying-glass me-1"></i>Cari</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr><th>Nama</th><th>Email</th><th>Peran</th><th>Pesanan</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $u)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $u->avatarUrl() }}" alt="" style="width:30px;height:30px;border-radius:50%;">
                                        <div>
                                            <strong class="d-block" style="font-size:13px;">{{ $u->name }}</strong>
                                            @if ($u->store)<small class="text-muted"><i class="fa-solid fa-store me-1"></i>{{ $u->store->name }}</small>@endif
                                        </div>
                                    </div>
                                </td>
                                <td style="font-size:12.5px;">{{ $u->email }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.users.role', $u) }}" class="d-flex gap-1">
                                        @csrf @method('PATCH')
                                        <select name="role" class="form-select form-select-sm" style="width:auto;">
                                            @foreach (['customer' => 'Pembeli', 'seller' => 'Penjual', 'admin' => 'Admin'] as $key => $label)
                                                <option value="{{ $key }}" @selected($u->role === $key)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <button class="btn btn-sm btn-outline-primary" title="Simpan peran"><i class="fa-solid fa-check"></i></button>
                                    </form>
                                </td>
                                <td>{{ $u->orders_count }}</td>
                                <td class="text-end">
                                    @if ($u->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="d-inline" data-confirm="Hapus akun {{ $u->name }}?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger"><i class="fa-regular fa-trash-can"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada pengguna ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $users->links() }}</div>
        </div>
    </div>
@endsection
