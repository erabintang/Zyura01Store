@extends('layouts.panel')

@section('title', $product->exists ? 'Edit Produk' : 'Produk Baru')
@section('heading', $product->exists ? 'Edit Produk' : 'Tambah Produk')

@section('content')
    @php($isEdit = $product->exists)

    <div class="grid-side">
        <div>
            <div class="card mb-2">
                <div class="card__head">
                    <h2>{{ $isEdit ? $product->name : 'Informasi produk' }}</h2>
                    @if ($isEdit)
                        <a href="{{ route('catalog.show', $product->slug) }}" class="btn btn--xs btn--outline" target="_blank" rel="noopener">Lihat di katalog</a>
                    @endif
                </div>
                <div class="card__body">
                    <form method="POST" enctype="multipart/form-data" data-async
                          action="{{ $isEdit ? route('mitra.products.update', $product->slug) : route('mitra.products.store') }}">
                        @csrf
                        @if ($isEdit) @method('PUT') @endif

                        <div class="form-grid">
                            <div class="field field--full">
                                <label for="name">Nama produk <span style="color:var(--red)">*</span></label>
                                <input id="name" type="text" name="name" value="{{ old('name', $product->name) }}" required maxlength="150">
                            </div>

                            <div class="field">
                                <label for="category_id">Kategori <span style="color:var(--red)">*</span></label>
                                <select id="category_id" name="category_id" required>
                                    <option value="">Pilih kategori</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="field">
                                <label for="tags">Tag (pisahkan koma)</label>
                                <input id="tags" type="text" name="tags" value="{{ old('tags', implode(', ', $product->tagsArray())) }}" placeholder="keripik, pedas, renyah">
                            </div>

                            <div class="field">
                                <label for="base_price">Harga dasar / modal <span style="color:var(--red)">*</span></label>
                                <input id="base_price" type="number" name="base_price" min="1" step="100" value="{{ old('base_price', (int) $product->base_price) }}" required>
                                <div class="field__hint">Hanya dilihat Mitra; tidak pernah tampil ke pembeli.</div>
                            </div>

                            <div class="field">
                                <label for="stock_mitra">Stok sumber (Mitra)</label>
                                <input id="stock_mitra" type="number" name="stock_mitra" min="0" value="{{ old('stock_mitra', $product->stock_mitra) }}" required>
                            </div>

                            <div class="field">
                                <label for="weight">Berat (gram)</label>
                                <input id="weight" type="number" name="weight" min="1" value="{{ old('weight', $product->weight) }}" required>
                            </div>

                            <div class="field">
                                <label for="min_order">Minimal order</label>
                                <input id="min_order" type="number" name="min_order" min="1" value="{{ old('min_order', $product->min_order) }}" required>
                            </div>

                            <div class="field field--full">
                                <label for="short_description">Deskripsi singkat</label>
                                <input id="short_description" type="text" name="short_description" maxlength="300" value="{{ old('short_description', $product->short_description) }}">
                            </div>
                        </div>

                        <x-wysiwyg name="description" :value="$product->description" label="Deskripsi lengkap (WYSIWYG)" />

                        <div class="field">
                            <label for="images">Foto produk</label>
                            <input id="images" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple
                                   data-chunk-upload
                                   data-upload-purpose="image"
                                   data-upload-name="uploaded_images[]"
                                   data-upload-max-kb="5120"
                                   data-upload-max-files="8">
                            <div class="field__hint">
                                Bisa unggah beberapa foto sekaligus (maks. 8 foto, 5 MB per foto).
                                Foto diunggah per potongan kecil (512 KB) supaya ringan. Foto pertama menjadi utama.
                            </div>
                            <div data-upload-status></div>
                        </div>

                        <div class="row mb-2">
                            <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> <span>Tampilkan di katalog</span></label>
                            <label class="check"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured))> <span>Produk unggulan</span></label>
                        </div>

                        <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Simpan produk</button>
                    </form>
                </div>
            </div>

            @if ($isEdit && $product->images->isNotEmpty())
                <div class="card">
                    <div class="card__head"><h2>Gambar tersimpan</h2></div>
                    <div class="card__body row">
                        @foreach ($product->images as $image)
                            <div style="position:relative;">
                                <img src="{{ asset('storage/' . $image->path) }}" alt="Gambar {{ $loop->iteration }}" style="width:92px;height:92px;object-fit:cover;border-radius:10px;border:1px solid var(--line);">
                                <form method="POST" action="{{ route('mitra.products.images.destroy', [$product->slug, $image->id]) }}" data-async
                                      style="position:absolute;top:4px;right:4px;" data-confirm="Hapus gambar ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn--xs btn--danger" type="submit" aria-label="Hapus gambar">×</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <aside>
            <div class="card mb-2">
                <div class="card__head"><h2 style="font-size:1rem;">Opsi harga Bakul</h2></div>
                <div class="card__body">
                    @if (! $isEdit)
                        <p class="small muted mb-0">Simpan produk dulu, lalu tambahkan opsi harga yang boleh dipilih Bakul.</p>
                    @else
                        @forelse ($product->priceOptions as $option)
                            <div class="list-item mb-1">
                                <div class="grow">
                                    <div class="small strong">{{ $option->label }}</div>
                                    <div class="tiny muted">{{ rupiah($option->sell_price) }} · margin {{ $option->margin_percent }}%</div>
                                </div>
                                <div class="row" style="gap:4px;">
                                    <x-badge :label="$option->is_active ? 'Aktif' : 'Nonaktif'" :tone="$option->is_active ? 'success' : 'muted'" />
                                    <form method="POST" action="{{ route('mitra.price-options.destroy', $option->id) }}" data-async>
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn--xs btn--ghost" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="small muted">Belum ada opsi harga. Bakul belum bisa berjualan produk ini.</p>
                        @endforelse

                        <form method="POST" action="{{ route('mitra.price-options.store', $product->slug) }}" class="stack-sm mt-2" data-async>
                            @csrf
                            <div class="field mb-0">
                                <label for="label">Label opsi</label>
                                <input id="label" type="text" name="label" placeholder="Harga Reseller" required>
                            </div>
                            <div class="field mb-0">
                                <label for="sell_price">Harga jual</label>
                                <input id="sell_price" type="number" name="sell_price" min="{{ (int) $product->base_price }}" step="100" required>
                                <div class="field__hint">Minimal {{ rupiah($product->base_price) }} (harga dasar).</div>
                            </div>
                            <div class="field mb-0">
                                <label for="valid_until">Berlaku sampai (opsional)</label>
                                <input id="valid_until" type="date" name="valid_until">
                            </div>
                            <button class="btn btn--sm btn--cocoa" type="submit"><i class="fa-solid fa-plus"></i> Tambah opsi</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card__body">
                    <h3 style="font-size:1rem;">Tips katalog</h3>
                    <p class="tiny muted mb-0">
                        Isi kategori dan tag dengan lengkap — keduanya dipakai mesin rekomendasi TF-IDF/Cosine
                        agar produk muncul pada pencarian yang relevan.
                    </p>
                </div>
            </div>
        </aside>
    </div>
@endsection
