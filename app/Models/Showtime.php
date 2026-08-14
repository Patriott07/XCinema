<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Showtime extends Model
{
    use HasFactory;

    protected $fillable = [
        'movie_id',
        'studio_id',
        'show_date',
        'start_time',
        'end_time',
        'price',
    ];

    protected function casts(): array
    {
        return [
            'show_date' => 'date',
        ];
    }

    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class);
    }

    public function studio(): BelongsTo
    {
        return $this->belongsTo(Studio::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Kursi yang sudah dipesan lewat booking pada showtime ini.
     */
    public function seatsSold(): HasManyThrough
    {
        return $this->hasManyThrough(
            BookingSeat::class,
            Booking::class,
            'showtime_id',
            'booking_id',
            'id',
            'id'
        );
    }
}
