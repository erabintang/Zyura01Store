<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankAccount extends Model
{
    protected $fillable = [
        'user_id', 'bank_name', 'account_number', 'account_holder', 'is_primary',
    ];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function displayLabel(): string
    {
        return "{$this->bank_name} — {$this->account_number} a/n {$this->account_holder}";
    }
}
