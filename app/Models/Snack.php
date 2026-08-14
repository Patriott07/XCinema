<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Snack extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'emoji',
        'description',
        'price',
        'image_url',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'price' => 'integer',
        ];
    }

    public function bookingSnacks(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BookingSnack::class);
    }
}
