<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Store;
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
        $q = $request->string('q')->toString();
        $storeFilter = $request->integer('store_id') ?: null;

        $query = Product::with(['store', 'category'])->withCount('images')->latest();

        if ($q !== '') {
            $query->where('name', 'like', "%{$q}%");
        }

        if ($storeFilter) {
            $query->where('store_id', $storeFilter);
        }

        return view('admin.products', [
            'products' => $query->paginate(12)->withQueryString(),
            'q' => $q,
            'stores' => Store::orderBy('name')->get(),
            'selectedStore' => $storeFilter,
        ]);
    }

    public function create(): View
    {
        return view('admin.product-form', [
            'product' => null,
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->get(),
            'stores' => Store::where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProduct($request);
        $validated['store_id'] = $request->validate([
            'store_id' => ['required', 'exists:stores,id'],
        ])['store_id'];

        $product = DB::transaction(function () use ($request, $validated): Product {
            $product = Product::create($this->productData($validated) + [
                'store_id' => $validated['store_id'],
                'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(4)),
                'sold_count' => 0,
                'review_count' => 0,
                'rating' => 5.0,
            ]);

            $this->saveImages($request, $product);

            return $product;
        });

        return redirect()->route('admin.products.edit', $product)
            ->with('status', 'Produk "'.$product->name.'" berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        $product->load('images');

        return view('admin.product-form', [
            'product' => $product,
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->get(),
            'stores' => Store::where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $this->validateProduct($request);

        DB::transaction(function () use ($request, $product, $validated): void {
            $product->update($this->productData($validated));
            $this->saveImages($request, $product);
        });

        return redirect()->route('admin.products.edit', $product)
            ->with('status', 'Produk "'.$product->name.'" diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        foreach ($product->images as $image) {
            Storage::disk('public')->delete($image->path);
        }

        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('status', 'Produk "'.$product->name.'" dihapus.');
    }

    public function toggleActive(Product $product): RedirectResponse
    {
        $product->forceFill(['is_active' => ! $product->is_active])->save();

        return back()->with('status', 'Produk "'.$product->name.'": '.($product->is_active ? 'aktif' : 'nonaktif').'.');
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

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function productData(array $validated): array
    {
        return [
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
            'is_active' => true,
        ];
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
                'sort_order' => $product->images()->max('sort_order') + 1,
            ]);
        }
    }
}
