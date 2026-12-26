<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfflineSale extends Model
{
    protected $fillable = [
        'bakul_user_id', 'partnership_id', 'umkm_profile_id', 'product_id',
        'reseller_product_id', 'quantity', 'sell_price', 'base_price',
        'total_sale', 'total_base', 'channel', 'buyer_name', 'notes', 'sold_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity'   => 'integer',
            'sell_price' => 'decimal:2',
            'base_price' => 'decimal:2',
            'total_sale' => 'decimal:2',
            'total_base' => 'decimal:2',
            'sold_at'    => 'datetime',
        ];
    }

    public function bakulUser(): BelongsTo       { return $this->belongsTo(User::class, 'bakul_user_id'); }
    public function partnership(): BelongsTo     { return $this->belongsTo(Partnership::class); }
    public function umkmProfile(): BelongsTo     { return $this->belongsTo(UmkmProfile::class); }
    public function product(): BelongsTo         { return $this->belongsTo(Product::class); }
    public function resellerProduct(): BelongsTo { return $this->belongsTo(ResellerProduct::class); }
    public function settlementDetail()          { return $this->hasOne(SettlementDetail::class); }

    public function channelLabel(): string
    {
        return match ($this->channel) {
            'whatsapp' => 'WhatsApp',
            'tunai'    => 'Tunai',
            default    => 'Lainnya',
        };
    }
}
