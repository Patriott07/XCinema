<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Booking extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_CANCELLED = 'cancelled';

    public const FOOD_WAITING = 'waiting';

    public const FOOD_COMPLETED = 'completed';

    /**
     * Batas waktu pembayaran (menit), sinkron dengan custom_expiry Snap.
     */
    public const PAYMENT_EXPIRY_MINUTES = 15;

    protected $fillable = [
        'booking_code',
        'user_id',
        'showtime_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'total_amount',
        'discount_amount',
        'snack_total',
        'food_pickup_code',
        'food_status',
        'status',
        'snap_token',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function showtime(): BelongsTo
    {
        return $this->belongsTo(Showtime::class);
    }

    public function bookingSeats(): HasMany
    {
        return $this->hasMany(BookingSeat::class);
    }

    public function bookingSnacks(): HasMany
    {
        return $this->hasMany(BookingSnack::class);
    }

    public function snacks(): \Illuminate\Database\Eloquent\Relations\HasManyThrough
    {
        return $this->hasManyThrough(Snack::class, BookingSnack::class, 'booking_id', 'id');
    }

    public function seatsSubtotal(): int
    {
        return $this->bookingSeats->sum('price_at_purchase');
    }

    public function snackSubtotal(): int
    {
        return $this->bookingSnacks->sum(fn ($bs) => $bs->price_at_purchase * $bs->quantity);
    }

    public static function generateFoodPickupCode(): string
    {
        return 'FM-'.strtoupper(Str::random(6));
    }

    /**
     * Kode booking unik format EC-XXXXXXXX.
     */
    public static function generateBookingCode(): string
    {
        return 'EC-'.Str::upper(Str::random(8));
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isExpired(): bool
    {
        return $this->status === self::STATUS_EXPIRED;
    }

    public function hasSnacks(): bool
    {
        return $this->snack_total > 0 && ! empty($this->food_pickup_code);
    }

    public function isFoodWaiting(): bool
    {
        return $this->hasSnacks() && $this->food_status !== self::FOOD_COMPLETED;
    }

    public function isFoodCompleted(): bool
    {
        return $this->hasSnacks() && $this->food_status === self::FOOD_COMPLETED;
    }

    public static function activeForShowtime(int $showtimeId): \Illuminate\Database\Eloquent\Builder
    {
        return static::where('showtime_id', $showtimeId)
            ->whereNotIn('status', [self::STATUS_EXPIRED, self::STATUS_CANCELLED]);
    }

    /**
     * Tandai booking pending yang sudah melewati batas waktu pembayaran
     * sebagai expired. Bekerja "lazy" (dipanggil saat akses terkait).
     *
     * @return int jumlah booking yang diexpire
     */
    public static function expireStalePending(int $minutes = self::PAYMENT_EXPIRY_MINUTES): int
    {
        return static::where('status', self::STATUS_PENDING)
            ->where('created_at', '<', now()->subMinutes($minutes))
            ->update(['status' => self::STATUS_EXPIRED]);
    }
}
