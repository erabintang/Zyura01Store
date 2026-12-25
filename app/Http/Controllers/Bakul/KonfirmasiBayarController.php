<?php

namespace App\Http\Controllers\Bakul;

use App\Http\Controllers\Controller;
use App\Models\PaymentConfirmation;
use App\Services\PaymentConfirmationService;
use Illuminate\Http\Request;

class KonfirmasiBayarController extends Controller
{
    public function __construct(private readonly PaymentConfirmationService $payments) {}

    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $confirmations = PaymentConfirmation::query()
            ->whereHas('order', fn ($q) => $q->where('bakul_user_id', $userId))
            ->with(['order.buyer', 'order.items', 'confirmedBy'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('metode'), fn ($q) => $q->where('payment_method', $request->metode))
            ->when($request->filled('cari'), fn ($q) => $q->whereHas('order', fn ($o) => $o
                ->where('order_number', 'like', '%' . $request->cari . '%')
                ->orWhereHas('buyer', fn ($b) => $b->where('name', 'like', '%' . $request->cari . '%'))))
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('created_at', '>=', $request->dari))
            ->latest('submitted_at')
            ->paginate(config('zyura.pagination.panel'))
            ->withQueryString();

        return view('bakul.konfirmasi.index', [
            'confirmations' => $confirmations,
            'counts' => [
                'pending'  => PaymentConfirmation::whereHas('order', fn ($q) => $q->where('bakul_user_id', $userId))->where('status', 'pending')->count(),
                'verified' => PaymentConfirmation::whereHas('order', fn ($q) => $q->where('bakul_user_id', $userId))->where('status', 'verified')->count(),
                'rejected' => PaymentConfirmation::whereHas('order', fn ($q) => $q->where('bakul_user_id', $userId))->where('status', 'rejected')->count(),
            ],
        ]);
    }

    public function verify(Request $request, PaymentConfirmation $confirmation)
    {
        abort_unless($confirmation->order->bakul_user_id === $request->user()->id, 403);

        try {
            $this->payments->verify($confirmation, $request->user());
        } catch (\DomainException $e) {
            return $this->respond($request, false, $e->getMessage(), 422);
        }

        return $this->respond($request, true, 'Pembayaran terverifikasi. Pesanan otomatis Diproses.');
    }

    public function reject(Request $request, PaymentConfirmation $confirmation)
    {
        abort_unless($confirmation->order->bakul_user_id === $request->user()->id, 403);

        $data = $request->validate(['reason' => ['required', 'string', 'max:300']]);

        try {
            $this->payments->reject($confirmation, $request->user(), $data['reason']);
        } catch (\DomainException $e) {
            return $this->respond($request, false, $e->getMessage(), 422);
        }

        return $this->respond($request, true, 'Bukti ditolak. Pembeli dikabari lewat email untuk kirim ulang.');
    }

    private function respond(Request $request, bool $ok, string $message, int $status = 200)
    {
        if ($request->expectsJson() || $request->header('X-Async')) {
            return response()->json(['ok' => $ok, 'message' => $message], $status);
        }

        return back()->with($ok ? 'success' : 'error', $message);
    }
}
