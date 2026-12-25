<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RestockRequest;
use App\Models\UmkmProfile;
use Illuminate\Http\Request;

/**
 * Admin Web memantau seluruh permintaan restock lintas Mitra dan Bakul.
 */
class RestockController extends Controller
{
    public function index(Request $request)
    {
        $requests = RestockRequest::query()
            ->with(['product', 'priceOption', 'partnership.umkmProfile', 'partnership.bakulUser.bakulProfile', 'requester'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('mitra'), fn ($q) => $q->whereHas('partnership.umkmProfile', fn ($u) => $u->where('slug', $request->mitra)))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('product', fn ($p) => $p->where('name', 'like', '%' . $request->q . '%')))
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        $mitra = UmkmProfile::orderBy('business_name')->get(['id', 'business_name', 'slug']);

        return view('admin.restock.index', compact('requests', 'mitra'));
    }
}
