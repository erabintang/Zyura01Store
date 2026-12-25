<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnershipAgreement extends Model
{
    protected $fillable = [
        'partnership_id', 'version', 'content',
        'mitra_signed', 'bakul_signed',
        'mitra_signed_at', 'bakul_signed_at', 'is_current',
    ];

    protected function casts(): array
    {
        return [
            'mitra_signed'    => 'boolean',
            'bakul_signed'    => 'boolean',
            'mitra_signed_at' => 'datetime',
            'bakul_signed_at' => 'datetime',
            'is_current'      => 'boolean',
        ];
    }

    public function partnership(): BelongsTo { return $this->belongsTo(Partnership::class); }

    public function isBothSigned(): bool
    {
        return $this->mitra_signed && $this->bakul_signed;
    }
}
