@extends('layouts.panel')

@section('title', 'Kelola Toko | Admin SMEXPO')
@section('panel_title', 'Kelola Toko')
@section('panel_sidebar')
    @include('partials.admin-sidebar')
@endsection

@section('panel_content')
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title"><i class="fa-solid fa-store me-2 text-warning"></i>Toko</h2>
        </div>
        <div class="panel-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-5">
                    <input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Cari nama toko…">
                </div>
                <div class="col-md-4">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">Semua status</option>
                        @foreach (['pending' => 'Menunggu', 'active' => 'Aktif', 'suspended' => 'Ditangguhkan'] as $key => $label)
                            <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-sm btn-outline-secondary w-100"><i class="fa-solid fa-filter me-1"></i>Terapkan</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr><th>Toko</th><th>Pemilik</th><th>Lokasi</th><th>Produk</th><th>Status</th><th>Official</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($stores as $store)
                            <tr>
                                <td><a href="{{ route('stores.show', $store) }}" class="link-all">{{ $store->name }}</a></td>
                                <td style="font-size:12.5px;">{{ $store->user?->name ?? '-' }}</td>
                                <td style="font-size:12.5px;">{{ $store->location() }}</td>
                                <td>{{ $store->products_count }}</td>
                                <td>
                                    <span class="badge bg-{{ ['pending' => 'warning', 'active' => 'success', 'suspended' => 'danger'][$store->status] ?? 'secondary' }}">
                                        {{ ['pending' => 'Menunggu', 'active' => 'Aktif', 'suspended' => 'Ditangguhkan'][$store->status] ?? $store->status }}
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.stores.official', $store) }}">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm {{ $store->is_official ? 'btn-warning' : 'btn-outline-secondary' }}" title="Toggle official store">
                                            <i class="fa-solid fa-crown"></i>
                                        </button>
                                    </form>
                                </td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('admin.stores.status', $store) }}" class="d-flex gap-1 justify-content-end">
                                        @csrf @method('PATCH')
                                        <select name="status" class="form-select form-select-sm" style="width:auto;">
                                            @foreach (['pending' => 'Menunggu', 'active' => 'Aktif', 'suspended' => 'Tangguhkan'] as $key => $label)
                                                <option value="{{ $key }}" @selected($store->status === $key)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <button class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-check"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada toko.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $stores->links() }}</div>
        </div>
    </div>
@endsection
