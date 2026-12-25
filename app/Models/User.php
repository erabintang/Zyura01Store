<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_MITRA       = 'mitra';
    public const ROLE_BAKUL       = 'bakul';
    public const ROLE_PEMBELI     = 'pembeli';

    public const STATUS_PENDING   = 'pending';
    public const STATUS_ACTIVE    = 'active';
    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'name', 'username', 'email', 'password', 'role', 'phone',
        'avatar', 'gender', 'birth_date', 'google_id',
        'status', 'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token', 'email_hash'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'email'             => 'encrypted',
            'birth_date'        => 'date',
            'last_login_at'     => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if ($user->username !== null && $user->username !== '') {
                $user->username = mb_strtolower(trim($user->username));
            }

            if ($user->email) {
                $user->email_hash = static::hashEmail($user->email);
            }
        });
    }

    // ----------------------------------------------------------------
    // Email hashing (blind index)
    // ----------------------------------------------------------------
    public static function hashEmail(string $email): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($email)), (string) config('app.key'));
    }

    public static function findByEmail(string $email): ?self
    {
        return static::query()->where('email_hash', static::hashEmail($email))->first();
    }

    public static function emailExists(string $email, ?int $exceptId = null): bool
    {
        return static::query()
            ->where('email_hash', static::hashEmail($email))
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->exists();
    }

    // ----------------------------------------------------------------
    // Role helpers
    // ----------------------------------------------------------------
    public function isSuperAdmin(): bool { return $this->role === self::ROLE_SUPER_ADMIN; }
    public function isMitra(): bool      { return $this->role === self::ROLE_MITRA; }
    public function isBakul(): bool      { return $this->role === self::ROLE_BAKUL; }
    public function isPembeli(): bool    { return $this->role === self::ROLE_PEMBELI; }
    public function isActive(): bool     { return $this->status === self::STATUS_ACTIVE; }

    /**
     * Punya akses panel Bakul (pernah/masih menjadi Bakul Ingser).
     */
    public function hasBakulAccess(): bool
    {
        if (! $this->isBakul()) {
            return false;
        }

        // Bakul yang dikeluarkan Mitra profilnya disuspensi dan perannya
        // sudah kembali menjadi Pembeli.
        return $this->bakulProfile === null || $this->bakulProfile->status !== 'suspended';
    }

    /**
     * Peran yang sedang dipakai pada sesi ini (Bakul bisa memilih Pembeli).
     */
    public function activeRole(): string
    {
        return (string) session('active_role', $this->role);
    }

    public function roleLabel(): string
    {
        return config('zyura.roles')[$this->role] ?? $this->role;
    }

    public function activeRoleLabel(): string
    {
        return config('zyura.roles')[$this->activeRole()] ?? $this->activeRole();
    }

    public function avatarUrl(): string
    {
        if ($this->avatar && Storage::disk('public')->exists($this->avatar)) {
            return Storage::disk('public')->url($this->avatar);
        }
        $initials = urlencode(mb_substr($this->name, 0, 2));
        return "https://ui-avatars.com/api/?name={$initials}&background=D4740A&color=ffffff&bold=true";
    }

    // ----------------------------------------------------------------
    // Relationships
    // ----------------------------------------------------------------
    public function umkmProfile(): HasOne
    {
        return $this->hasOne(UmkmProfile::class);
    }

    public function bakulProfile(): HasOne
    {
        return $this->hasOne(BakulProfile::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(BankAccount::class);
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function restockRequests(): HasMany
    {
        return $this->hasMany(RestockRequest::class, 'requested_by');
    }

    public function primaryAddress(): ?Address
    {
        return $this->addresses()->where('is_primary', true)->first()
            ?? $this->addresses()->latest()->first();
    }

    public function primaryBankAccount(): ?BankAccount
    {
        return $this->bankAccounts()->where('is_primary', true)->first()
            ?? $this->bankAccounts()->latest()->first();
    }

    public function cartCount(): int
    {
        return (int) ($this->cart?->items()->sum('quantity') ?? 0);
    }

    public function unreadNotificationsCount(): int
    {
        return $this->notifications()->where('is_read', false)->count();
    }
}
