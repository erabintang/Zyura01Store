<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformFeeTransaction;
use Illuminate\Http\Request;

class BiayaController extends Controller
{
    public function index(Request $request)
    {
        $fees = PlatformFeeTransaction::query()
            ->with(['order.buyer', 'order.bakulUser'])
            ->when($request->filled('q'), fn ($q) => $q->whereHas('order', fn ($o) => $o->where('order_number', 'like', '%' . $request->q . '%')))
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('created_at', '>=', $request->dari))
            ->when($request->filled('sampai'), fn ($q) => $q->whereDate('created_at', '<=', $request->sampai))
            ->latest()
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        return view('admin.biaya', [
            'fees'    => $fees,
            'total'   => (float) PlatformFeeTransaction::sum('fee_amount'),
            'bulan'   => (float) PlatformFeeTransaction::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->sum('fee_amount'),
            'aturan'  => config('zyura.platform_fee'),
        ]);
    }
}
