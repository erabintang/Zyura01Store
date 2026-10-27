<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StoreController extends Controller
{
    public function index(Request $request): View
    {
        $q = $request->string('q')->toString();
        $status = $request->string('status')->toString();

        $query = Store::withCount('products')->with('user')->latest();

        if ($q !== '') {
            $query->where('name', 'like', "%{$q}%");
        }

        if (in_array($status, ['pending', 'active', 'suspended'], true)) {
            $query->where('status', $status);
        }

        return view('admin.stores', [
            'stores' => $query->paginate(12)->withQueryString(),
            'q' => $q,
            'status' => $status,
        ]);
    }

    public function updateStatus(Request $request, Store $store): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['pending', 'active', 'suspended'])],
        ]);

        $store->forceFill(['status' => $validated['status']])->save();

        $label = match ($validated['status']) {
            'active' => 'diaktifkan',
            'suspended' => 'ditangguhkan',
            default => 'ditandai menunggu persetujuan',
        };

        return back()->with('status', 'Toko "'.$store->name.'" '.$label.'.');
    }

    public function toggleOfficial(Store $store): RedirectResponse
    {
        $store->forceFill(['is_official' => ! $store->is_official])->save();

        return back()->with('status', 'Status official store "'.$store->name.'" kini '.($store->is_official ? 'aktif' : 'nonaktif').'.');
    }
}
