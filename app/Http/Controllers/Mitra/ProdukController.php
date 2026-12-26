<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\StockMovement;
use App\Services\ChunkUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProdukController extends Controller
{
    public function index(Request $request)
    {
        $umkm = $request->user()->umkmProfile;

        $products = Product::where('umkm_profile_id', $umkm->id)
            ->with(['category', 'images'])
            ->withSum('resellerProducts as stok_bakul', 'stock_available')
            ->withCount('priceOptions')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . $request->q . '%'))
            ->when($request->filled('kategori'), fn ($q) => $q->where('category_id', $request->kategori))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->status === 'aktif'))
            ->when($request->get('stok') === 'rendah', fn ($q) => $q->where('stock_mitra', '<=', 10))
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        return view('mitra.produk.index', [
            'products'   => $products,
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('mitra.produk.form', [
            'product'    => new Product(['is_active' => true, 'stock_mitra' => 0, 'min_order' => 1, 'weight' => 250]),
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $umkm = $request->user()->umkmProfile;
        $data = $this->validated($request);

        $product = DB::transaction(function () use ($umkm, $data, $request): Product {
            $product = Product::create($data + [
                'umkm_profile_id' => $umkm->id,
                'slug'            => $this->uniqueSlug($data['name']),
            ]);

            $this->storeImages($product, $request);

            if ($product->stock_mitra > 0) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'type'       => 'in_mitra',
                    'quantity'   => $product->stock_mitra,
                    'actor_type' => 'mitra',
                    'actor_id'   => $umkm->user_id,
                    'notes'      => 'Stok awal produk.',
                ]);
            }

            $umkm->increment('total_products');

            return $product;
        });

        return redirect()->route('mitra.products.edit', $product->slug)
            ->with('success', 'Produk dibuat. Tambahkan opsi harga untuk Bakul.');
    }

    public function edit(Product $product)
    {
        $this->authorizeProduct($product);

        return view('mitra.produk.form', [
            'product'    => $product->load(['images', 'priceOptions']),
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $this->authorizeProduct($product);
        $data = $this->validated($request);

        $product->update($data);
        $this->storeImages($product, $request);

        return back()->with('success', 'Produk diperbarui.');
    }

    public function destroy(Product $product)
    {
        $this->authorizeProduct($product);

        if ($product->orderItems()->exists()) {
            return back()->with('error', 'Produk sudah pernah dipesan. Nonaktifkan saja agar histori pesanan tetap utuh.');
        }

        $product->delete();

        return redirect()->route('mitra.products.index')->with('success', 'Produk dihapus.');
    }

    public function toggle(Product $product)
    {
        $this->authorizeProduct($product);

        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('success', $product->is_active ? 'Produk diaktifkan.' : 'Produk dinonaktifkan.');
    }

    public function destroyImage(Product $product, ProductImage $image)
    {
        $this->authorizeProduct($product);
        abort_unless($image->product_id === $product->id, 404);

        Storage::disk('public')->delete($image->path);
        $image->delete();

        return back()->with('success', 'Gambar dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name'              => ['required', 'string', 'max:150'],
            'category_id'       => ['required', 'exists:categories,id'],
            'short_description' => ['nullable', 'string', 'max:300'],
            'description'       => ['nullable', 'string', 'max:20000'],
            'base_price'        => ['required', 'numeric', 'min:1'],
            'stock_mitra'       => ['required', 'integer', 'min:0'],
            'weight'            => ['required', 'integer', 'min:1', 'max:50000'],
            'min_order'         => ['required', 'integer', 'min:1'],
            'tags'              => ['nullable', 'string', 'max:300'],
            'images.*'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'uploaded_images'   => ['nullable', 'array', 'max:8'],
            'uploaded_images.*' => ['nullable', 'string', 'max:80'],
            'is_active'         => ['nullable', 'boolean'],
            'is_featured'       => ['nullable', 'boolean'],
        ]);

        $data['description'] = html_clean($data['description'] ?? '');
        $data['tags'] = collect(explode(',', (string) ($data['tags'] ?? '')))
            ->map(fn ($tag) => trim($tag))
            ->filter()
            ->values()
            ->all();

        unset($data['uploaded_images']);

        $data['is_active']   = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');

        return $data;
    }

    private function storeImages(Product $product, Request $request): void
    {
        $uploads = app(ChunkUploadService::class);
        $start = (int) $product->images()->max('sort_order');
        $order = 0;

        // Gambar hasil unggah berpotongan (token) diproses lebih dulu.
        foreach ((array) $request->input('uploaded_images', []) as $token) {
            if (! is_string($token) || $token === '') {
                continue;
            }

            try {
                $file = $uploads->claim((int) $request->user()->id, $token, 'image', "produk/{$product->slug}");
            } catch (\DomainException) {
                continue;
            }

            $product->images()->create([
                'path'       => $file['path'],
                'sort_order' => $start + $order + 1,
                'is_primary' => $start === 0 && $order === 0,
            ]);
            $order++;
        }

        // Fallback unggah biasa bila JavaScript nonaktif.
        if (! $request->hasFile('images')) {
            return;
        }

        foreach ($request->file('images') as $file) {
            $product->images()->create([
                'path'       => $file->store("produk/{$product->slug}", 'public'),
                'sort_order' => $start + $order + 1,
                'is_primary' => $start === 0 && $order === 0,
            ]);
            $order++;
        }
    }

    private function uniqueSlug(string $name): string
    {
        $slug = Str::slug($name);
        $base = $slug;
        $i = 2;

        while (Product::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    private function authorizeProduct(Product $product): void
    {
        abort_unless($product->umkm_profile_id === auth()->user()->umkmProfile?->id, 403);
    }
}
