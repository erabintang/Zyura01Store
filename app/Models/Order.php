<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    public const PENDING_PAYMENT = 'pending_payment';

    public const WAITING_CONFIRMATION = 'waiting_confirmation';

    public const PACKING = 'packing';

    public const SHIPPED = 'shipped';

    public const COMPLETED = 'completed';

    public const CANCELLED = 'cancelled';

    /** Label baku yang tampil di seluruh antarmuka. */
    public const LABELS = [
        self::PENDING_PAYMENT => 'Belum bayar',
        self::WAITING_CONFIRMATION => 'Menunggu konfirmasi',
        self::PACKING => 'Sedang dikemas',
        self::SHIPPED => 'Dikirim',
        self::COMPLETED => 'Selesai',
        self::CANCELLED => 'Dibatalkan',
    ];

    /** Warna badge Bootstrap untuk tiap status. */
    public const COLORS = [
        self::PENDING_PAYMENT => 'warning',
        self::WAITING_CONFIRMATION => 'info',
        self::PACKING => 'primary',
        self::SHIPPED => 'brand',
        self::COMPLETED => 'success',
        self::CANCELLED => 'danger',
    ];

    /**
     * Alur baku: Belum bayar -> Menunggu konfirmasi -> Sedang dikemas -> Dikirim -> Selesai.
     * Dibatalkan dapat dicapai dari status mana pun yang belum selesai.
     */
    public const TRANSITIONS = [
        self::PENDING_PAYMENT => [self::WAITING_CONFIRMATION, self::CANCELLED],
        self::WAITING_CONFIRMATION => [self::PACKING, self::CANCELLED],
        self::PACKING => [self::SHIPPED, self::CANCELLED],
        self::SHIPPED => [self::COMPLETED],
        self::COMPLETED => [],
        self::CANCELLED => [],
    ];

    /** Urutan linier untuk timeline (tanpa status batal). */
    public const FLOW = [
        self::PENDING_PAYMENT,
        self::WAITING_CONFIRMATION,
        self::PACKING,
        self::SHIPPED,
        self::COMPLETED,
    ];

    protected $fillable = [
        'order_number', 'user_id', 'store_id', 'status', 'subtotal',
        'shipping_cost', 'discount', 'total', 'payment_method', 'payment_channel',
        'va_number', 'ipaymu_session_id', 'ipaymu_transaction_id', 'ipaymu_payment_url',
        'midtrans_order_id', 'midtrans_token', 'midtrans_redirect_url',
        'courier', 'courier_service', 'shipping_address', 'notes',
        'cancel_reason', 'paid_at', 'packed_at', 'shipped_at', 'completed_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'shipping_address' => 'array',
            'subtotal' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_at' => 'datetime',
            'packed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }

    public function statusLabel(): string
    {
        return self::LABELS[$this->status] ?? $this->status;
    }

    public function statusColor(): string
    {
        return self::COLORS[$this->status] ?? 'secondary';
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    /**
     * Satu-satunya pintu perubahan status. Menjaga state machine, mencatat
     * riwayat, dan mengisi timestamp terkait.
     */
    public function transitionTo(string $status, ?string $note = null, string $actor = 'system'): bool
    {
        if (! $this->canTransitionTo($status)) {
            return false;
        }

        $timestampColumn = match ($status) {
            self::WAITING_CONFIRMATION => 'paid_at',
            self::PACKING => 'packed_at',
            self::SHIPPED => 'shipped_at',
            self::COMPLETED => 'completed_at',
            self::CANCELLED => 'cancelled_at',
            default => null,
        };

        $this->forceFill(array_filter([
            'status' => $status,
            $timestampColumn => now(),
        ]))->save();

        $this->histories()->create([
            'status' => $status,
            'note' => $note,
            'actor' => $actor,
        ]);

        return true;
    }

    public function timeline(): array
    {
        return collect(self::FLOW)->map(function (string $status) {
            $index = array_search($status, self::FLOW, true);
            $currentIndex = array_search($this->status, self::FLOW, true);

            return [
                'status' => $status,
                'label' => self::LABELS[$status],
                'done' => $this->status !== self::CANCELLED && $currentIndex !== false && $index <= $currentIndex,
                'active' => $this->status === $status,
            ];
        })->all();
    }

    public static function generateNumber(): string
    {
        return 'SMX-'.now()->format('ymd').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    }
}
