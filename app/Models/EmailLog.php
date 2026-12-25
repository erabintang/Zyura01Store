<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailLog extends Model
{
    protected $fillable = ['user_id', 'to_email', 'subject', 'type', 'data', 'status', 'error'];

    protected function casts(): array
    {
        return ['data' => 'array'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
