<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TokoProfilController extends Controller
{
    public function edit(Request $request)
    {
        $umkm = $request->user()->umkmProfile;

        return view('mitra.toko', [
            'umkm'   => $umkm->load('region'),
            'banks'  => $request->user()->bankAccounts()->orderByDesc('is_primary')->get(),
            'regions' => config('zyura.regions'),
            'bankList' => config('zyura.banks'),
        ]);
    }

    public function update(Request $request)
    {
        $umkm = $request->user()->umkmProfile;

        $data = $request->validate([
            'name'          => ['required', 'string', 'max:100'],
            'phone'         => ['required', 'string', 'min:9', 'max:20'],
            'business_name' => ['required', 'string', 'max:120'],
            'description'   => ['nullable', 'string', 'max:20000'],
            'city'          => ['required', 'string', 'max:60'],
            'province'      => ['required', 'string', 'max:60'],
            'address'       => ['required', 'string', 'max:300'],
            'postal_code'   => ['required', 'string', 'max:10'],
            'logo'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $data['description'] = html_clean($data['description'] ?? '');

        // Nomor WhatsApp dipakai untuk verifikasi, jadi disimpan di akun dan profil usaha.
        $request->user()->update([
            'name'  => $data['name'],
            'phone' => $data['phone'],
        ]);

        unset($data['name']);

        if ($request->hasFile('logo')) {
            if ($umkm->logo) {
                Storage::disk('public')->delete($umkm->logo);
            }
            $data['logo'] = $request->file('logo')->store('mitra/logo', 'public');
        }

        $umkm->update($data);

        return back()->with('success', 'Profil usaha dan data pemilik diperbarui.');
    }

    public function updateQris(Request $request)
    {
        $umkm = $request->user()->umkmProfile;

        $data = $request->validate([
            'qris_payload' => ['nullable', 'string', 'max:2000'],
            'qris_image'   => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if (! empty($data['qris_payload']) && ! str_starts_with(trim((string) $data['qris_payload']), '000201')) {
            return back()->with('error', 'Payload QRIS tidak valid (harus diawali 000201).');
        }

        $payload = trim((string) ($data['qris_payload'] ?? ''));

        if ($payload !== '') {
            $umkm->qris_payload = $payload;
        }

        if ($request->hasFile('qris_image')) {
            if ($umkm->qris_image) {
                Storage::disk('public')->delete($umkm->qris_image);
            }
            $umkm->qris_image = $request->file('qris_image')->store('qris', 'public');
        }

        $umkm->save();

        return back()->with('success', 'QRIS toko tersimpan. Barcode ini tampil di profil usaha dan halaman pembayaran.');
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

        return back()->with('success', 'Rekening ditambahkan. Form pembayaran otomatis memakai rekening ini.');
    }

    public function destroyBank(Request $request, BankAccount $bankAccount)
    {
        abort_unless($bankAccount->user_id === $request->user()->id, 403);

        $bankAccount->delete();

        return back()->with('success', 'Rekening dihapus.');
    }
}
