@extends('layouts.panel')

@section('title', 'Kelola Kategori | Admin SMEXPO')
@section('panel_title', 'Kelola Kategori')
@section('panel_sidebar')
    @include('partials.admin-sidebar')
@endsection

@section('panel_content')
    <div class="panel mb-3">
        <div class="panel-head">
            <h2 class="panel-title"><i class="fa-solid fa-plus me-2 text-warning"></i>Tambah Kategori</h2>
        </div>
        <div class="panel-body">
            <form method="POST" action="{{ route('admin.categories.store') }}" class="row g-2">
                @csrf
                <div class="col-md-3">
                    <input type="text" name="name" value="{{ old('name') }}" class="form-control form-control-sm @error('name') is-invalid @enderror" placeholder="Nama kategori" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <select name="parent_id" class="form-select form-select-sm">
                        <option value="">— Kategori induk —</option>
                        @foreach ($parents as $parent)
                            <option value="{{ $parent->id }}" @selected((int) old('parent_id') === $parent->id)>{{ $parent->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="text" name="icon" value="{{ old('icon', 'fa-tag') }}" class="form-control form-control-sm" placeholder="Ikon fa-…">
                </div>
                <div class="col-md-2">
                    <input type="number" name="sort_order" value="{{ old('sort_order', 0) }}" class="form-control form-control-sm" placeholder="Urutan" min="0">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-sm btn-brand w-100"><i class="fa-solid fa-plus me-1"></i>Tambah</button>
                </div>
            </form>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title"><i class="fa-solid fa-tags me-2 text-warning"></i>Semua Kategori</h2>
        </div>
        <div class="panel-body">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr><th>Nama</th><th>Induk</th><th>Produk</th><th>Urutan</th><th>Aktif</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($categories as $category)
                            <tr>
                                <td>
                                    <form id="cat-{{ $category->id }}" method="POST" action="{{ route('admin.categories.update', $category) }}" hidden>
                                        @csrf @method('PUT')
                                    </form>
                                    <input type="text" form="cat-{{ $category->id }}" name="name" value="{{ $category->name }}" class="form-control form-control-sm" required>
                                </td>
                                <td style="font-size:12.5px;">{{ $category->parent?->name ?? '—' }}</td>
                                <td>{{ $category->products_count }}</td>
                                <td><input type="number" form="cat-{{ $category->id }}" name="sort_order" value="{{ $category->sort_order }}" class="form-control form-control-sm" style="width:80px;" min="0"></td>
                                <td>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" form="cat-{{ $category->id }}" name="is_active" value="1" @checked($category->is_active)>
                                    </div>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="submit" form="cat-{{ $category->id }}" class="btn btn-sm btn-outline-primary" title="Simpan"><i class="fa-solid fa-floppy-disk"></i></button>
                                    @if ($category->products_count === 0 && $category->children->isEmpty())
                                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="d-inline" data-confirm="Hapus kategori {{ $category->name }}?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger"><i class="fa-regular fa-trash-can"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada kategori.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
