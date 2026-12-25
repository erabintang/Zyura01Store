<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\PaymentConfirmationService;
use App\Services\QrisService;
use App\Services\SettingService;
use App\Services\VirtualAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class PembayaranController extends Controller
{
    public function __construct(
        private readonly PaymentConfirmationService $payments,
        private readonly QrisService $qris,
        private readonly VirtualAccountService $va,
        private readonly SettingService $settings,
    ) {}

    /**
     * Halaman thank-you: form konfirmasi otomatis + status konfirmasi.
     * Dapat dibuka dari email lewat tautan bertanda tangan (tanpa login).
     */
    public function thankYou(Request $request, Order $order)
    {
        $user = $request->user();

        if (! $user && ! $request->hasValidSignature()) {
            return redirect()->guest(route('login', ['redirect' => $request->fullUrl()]))
                ->with('error', 'Masuk dulu untuk membuka konfirmasi pembayaran.');
        }

        if ($user && ! $user->isSuperAdmin() && $order->user_id !== $user->id && $order->bakul_user_id !== $user->id) {
            abort(403);
        }

        $order->load([
            'items',
            'payment',
            'paymentConfirmations',
            'bakulUser.bankAccounts',
            'bakulUser.bakulProfile',
            'umkmProfile',
            'histories',
        ]);

        $isPickup = $order->is_pickup_at_store;
        $productTotal = $order->subtotal + $order->shipping_cost;
        $feeTotal = $order->platform_fee;

        // Rekening/QR Bakul untuk produk
        $banks      = $order->bakulUser?->bankAccounts()->orderByDesc('is_primary')->get() ?? collect();
        $sellerQris = $order->bakulUser?->bakulProfile;
        $sellerQrisPayload = $this->qris->withAmount($productTotal, $sellerQris?->qris_payload ?: null);

        // Rekening/QR Admin untuk fee layanan
        $adminBank = $this->settings->adminBankAccount();
        $adminQrisImage = $this->settings->adminQrisImage();
        $adminQrisPayload = $this->qris->withAmount($feeTotal);

        $ewallets   = config('zyura.ewallets');
        $vaNumbers  = collect($ewallets)->mapWithKeys(fn ($meta, $key) => [
            $key => $this->va->forWallet($key, (string) ($this->settings->ewalletNumber() ?? $order->bakulUser?->phone ?? '')),
        ]);
        
        $confirmation = $order->paymentConfirmations->firstWhere('status', 'pending')
            ?? $order->paymentConfirmations->first();

        return view('public.thank-you', [
            'order'              => $order,
            'isPickup'           => $isPickup,
            'productTotal'       => $productTotal,
            'feeTotal'           => $feeTotal,
            'banks'              => $banks,
            'sellerQrisPayload'  => $sellerQrisPayload,
            'sellerQrisImage'    => $sellerQris?->qris_image,
            'adminBank'          => $adminBank,
            'adminQrisImage'     => $adminQrisImage,
            'adminQrisPayload'   => $adminQrisPayload,
            'ewallets'           => $ewallets,
            'vaNumbers'          => $vaNumbers,
            'confirmation'       => $confirmation,
            'instructions'       => $this->settings->paymentInstructions(),
            'signedLink'         => $request->hasValidSignature(),
        ]);
    }

    public function submit(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $isPickup = $order->is_pickup_at_store;

        $rules  = ['method' => ['required', 'in:bank_transfer,qris,ewallet']];
        
        if ($isPickup) {
            // Pickup: hanya butuh bukti fee
            $rules['fee_proof_file'] = ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'];
            $rules['fee_amount'] = ['required', 'numeric', 'min:1', 'max:' . (float) $order->platform_fee];
        } else {
            // Normal: butuh 2 bukti (produk + fee)
            $rules['product_proof_file'] = ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'];
            $rules['fee_proof_file'] = ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'];
            $rules['product_amount'] = ['required', 'numeric', 'min:1'];
            $rules['fee_amount'] = ['required', 'numeric', 'min:1', 'max:' . (float) $order->platform_fee];
        }

        $rules['sender_name'] = ['required', 'string', 'max:100'];
        $rules['sender_bank'] = ['nullable', 'string', 'max:60'];
        $rules['buyer_statement'] = ['required', 'string', 'max:500'];
        $rules['bank_account_id'] = ['nullable', 'integer'];
        $rules['ewallet'] = ['nullable', 'in:' . implode(',', array_keys(config('zyura.ewallets')))];
        $rules['notes'] = ['nullable', 'string', 'max:500'];

        $data = $request->validate($rules, [
            'product_proof_file.required' => 'Bukti pembayaran produk wajib diunggah.',
            'fee_proof_file.required'     => 'Bukti pembayaran fee layanan wajib diunggah.',
            'product_amount.required'     => 'Nominal pembayaran produk wajib diisi.',
            'fee_amount.required'         => 'Nominal fee layanan wajib diisi.',
            'buyer_statement.required'    => 'Pernyataan akhir wajib diisi.',
        ]);

        try {
            $confirmation = $this->payments->submit(
                $order,
                $data,
                $request->file('product_proof_file'),
                $request->file('fee_proof_file'),
                $request->file('proof_file'),  // backward compat
                $request->file('proof_file_2') // backward compat
            );

            if ($request->expectsJson() || $request->header('X-Async')) {
                return response()->json([
                    'ok'         => true,
                    'message'    => 'Bukti pembayaran terkirim. Menunggu verifikasi toko.',
                    'status'     => $confirmation->statusLabel(),
                    'status_key' => $confirmation->status,
                    'redirect'   => route('buyer.orders.show', $order->order_number),
                ]);
            }

            return redirect()->route('payment.thank-you', $order->order_number)
                ->with('success', 'Bukti pembayaran terkirim. Mohon tunggu verifikasi toko.');
        } catch (\DomainException $e) {
            if ($request->expectsJson() || $request->header('X-Async')) {
                return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Polling ringan untuk status pesanan/konfirmasi (tanpa reload).
     */
    public function status(Request $request, Order $order)
    {
        if (! $request->hasValidSignature() && $request->user()?->id !== $order->user_id) {
            abort(403);
        }

        $confirmation = $order->paymentConfirmations()->first();

        return response()->json([
            'order'        => $order->order_number,
            'status'       => $order->status,
            'label'        => $order->statusLabel(),
            'paid'         => $order->isPaid(),
            'progress'     => $order->progressStep(),
            'confirmation' => $confirmation ? [
                'status' => $confirmation->status,
                'label'  => $confirmation->statusLabel(),
                'reason' => $confirmation->rejection_reason,
            ] : null,
            'payment_due'  => (float) $order->total,
            'signed_url'   => URL::temporarySignedRoute('payment.thank-you', now()->addDays(7), ['order' => $order->order_number]),
            'updated_at'   => $order->updated_at?->toIso8601String(),
        ]);
    }
}
