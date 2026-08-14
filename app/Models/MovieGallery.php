<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovieGallery extends Model
{
    protected $fillable = [
        'movie_id',
        'image_url',
        'caption',
        'sort_order',
    ];

    public function movie()
    {
        return $this->belongsTo(Movie::class);
    }
}