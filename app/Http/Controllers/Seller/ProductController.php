<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $store = $request->user()->store;

        $q = $request->string('q')->toString();

        $query = Product::where('store_id', $store->id)
            ->withCount('images')
            ->with('category')
            ->latest();

        if ($q !== '') {
            $query->where('name', 'like', "%{$q}%");
        }

        return view('seller.products.index', [
            'store' => $store,
            'products' => $query->paginate(10)->withQueryString(),
            'q' => $q,
        ]);
    }

    public function create(Request $request): View
    {
        return view('seller.products.form', [
            'store' => $request->user()->store,
            'product' => null,
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProduct($request);
        $store = $request->user()->store;

        $product = DB::transaction(function () use ($request, $validated, $store): Product {
            $product = Product::create([
                'store_id' => $store->id,
                'category_id' => $validated['category_id'],
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(4)),
                'description' => $validated['description'],
                'price' => $validated['price'],
                'discount_price' => $validated['discount_price'] ?? null,
                'stock' => $validated['stock'],
                'weight' => $validated['weight'],
                'condition' => $validated['condition'],
                'min_order' => $validated['min_order'],
                'is_featured' => (bool) ($validated['is_featured'] ?? false),
                'is_new' => (bool) ($validated['is_new'] ?? false),
                'is_hamper' => (bool) ($validated['is_hamper'] ?? false),
                'is_active' => true,
                'sold_count' => 0,
                'review_count' => 0,
                'rating' => 5.0,
            ]);

            $this->saveImages($request, $product);

            return $product;
        });

        return redirect()->route('seller.products.index')
            ->with('status', 'Produk "'.$product->name.'" berhasil ditambahkan ke katalog toko Anda.');
    }

    public function edit(Request $request, Product $product): View|RedirectResponse
    {
        if ($product->store_id !== $request->user()->store->id) {
            abort(403);
        }

        $product->load('images');

        return view('seller.products.form', [
            'store' => $request->user()->store,
            'product' => $product,
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        if ($product->store_id !== $request->user()->store->id) {
            abort(403);
        }

        $validated = $this->validateProduct($request);

        DB::transaction(function () use ($request, $product, $validated): void {
            $product->update([
                'category_id' => $validated['category_id'],
                'name' => $validated['name'],
                'description' => $validated['description'],
                'price' => $validated['price'],
                'discount_price' => $validated['discount_price'] ?? null,
                'stock' => $validated['stock'],
                'weight' => $validated['weight'],
                'condition' => $validated['condition'],
                'min_order' => $validated['min_order'],
                'is_featured' => (bool) ($validated['is_featured'] ?? false),
                'is_new' => (bool) ($validated['is_new'] ?? false),
                'is_hamper' => (bool) ($validated['is_hamper'] ?? false),
            ]);

            $this->saveImages($request, $product);
        });

        return redirect()->route('seller.products.index')
            ->with('status', 'Produk "'.$product->name.'" diperbarui.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        if ($product->store_id !== $request->user()->store->id) {
            abort(403);
        }

        foreach ($product->images as $image) {
            Storage::disk('public')->delete($image->path);
        }

        $product->delete();

        return back()->with('status', 'Produk "'.$product->name.'" dihapus dari katalog.');
    }

    public function toggleActive(Request $request, Product $product): RedirectResponse
    {
        if ($product->store_id !== $request->user()->store->id) {
            abort(403);
        }

        $product->forceFill(['is_active' => ! $product->is_active])->save();

        return back()->with('status', 'Produk "'.$product->name.'": '.($product->is_active ? 'aktif' : 'nonaktif').'.');
    }

    public function destroyImage(Request $request, Product $product, \App\Models\ProductImage $image): RedirectResponse
    {
        if ($product->store_id !== $request->user()->store->id || $image->product_id !== $product->id) {
            abort(403);
        }

        Storage::disk('public')->delete($image->path);
        $image->delete();

        return back()->with('status', 'Gambar produk dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProduct(Request $request): array
    {
        return $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0'],
            'discount_price' => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'stock' => ['required', 'integer', 'min:0'],
            'weight' => ['required', 'integer', 'min:0'],
            'condition' => ['required', 'in:baru,bekas'],
            'min_order' => ['required', 'integer', 'min:1'],
            'is_featured' => ['nullable', 'boolean'],
            'is_new' => ['nullable', 'boolean'],
            'is_hamper' => ['nullable', 'boolean'],
            'images.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'discount_price.lt' => 'Harga diskon harus lebih kecil dari harga normal.',
        ]);
    }

    private function saveImages(Request $request, Product $product): void
    {
        if (! $request->hasFile('images')) {
            return;
        }

        foreach ($request->file('images') as $file) {
            $path = $file->store('products', 'public');

            $product->images()->create([
                'path' => $path,
                'sort_order' => ($product->images()->max('sort_order') ?? 0) + 1,
            ]);
        }
    }
}
