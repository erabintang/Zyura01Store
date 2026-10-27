<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class StoreSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        return view('seller.settings', [
            'store' => $request->user()->store,
            'provinces' => config('smexpo.provinces'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $store = $request->user()->store;

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:80', Rule::unique('stores', 'name')->ignore($store->id)],
            'description' => ['required', 'string', 'min:20', 'max:1000'],
            'phone' => ['required', 'string', 'regex:/^(08|62)[0-9]{7,13}$/'],
            'province' => ['required', Rule::in(array_keys(config('smexpo.provinces')))],
            'city' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'postal_code' => ['required', 'digits_between:5,6'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'name.unique' => 'Nama toko sudah dipakai toko lain.',
            'phone.regex' => 'Nomor WhatsApp harus diawali 08 atau 62.',
        ]);

        if ($request->hasFile('logo')) {
            if ($store->logo) {
                Storage::disk('public')->delete($store->logo);
            }
            $validated['logo'] = $request->file('logo')->store('stores', 'public');
        }

        if ($request->hasFile('banner')) {
            if ($store->banner) {
                Storage::disk('public')->delete($store->banner);
            }
            $validated['banner'] = $request->file('banner')->store('stores', 'public');
        }

        $data = collect($validated)->except(['logo', 'banner'])->all();
        foreach (['logo', 'banner'] as $media) {
            if (isset($validated[$media])) {
                $data[$media] = $validated[$media];
            }
        }

        $store->update($data);

        return redirect()->route('seller.settings.edit')
            ->with('status', 'Pengaturan toko berhasil disimpan.');
    }
}
