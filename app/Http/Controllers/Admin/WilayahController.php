<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Region;
use Illuminate\Http\Request;

class WilayahController extends Controller
{
    public function index(Request $request)
    {
        $regions = Region::query()
            ->with('parent')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . $request->q . '%'))
            ->when($request->filled('tipe'), fn ($q) => $q->where('type', $request->tipe))
            ->orderBy('type')
            ->orderBy('name')
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        return view('admin.wilayah.index', [
            'regions' => $regions,
            'parents' => Region::whereNull('parent_id')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:80'],
            'type'      => ['required', 'in:provinsi,kabupaten,kecamatan'],
            'parent_id' => ['nullable', 'exists:regions,id'],
        ]);

        Region::create($data + ['is_active' => true]);

        return back()->with('success', 'Wilayah ditambahkan.');
    }

    public function destroy(Region $region)
    {
        $region->delete();

        return back()->with('success', 'Wilayah dihapus.');
    }
}
