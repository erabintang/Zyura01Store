<?php

namespace App\Http\Controllers\Bakul;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TokoProfilController extends Controller
{
    public function edit(Request $request)
    {
        return view('bakul.toko', [
            'bakul'    => $request->user()->bakulProfile,
            'banks'    => $request->user()->bankAccounts()->orderByDesc('is_primary')->get(),
            'bankList' => config('zyura.banks'),
            'regions'  => config('zyura.regions'),
        ]);
    }

    public function update(Request $request)
    {
        $profile = $request->user()->bakulProfile;

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'phone'       => ['required', 'string', 'min:9', 'max:20'],
            'store_name'  => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:20000'],
            'address'     => ['required', 'string', 'max:300'],
            'city'        => ['required', 'string', 'max:60'],
            'province'    => ['required', 'string', 'max:60'],
            'logo'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $data['description'] = html_clean($data['description'] ?? '');

        // Nomor WhatsApp dipakai Mitra untuk verifikasi kemitraan.
        $request->user()->update([
            'name'  => $data['name'],
            'phone' => $data['phone'],
        ]);

        unset($data['name']);

        if ($request->hasFile('logo')) {
            if ($profile->logo) {
                Storage::disk('public')->delete($profile->logo);
            }
            $data['logo'] = $request->file('logo')->store('bakul/logo', 'public');
        }

        $profile->update($data);

        return back()->with('success', 'Profil toko dan data pemilik diperbarui.');
    }

    public function updateQris(Request $request)
    {
        $profile = $request->user()->bakulProfile;

        $data = $request->validate([
            'qris_payload' => ['nullable', 'string', 'max:2000'],
            'qris_image'   => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $payload = trim((string) ($data['qris_payload'] ?? ''));

        if ($payload !== '' && ! str_starts_with($payload, '000201')) {
            return back()->with('error', 'Payload QRIS tidak valid (harus diawali 000201).');
        }

        if ($payload !== '') {
            $profile->qris_payload = $payload;
        }

        if ($request->hasFile('qris_image')) {
            if ($profile->qris_image) {
                Storage::disk('public')->delete($profile->qris_image);
            }
            $profile->qris_image = $request->file('qris_image')->store('qris', 'public');
        }

        $profile->save();

        return back()->with('success', 'Barcode QRIS merchant tersimpan. Barcode ini muncul di halaman pembayaran pembeli.');
    }

    public function storeBank(Request $request)
    {
        $data = $request->validate([
            'bank_name'      => ['required', 'string', 'max:50'],
            'account_number' => ['required', 'string', 'max:30'],
            'account_holder' => ['required', 'string', 'max:100'],
            'is_primary'     => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('is_primary')) {
            $request->user()->bankAccounts()->update(['is_primary' => false]);
        }

        $request->user()->bankAccounts()->create($data + ['is_primary' => $request->boolean('is_primary')]);

        return back()->with('success', 'Rekening ditambahkan. Pembeli akan melihat rekening ini saat membayar.');
    }

    public function destroyBank(Request $request, BankAccount $bankAccount)
    {
        abort_unless($bankAccount->user_id === $request->user()->id, 403);

        $bankAccount->delete();

        return back()->with('success', 'Rekening dihapus.');
    }
}
