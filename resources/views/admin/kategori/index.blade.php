@extends('layouts.panel')

@section('title', 'Kategori Produk')
@section('heading', 'Kategori Produk')

@section('content')
    <div class="grid-side">
        <div>
            <div class="card mb-2">
                <div class="card__body">
                    <x-filter-bar
                        :action="route('admin.categories.index')"
                        search-placeholder="Nama kategori…"
                        :fields="[['name' => 'status', 'label' => 'Status', 'options' => ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']]]"
                    />
                </div>
            </div>

            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Kategori</th><th>Slug</th><th>Induk</th><th class="num">Produk</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <td class="strong"><i class="fa-solid {{ $category->icon ?: 'fa-tag' }}" style="color:var(--brand)"></i> {{ $category->name }}</td>
                                <td class="tiny">{{ $category->slug }}</td>
                                <td class="tiny">{{ $category->parent?->name ?? '-' }}</td>
                                <td class="num">{{ $category->products_count }}</td>
                                <td><x-badge :label="$category->is_active ? 'Aktif' : 'Nonaktif'" :tone="$category->is_active ? 'success' : 'muted'" /></td>
                                <td class="right">
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category->slug) }}" data-async data-confirm="Hapus kategori ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn--xs btn--ghost" type="submit">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $categories->links() }}
        </div>

        <aside class="card">
            <div class="card__head"><h2 style="font-size:1rem;">Tambah kategori</h2></div>
            <div class="card__body">
                <form method="POST" action="{{ route('admin.categories.store') }}" class="stack-sm" data-async>
                    @csrf
                    <div class="field mb-0"><label for="name">Nama</label><input id="name" type="text" name="name" required maxlength="80"></div>
                    <div class="field mb-0">
                        <label for="parent_id">Kategori induk</label>
                        <select id="parent_id" name="parent_id">
                            <option value="">— Kategori utama —</option>
                            @foreach ($parents as $parent)
                                <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field mb-0"><label for="icon">Ikon FontAwesome</label><input id="icon" type="text" name="icon" placeholder="fa-bowl-food"></div>
                    <div class="field mb-0"><label for="color">Warna</label><input id="color" type="text" name="color" placeholder="#F7941D"></div>
                    <div class="field mb-0"><label for="sort_order">Urutan</label><input id="sort_order" type="number" name="sort_order" min="0" value="0"></div>
                    <button class="btn btn--sm" type="submit">Simpan kategori</button>
                </form>
            </div>
        </aside>
    </div>
@endsection
