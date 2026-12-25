<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $fillable = [
        'user_id', 'label', 'recipient_name', 'phone',
        'province', 'city', 'district', 'postal_code', 'address',
        'latitude', 'longitude', 'is_primary',
    ];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function fullAddress(): string
    {
        return implode(', ', array_filter([
            $this->address, $this->district, $this->city, $this->province, $this->postal_code,
        ]));
    }

    public function toSnapshotArray(): array
    {
        return [
            'recipient_name' => $this->recipient_name,
            'phone'          => $this->phone,
            'address'        => $this->address,
            'district'       => $this->district,
            'city'           => $this->city,
            'province'       => $this->province,
            'postal_code'    => $this->postal_code,
        ];
    }
}
