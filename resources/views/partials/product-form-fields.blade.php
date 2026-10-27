@php
    $p = $product;
    $showStoreSelect = $showStoreSelect ?? false;
@endphp

<div class="row g-2">
    @if ($showStoreSelect)
        <div class="col-md-6 mb-3">
            <label class="form-label" for="store_id">Toko</label>
            <select id="store_id" name="store_id" class="form-select @error('store_id') is-invalid @enderror" {{ $p ? 'disabled' : 'required' }}>
                @if ($p)<option value="{{ $p->store_id }}">{{ $p->store?->name }}</option>@endif
                @foreach ($stores as $store)
                    <option value="{{ $store->id }}" @selected((int) old('store_id', $p?->store_id) === $store->id)>{{ $store->name }} — {{ $store->location() }}</option>
                @endforeach
            </select>
            @error('store_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    @endif

    <div class="col-md-6 mb-3">
        <label class="form-label" for="category_id">Kategori</label>
        <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
            <option value="">— Pilih kategori —</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((int) old('category_id', $p?->category_id) === $category->id)>
                    {{ $category->parent ? $category->parent->name.' — ' : '' }}{{ $category->name }}
                </option>
            @endforeach
        </select>
        @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="{{ $showStoreSelect ? 'col-12' : 'col-md-6' }} mb-3">
        <label class="form-label" for="name">Nama Produk</label>
        <input id="name" type="text" name="name" value="{{ old('name', $p?->name) }}" class="form-control @error('name') is-invalid @enderror" required maxlength="120">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12 mb-3">
        <label class="form-label" for="description">Deskripsi</label>
        <textarea id="description" name="description" rows="4" class="form-control @error('description') is-invalid @enderror" required maxlength="2000">{{ old('description', $p?->description) }}</textarea>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3 mb-3">
        <label class="form-label" for="price">Harga (Rp)</label>
        <input id="price" type="number" name="price" value="{{ old('price', $p?->price) }}" class="form-control @error('price') is-invalid @enderror" required min="0">
        @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label" for="discount_price">Harga Diskon (opsional)</label>
        <input id="discount_price" type="number" name="discount_price" value="{{ old('discount_price', $p?->discount_price) }}" class="form-control @error('discount_price') is-invalid @enderror" min="0">
        @error('discount_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-2 mb-3">
        <label class="form-label" for="stock">Stok</label>
        <input id="stock" type="number" name="stock" value="{{ old('stock', $p?->stock ?? 1) }}" class="form-control @error('stock') is-invalid @enderror" required min="0">
        @error('stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-2 mb-3">
        <label class="form-label" for="weight">Berat (gram)</label>
        <input id="weight" type="number" name="weight" value="{{ old('weight', $p?->weight ?? 100) }}" class="form-control @error('weight') is-invalid @enderror" required min="0">
        @error('weight')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-2 mb-3">
        <label class="form-label" for="min_order">Min. Order</label>
        <input id="min_order" type="number" name="min_order" value="{{ old('min_order', $p?->min_order ?? 1) }}" class="form-control @error('min_order') is-invalid @enderror" required min="1">
        @error('min_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3 mb-3">
        <label class="form-label" for="condition">Kondisi</label>
        <select id="condition" name="condition" class="form-select @error('condition') is-invalid @enderror">
            <option value="baru" @selected(old('condition', $p?->condition) === 'baru')>Baru</option>
            <option value="bekas" @selected(old('condition', $p?->condition) === 'bekas')>Bekas</option>
        </select>
        @error('condition')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12 mb-3">
        <label class="form-label d-block">Penanda</label>
        @foreach (['is_featured' => 'Unggulan (Paling Laris)', 'is_new' => 'Baru', 'is_hamper' => 'Hampers'] as $flag => $label)
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" name="{{ $flag }}" value="1" id="{{ $flag }}" @checked(old($flag, $p?->{$flag}))>
                <label class="form-check-label" for="{{ $flag }}">{{ $label }}</label>
            </div>
        @endforeach
    </div>

    <div class="col-12 mb-3">
        <label class="form-label" for="images">Foto Produk (bisa lebih dari satu, JPG/PNG/WEBP maks 2 MB)</label>
        <input id="images" type="file" name="images[]" accept=".jpg,.jpeg,.png,.webp,image/*" multiple class="form-control @error('images.*') is-invalid @enderror">
        @error('images.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror

        @if ($p && $p->images->isNotEmpty())
            <div class="d-flex flex-wrap gap-2 mt-2">
                @foreach ($p->images as $image)
                    <div class="position-relative" id="img-{{ $image->id }}" style="width:82px;">
                        <img src="{{ asset($image->path) }}" alt="" class="rounded border" style="width:82px;height:82px;object-fit:cover;">
                        @if (! empty($imageDeleteRoute))
                            <form method="POST" action="{{ $imageDeleteRoute($image) }}" class="position-absolute top-0 end-0 m-1" data-confirm="Hapus gambar ini?">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm rounded-circle p-0 d-flex align-items-center justify-content-center" style="width:20px;height:20px;font-size:10px;"><i class="fa-solid fa-xmark"></i></button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
