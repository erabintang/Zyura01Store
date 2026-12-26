<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\RestockRequest;
use App\Models\Settlement;
use App\Services\ProofStorageService;
use Illuminate\Http\Request;

/**
 * Menyajikan bukti bayar, bukti restock, dan bukti setoran hanya kepada
 * pihak yang berhak: pemilik transaksi, Mitra terkait, atau Admin Web.
 */
class ProofController extends Controller
{
    public function __construct(private readonly ProofStorageService $proofs) {}

    public function show(Request $request, string $path)
    {
        $path = ltrim($path, '/');

        if ($path === '' || str_contains($path, '..') || str_contains($path, "\0")) {
            abort(404);
        }

        if (! $this->proofs->isProtected($path)) {
            abort(404);
        }

        $user = $request->user();

        abort_if($user === null, 403, 'Silakan masuk untuk melihat bukti ini.');

        abort_unless($this->canView($user, $path), 403, 'Kamu tidak berhak melihat bukti ini.');

        return $this->proofs->response($path);
    }

    private function canView($user, string $path): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        // bukti-bayar/{nomor pesanan}/...
        if (preg_match('#^bukti-bayar/([^/]+)/#', $path, $m)) {
            $order = Order::where('order_number', $m[1])->with('umkmProfile')->first();

            if (! $order) {
                return false;
            }

            return (int) $user->id === (int) $order->user_id
                || (int) $user->id === (int) $order->bakul_user_id
                || (int) $user->id === (int) $order->umkmProfile?->user_id;
        }

        // restock-bayar/{id permintaan}/...
        if (preg_match('#^restock-bayar/(\d+)/#', $path, $m)) {
            $restock = RestockRequest::with('partnership.umkmProfile')->find((int) $m[1]);

            if (! $restock) {
                return false;
            }

            return (int) $user->id === (int) $restock->requested_by
                || (int) $user->id === (int) $restock->partnership?->umkmProfile?->user_id;
        }

        // settlement_proofs/{nomor setoran}/...
        if (preg_match('#^settlement_proofs/([^/]+)/#', $path, $m)) {
            $settlement = Settlement::where('settlement_number', $m[1])->with('umkmProfile')->first();

            if (! $settlement) {
                return false;
            }

            return (int) $user->id === (int) $settlement->bakul_user_id
                || (int) $user->id === (int) $settlement->umkmProfile?->user_id;
        }

        return false;
    }
}
