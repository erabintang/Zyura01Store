<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class PaymentConfirmation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'payment_id', 'order_id', 'confirmed_by',
        'payment_method', 'payment_destination', 'account_number',
        'ewallet', 'va_number', 'qris_payload',
        'amount', 'sender_name', 'sender_bank', 'buyer_email', 
        'proof_file', 'proof_file_2', 
        'product_proof_file', 'fee_proof_file', 'is_pickup_payment',
        'buyer_statement',
        'notes', 'status', 'rejection_reason', 'submitted_at', 'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'amount'       => 'decimal:2',
            'verified_at'  => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo     { return $this->belongsTo(Payment::class); }
    public function order(): BelongsTo       { return $this->belongsTo(Order::class); }
    public function confirmedBy(): BelongsTo { return $this->belongsTo(User::class, 'confirmed_by'); }

    public function productProofUrl(): ?string
    {
        return $this->product_proof_file ? app(\App\Services\ProofStorageService::class)->url($this->product_proof_file) : $this->proofUrl();
    }

    public function feeProofUrl(): ?string
    {
        return $this->fee_proof_file ? app(\App\Services\ProofStorageService::class)->url($this->fee_proof_file) : $this->proofUrl2();
    }

    public function proofUrl(): ?string
    {
        return $this->proof_file ? app(\App\Services\ProofStorageService::class)->url($this->proof_file) : null;
    }

    public function proofUrl2(): ?string
    {
        return $this->proof_file_2 ? app(\App\Services\ProofStorageService::class)->url($this->proof_file_2) : null;
    }

    public function isPdf(): bool
    {
        return str_ends_with(strtolower((string) $this->proof_file), '.pdf');
    }

    public function isPending(): bool  { return $this->status === 'pending'; }
    public function isVerified(): bool { return $this->status === 'verified'; }
    public function isRejected(): bool { return $this->status === 'rejected'; }

    public function methodLabel(): string
    {
        return config('zyura.payment_methods')[$this->payment_method]['label'] ?? $this->payment_method;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending'  => 'Menunggu Verifikasi',
            'verified' => 'Terverifikasi',
            'rejected' => 'Ditolak',
            default    => $this->status,
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'pending'  => 'warning',
            'verified' => 'success',
            'rejected' => 'danger',
            default    => 'secondary',
        };
    }

    /** Nomor tujuan yang ditampilkan ke admin/pembeli. */
    public function destinationNumber(): ?string
    {
        return $this->va_number ?: $this->account_number;
    }
}
