<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformFeeTransaction extends Model
{
    protected $fillable = ['order_id', 'rule_id', 'transaction_amount', 'fee_amount'];

    protected function casts(): array
    {
        return [
            'transaction_amount' => 'decimal:2',
            'fee_amount'         => 'decimal:2',
        ];
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}
