<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\PriceOption;
use App\Models\Product;
use Illuminate\Http\Request;

class OpsiHargaController extends Controller
{
    public function store(Request $request, Product $product)
    {
        $this->authorizeProduct($product);

        $data = $request->validate([
            'label'        => ['required', 'string', 'max:60'],
            'sell_price'   => ['required', 'numeric', 'min:' . $product->base_price],
            'valid_until'  => ['nullable', 'date', 'after:today'],
        ]);

        $product->priceOptions()->create([
            'label'          => $data['label'],
            'sell_price'     => $data['sell_price'],
            'margin_percent' => (int) round((($data['sell_price'] - $product->base_price) / max((float) $product->base_price, 1)) * 100),
            'is_active'      => true,
            'valid_until'    => $data['valid_until'] ?? null,
        ]);

        return back()->with('success', 'Opsi harga ditambahkan.');
    }

    public function update(Request $request, PriceOption $priceOption)
    {
        $this->authorizeProduct($priceOption->product);

        $data = $request->validate([
            'label'       => ['required', 'string', 'max:60'],
            'sell_price'  => ['required', 'numeric', 'min:' . $priceOption->product->base_price],
            'is_active'   => ['nullable', 'boolean'],
            'valid_until' => ['nullable', 'date'],
        ]);

        $priceOption->update([
            'label'          => $data['label'],
            'sell_price'     => $data['sell_price'],
            'margin_percent' => (int) round((($data['sell_price'] - $priceOption->product->base_price) / max((float) $priceOption->product->base_price, 1)) * 100),
            'is_active'      => $request->boolean('is_active'),
            'valid_until'    => $data['valid_until'] ?? null,
        ]);

        return back()->with('success', 'Opsi harga diperbarui.');
    }

    public function destroy(PriceOption $priceOption)
    {
        $this->authorizeProduct($priceOption->product);

        if ($priceOption->resellerProducts()->exists()) {
            $priceOption->update(['is_active' => false]);

            return back()->with('success', 'Opsi harga memiliki etalase Bakul, jadi dinonaktifkan (bukan dihapus).');
        }

        $priceOption->delete();

        return back()->with('success', 'Opsi harga dihapus.');
    }

    private function authorizeProduct(Product $product): void
    {
        abort_unless($product->umkm_profile_id === auth()->user()->umkmProfile?->id, 403);
    }
}
