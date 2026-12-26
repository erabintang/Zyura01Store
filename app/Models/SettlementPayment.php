<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class SettlementPayment extends Model
{
    protected $fillable = [
        'settlement_id', 'paid_by', 'amount', 'payment_method',
        'proof_file', 'notes', 'status', 'verified_at', 'verified_by',
    ];

    protected function casts(): array
    {
        return [
            'amount'      => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    public function settlement(): BelongsTo  { return $this->belongsTo(Settlement::class); }
    public function paidByUser(): BelongsTo  { return $this->belongsTo(User::class, 'paid_by'); }
    public function verifiedByUser(): BelongsTo { return $this->belongsTo(User::class, 'verified_by'); }

    public function proofUrl(): ?string
    {
        if (! $this->proof_file) {
            return null;
        }

        return app(\App\Services\ProofStorageService::class)->url($this->proof_file);
    }
}
