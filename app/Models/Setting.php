<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'type', 'group'];

    /**
     * Nilai terketik: integer, boolean, array (JSON) atau string.
     */
    public function typedValue(): mixed
    {
        return match ($this->type) {
            'int'   => (int) $this->value,
            'bool'  => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            'array' => json_decode((string) $this->value, true) ?: [],
            default => $this->value,
        };
    }
}
