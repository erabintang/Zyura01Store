<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentConfirmation;
use App\Services\PaymentConfirmationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class KonfirmasiBayarController extends Controller
{
    public function __construct(private readonly PaymentConfirmationService $payments) {}

    public function index(Request $request)
    {
        $query = PaymentConfirmation::query()
            ->with(['order.buyer', 'order.bakulUser.bakulProfile', 'order.umkmProfile', 'confirmedBy'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('metode'), fn ($q) => $q->where('payment_method', $request->metode))
            ->when($request->filled('cari'), fn ($q) => $q->where(function ($w) use ($request): void {
                $term = (string) $request->cari;
                $w->whereHas('order', fn ($o) => $o->where('order_number', 'like', "%{$term}%"))
                    ->orWhere('sender_name', 'like', "%{$term}%")
                    ->orWhere('buyer_email', 'like', "%{$term}%");
            }))
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('submitted_at', '>=', $request->dari))
            ->when($request->filled('sampai'), fn ($q) => $q->whereDate('submitted_at', '<=', $request->sampai))
            ->latest('submitted_at');

        $confirmations = $query->paginate(config('zyura.pagination.panel'))->withQueryString();

        $counts = [
            'pending'  => PaymentConfirmation::where('status', 'pending')->count(),
            'verified' => PaymentConfirmation::where('status', 'verified')->count(),
            'rejected' => PaymentConfirmation::where('status', 'rejected')->count(),
            'nominal'  => (float) PaymentConfirmation::where('status', 'verified')->sum('amount'),
        ];

        return view('admin.konfirmasi.index', [
            'confirmations' => $confirmations,
            'counts'        => $counts,
            'methods'       => config('zyura.payment_methods'),
        ]);
    }

    public function file(PaymentConfirmation $confirmation)
    {
        abort_unless($confirmation->proof_file, 404);

        $path = Storage::disk('public')->path($confirmation->proof_file);

        abort_unless(is_file($path), 404);

        return $confirmation->isPdf()
            ? response()->file($path, ['Content-Type' => 'application/pdf'])
            : response()->file($path);
    }

    public function verify(Request $request, PaymentConfirmation $confirmation)
    {
        try {
            $this->payments->verify($confirmation, $request->user());
        } catch (\DomainException $e) {
            return $this->respond($request, false, $e->getMessage(), 422);
        }

        return $this->respond($request, true, 'Terverifikasi. Order otomatis berubah ke Diproses.');
    }

    public function reject(Request $request, PaymentConfirmation $confirmation)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:300']]);

        try {
            $this->payments->reject($confirmation, $request->user(), $data['reason']);
        } catch (\DomainException $e) {
            return $this->respond($request, false, $e->getMessage(), 422);
        }

        return $this->respond($request, true, 'Bukti ditolak dan pembeli dikabari lewat email.');
    }

    private function respond(Request $request, bool $ok, string $message, int $status = 200)
    {
        if ($request->expectsJson() || $request->header('X-Async')) {
            return response()->json(['ok' => $ok, 'message' => $message], $status);
        }

        return back()->with($ok ? 'success' : 'error', $message);
    }
}
