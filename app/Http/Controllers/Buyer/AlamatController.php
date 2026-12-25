<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Address;
use Illuminate\Http\Request;

class AlamatController extends Controller
{
    public function index()
    {
        $addresses = auth()->user()->addresses()->orderByDesc('is_primary')->latest()->get();

        return view('buyer.alamat', [
            'addresses' => $addresses,
            'regions'   => config('zyura.regions'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['user_id'] = $request->user()->id;

        if ($request->user()->addresses()->count() === 0) {
            $data['is_primary'] = true;
        }

        if ($request->boolean('is_primary')) {
            $request->user()->addresses()->update(['is_primary' => false]);
        }

        Address::create($data);

        return back()->with('success', 'Alamat baru ditambahkan.');
    }

    public function update(Request $request, Address $address)
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        if ($request->boolean('is_primary')) {
            $request->user()->addresses()->update(['is_primary' => false]);
        }

        $address->update($this->validated($request));

        return back()->with('success', 'Alamat diperbarui.');
    }

    public function destroy(Request $request, Address $address)
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        $address->delete();

        return back()->with('success', 'Alamat dihapus.');
    }

    public function setPrimary(Request $request, Address $address)
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        $request->user()->addresses()->update(['is_primary' => false]);
        $address->update(['is_primary' => true]);

        return back()->with('success', 'Alamat utama diperbarui.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'label'          => ['required', 'string', 'max:40'],
            'recipient_name' => ['required', 'string', 'max:100'],
            'phone'          => ['required', 'string', 'max:20'],
            'province'       => ['required', 'string', 'max:60'],
            'city'           => ['required', 'string', 'max:60'],
            'district'       => ['nullable', 'string', 'max:60'],
            'postal_code'    => ['required', 'string', 'max:10'],
            'address'        => ['required', 'string', 'max:300'],
            'is_primary'     => ['nullable', 'boolean'],
        ]);
    }
}
