<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $counts = $user->orders()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total);

        return view('account.dashboard', [
            'user' => $user,
            'counts' => $counts,
            'recentOrders' => $user->orders()
                ->with(['items', 'store'])
                ->latest()
                ->take(3)
                ->get(),
            'wishlistCount' => $user->wishlists()->count(),
            'addressCount' => $user->addresses()->count(),
            'bankCount' => $user->bankAccounts()->count(),
            'activeCount' => $user->orders()
                ->whereIn('status', [Order::PENDING_PAYMENT, Order::WAITING_CONFIRMATION, Order::PACKING, Order::SHIPPED])
                ->count(),
        ]);
    }

    public function deleteAccount(Request $request): View
    {
        return view('account.delete', ['user' => $request->user()]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
            'confirm' => ['accepted'],
        ], [
            'password.current_password' => 'Password yang Anda masukkan salah.',
            'confirm.accepted' => 'Centang konfirmasi penghapusan akun.',
        ]);

        $user = $request->user();

        DB::transaction(function () use ($user): void {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }

            $user->delete();
        });

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Akun Anda telah dihapus. Terima kasih telah berbelanja di SMEXPO.');
    }
}
