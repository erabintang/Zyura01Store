<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Address;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.addresses', [
            'addresses' => $request->user()->addresses()->orderByDesc('is_primary')->latest()->get(),
            'provinces' => config('smexpo.provinces'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAddress($request);

        $isFirst = $request->user()->addresses()->count() === 0;

        $address = $request->user()->addresses()->create([
            ...$validated,
            'is_primary' => $isFirst || $request->boolean('is_primary'),
        ]);

        // Alamat baru harus dikecualikan dari reset primary; tanpa ini
        // syncPrimary() ikut mematikan alamat yang baru dibuat sehingga
        // pengguna berakhir tanpa alamat utama sama sekali.
        if ($request->boolean('is_primary')) {
            $this->syncPrimary($request, $address->id);
        }

        return back()->with('status', 'Alamat baru berhasil disimpan.');
    }

    public function update(Request $request, Address $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        $address->update($this->validateAddress($request));

        if ($request->boolean('is_primary')) {
            $this->syncPrimary($request, $address->id);
        }

        return back()->with('status', 'Alamat berhasil diperbarui.');
    }

    public function destroy(Request $request, Address $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        $wasPrimary = $address->is_primary;
        $address->delete();

        if ($wasPrimary) {
            $request->user()->addresses()->latest()->first()?->update(['is_primary' => true]);
        }

        return back()->with('status', 'Alamat dihapus.');
    }

    public function setPrimary(Request $request, Address $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        $this->syncPrimary($request, $address->id);

        return back()->with('status', 'Alamat utama diperbarui.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAddress(Request $request): array
    {
        $provinces = config('smexpo.provinces');

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:30'],
            'recipient_name' => ['required', 'string', 'min:3', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^(08|62)[0-9]{7,13}$/'],
            'province' => ['required', Rule::in(array_keys($provinces))],
            'city' => ['required', 'string', 'max:80'],
            'district' => ['nullable', 'string', 'max:80'],
            'postal_code' => ['required', 'digits_between:5,6'],
            'address' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'label.required' => 'Label alamat wajib diisi (mis. Rumah, Kantor).',
            'recipient_name.required' => 'Nama penerima wajib diisi.',
            'phone.regex' => 'Nomor telepon harus diawali 08 atau 62 dan berisi angka.',
            'province.required' => 'Pilih provinsi.',
            'city.required' => 'Pilih kabupaten/kota.',
            'postal_code.digits_between' => 'Kode pos harus 5-6 digit.',
            'address.min' => 'Alamat lengkap minimal 10 karakter.',
        ]);

        if (! in_array($validated['city'], $provinces[$validated['province']] ?? [], true)) {
            throw ValidationException::withMessages([
                'city' => 'Kabupaten/kota tidak sesuai dengan provinsi yang dipilih.',
            ]);
        }

        $validated['is_primary'] = $request->boolean('is_primary');

        return $validated;
    }

    private function syncPrimary(Request $request, ?int $keepId = null): void
    {
        $request->user()->addresses()
            ->when($keepId, fn ($query) => $query->whereKeyNot($keepId))
            ->update(['is_primary' => false]);

        if ($keepId) {
            Address::whereKey($keepId)->update(['is_primary' => true]);
        }
    }
}
