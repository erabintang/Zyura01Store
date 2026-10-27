<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SellerController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()->isSeller()) {
            return redirect()->route('stores.show', $request->user()->store)
                ->with('status', 'Akun Anda sudah terdaftar sebagai penjual.');
        }

        return view('seller.create', [
            'provinces' => config('smexpo.provinces'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->isSeller()) {
            return redirect()->route('stores.show', $request->user()->store);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:80'],
            'description' => ['required', 'string', 'min:20', 'max:1000'],
            'phone' => ['required', 'string', 'regex:/^(08|62)[0-9]{7,13}$/'],
            'province' => ['required', Rule::in(array_keys(config('smexpo.provinces')))],
            'city' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'postal_code' => ['required', 'digits_between:5,6'],
        ], [
            'name.required' => 'Nama toko wajib diisi.',
            'description.min' => 'Deskripsi toko minimal 20 karakter agar pembeli mengenal Anda.',
            'phone.regex' => 'Nomor WhatsApp harus diawali 08 atau 62.',
            'province.required' => 'Pilih provinsi toko.',
            'city.required' => 'Pilih kabupaten/kota toko.',
            'address.min' => 'Alamat toko minimal 10 karakter.',
            'postal_code.required' => 'Kode pos wajib diisi.',
            'postal_code.digits_between' => 'Kode pos harus 5-6 digit.',
        ]);

        if (! in_array($validated['city'], config('smexpo.provinces')[$validated['province']] ?? [], true)) {
            throw ValidationException::withMessages([
                'city' => 'Kabupaten/kota tidak sesuai dengan provinsi yang dipilih.',
            ]);
        }

        $store = DB::transaction(function () use ($request, $validated): Store {
            $slug = Str::slug($validated['name']);

            if (Store::where('slug', $slug)->exists()) {
                $slug .= '-'.Str::lower(Str::random(4));
            }

            $store = Store::create([
                'user_id' => $request->user()->id,
                'name' => $validated['name'],
                'slug' => $slug,
                'description' => $validated['description'],
                'phone' => $validated['phone'],
                'province' => $validated['province'],
                'city' => $validated['city'],
                'address' => $validated['address'],
                'postal_code' => $validated['postal_code'],
                'is_official' => false,
                'status' => 'active',
            ]);

            $request->user()->forceFill(['role' => User::ROLE_SELLER])->save();

            return $store;
        });

        return redirect()->route('stores.show', $store)
            ->with('status', 'Selamat! Toko "'.$store->name.'" berhasil dibuka. Mulai unggah produk Anda.');
    }
}
