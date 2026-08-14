<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingSnack extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'snack_id',
        'snack_name',
        'price_at_purchase',
        'quantity',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function snack(): BelongsTo
    {
        return $this->belongsTo(Snack::class);
    }
}
