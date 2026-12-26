<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Order extends Model
{
    use SoftDeletes;

    public const PENDING_PAYMENT      = 'pending_payment';
    public const WAITING_CONFIRMATION = 'waiting_confirmation';
    public const PROCESSING           = 'processing';
    public const SHIPPED              = 'shipped';
    public const COMPLETED            = 'completed';
    public const CANCELLED            = 'cancelled';

    public const LABELS = [
        self::PENDING_PAYMENT      => 'Menunggu Pembayaran',
        self::WAITING_CONFIRMATION => 'Menunggu Konfirmasi',
        self::PROCESSING           => 'Diproses',
        self::SHIPPED              => 'Dikirim',
        self::COMPLETED            => 'Selesai',
        self::CANCELLED            => 'Dibatalkan',
    ];

    public const FLOW = [
        self::PENDING_PAYMENT,
        self::WAITING_CONFIRMATION,
        self::PROCESSING,
        self::SHIPPED,
        self::COMPLETED,
    ];

    public const TRANSITIONS = [
        // Pesanan belum dibayar hanya boleh menunggu bukti atau dibatalkan.
        // Status processing hanya boleh terjadi setelah pembayaran diverifikasi.
        self::PENDING_PAYMENT      => [self::WAITING_CONFIRMATION, self::CANCELLED],
        self::WAITING_CONFIRMATION => [self::PROCESSING, self::PENDING_PAYMENT, self::CANCELLED],
        self::PROCESSING           => [self::SHIPPED, self::COMPLETED, self::CANCELLED],
        self::SHIPPED              => [self::COMPLETED],
        self::COMPLETED            => [],
        self::CANCELLED            => [],
    ];

    protected $fillable = [
        'order_number', 'user_id', 'bakul_user_id', 'umkm_profile_id',
        'address_id', 'shipping_address', 'status',
        'subtotal', 'shipping_cost', 'platform_fee', 'total',
        'courier', 'courier_service', 'tracking_number', 'notes', 'cancel_reason',
        'is_pickup_at_store', 'platform_fee_paid', 'platform_fee_paid_at',
        'paid_at', 'processing_at', 'shipped_at', 'delivered_at', 'completed_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'shipping_address'      => 'array',
            'subtotal'              => 'decimal:2',
            'shipping_cost'         => 'decimal:2',
            'platform_fee'          => 'decimal:2',
            'total'                 => 'decimal:2',
            'is_pickup_at_store'    => 'boolean',
            'platform_fee_paid'     => 'boolean',
            'platform_fee_paid_at'  => 'datetime',
            'paid_at'               => 'datetime',
            'processing_at'         => 'datetime',
            'shipped_at'            => 'datetime',
            'delivered_at'          => 'datetime',
            'completed_at'          => 'datetime',
            'cancelled_at'          => 'datetime',
        ];
    }

    // ----------------------------------------------------------------
    // Relationships
    // ----------------------------------------------------------------
    public function buyer(): BelongsTo       { return $this->belongsTo(User::class, 'user_id'); }
    public function bakulUser(): BelongsTo   { return $this->belongsTo(User::class, 'bakul_user_id'); }
    public function umkmProfile(): BelongsTo { return $this->belongsTo(UmkmProfile::class); }
    public function address(): BelongsTo     { return $this->belongsTo(Address::class); }
    public function items(): HasMany         { return $this->hasMany(OrderItem::class); }
    public function histories(): HasMany     { return $this->hasMany(OrderStatusHistory::class)->latest(); }
    public function payment(): HasOne        { return $this->hasOne(Payment::class); }
    public function paymentConfirmations(): HasMany { return $this->hasMany(PaymentConfirmation::class)->latest(); }
    public function paymentConfirmation(): HasOne { return $this->hasOne(PaymentConfirmation::class)->latestOfMany(); }
    public function reviews(): HasMany       { return $this->hasMany(Review::class); }

    // ----------------------------------------------------------------
    // Status helpers
    // ----------------------------------------------------------------
    public function statusLabel(): string { return self::LABELS[$this->status] ?? $this->status; }

    public function statusColor(): string
    {
        return config('zyura.order_status_colors')[$this->status] ?? 'secondary';
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    public function transitionTo(string $status, ?string $note = null, string $actorType = 'system', ?int $actorId = null): bool
    {
        if (! $this->canTransitionTo($status)) {
            return false;
        }

        $ts = match ($status) {
            self::WAITING_CONFIRMATION => 'paid_at',
            self::PROCESSING           => 'processing_at',
            self::SHIPPED              => 'shipped_at',
            self::COMPLETED            => 'completed_at',
            self::CANCELLED            => 'cancelled_at',
            default => null,
        };

        $data = ['status' => $status];
        if ($ts) $data[$ts] = now();

        $this->forceFill($data)->save();

        $this->histories()->create([
            'status'     => $status,
            'note'       => $note,
            'actor_type' => $actorType,
            'actor_id'   => $actorId,
        ]);

        return true;
    }

    public function timeline(): array
    {
        return collect(self::FLOW)->map(function (string $s) {
            $idx    = array_search($s, self::FLOW, true);
            $curIdx = array_search($this->status, self::FLOW, true);
            return [
                'status' => $s,
                'label'  => self::LABELS[$s],
                'done'   => $this->status !== self::CANCELLED && $curIdx !== false && $idx <= $curIdx,
                'active' => $this->status === $s,
            ];
        })->all();
    }

    public static function generateNumber(): string
    {
        return 'ZYR-' . now()->format('ymd') . '-' . strtoupper(Str::random(6));
    }

    public function isPaid(): bool    { return $this->paid_at !== null; }

    /** Progres 1–4 untuk stepper tampilan pembeli (dibatalkan = 0). */
    public function progressStep(): int
    {
        return match ($this->status) {
            self::PENDING_PAYMENT      => 1,
            self::WAITING_CONFIRMATION => 2,
            self::PROCESSING           => 2,
            self::SHIPPED              => 3,
            self::COMPLETED            => 4,
            default                    => 0,
        };
    }

    public function canReview(): bool
    {
        return $this->status === self::COMPLETED;
    }
    public function isCompleted(): bool { return $this->status === self::COMPLETED; }
    public function isCancelled(): bool { return $this->status === self::CANCELLED; }

    /** Pembeli dapat membatalkan selama belum processing */
    public function canBuyerCancel(): bool
    {
        return in_array($this->status, [self::PENDING_PAYMENT, self::WAITING_CONFIRMATION], true);
    }
}
