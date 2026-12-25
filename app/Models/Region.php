<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    protected $fillable = ['parent_id', 'name', 'type', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function parent(): BelongsTo   { return $this->belongsTo(Region::class, 'parent_id'); }
    public function children(): HasMany   { return $this->hasMany(Region::class, 'parent_id')->orderBy('sort_order'); }
}
