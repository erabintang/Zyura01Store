<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class RestockPayment extends Model
{
    protected $fillable = [
        'restock_request_id', 'paid_by', 'amount', 'payment_method',
        'proof_file', 'notes', 'status', 'rejection_reason',
        'verified_at', 'verified_by',
    ];

    protected function casts(): array
    {
        return [
            'amount'      => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    public function restockRequest(): BelongsTo
    {
        return $this->belongsTo(RestockRequest::class);
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isPending(): bool  { return $this->status === 'pending'; }
    public function isVerified(): bool { return $this->status === 'verified'; }
    public function isRejected(): bool { return $this->status === 'rejected'; }

    public function proofUrl(): ?string
    {
        return $this->proof_file ? app(\App\Services\ProofStorageService::class)->url($this->proof_file) : null;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending'  => 'Menunggu Verifikasi Mitra',
            'verified' => 'Terverifikasi',
            'rejected' => 'Ditolak',
            default    => $this->status,
        };
    }
}
