<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Movie extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'synopsis',
        'poster_url',
        'trailer_url',
        'trailer_file',
        'projection_type',
        'base_price',
        'duration_minutes',
        'rating',
        'status',
        'release_date',
    ];

    protected function casts(): array
    {
        return [
            'release_date' => 'date',
        ];
    }

    public function showtimes(): HasMany
    {
        return $this->hasMany(Showtime::class);
    }

    public function upcomingShowtimes(): HasMany
    {
        return $this->hasMany(Showtime::class)
            ->where('show_date', '>=', now()->toDateString());
    }

    public function galleries(): HasMany
    {
        return $this->hasMany(MovieGallery::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Ubah URL YouTube (youtube.com/watch, youtu.be, atau embed) menjadi URL embed.
     */
    public function trailerEmbedUrl(): ?string
    {
        if (empty($this->trailer_url)) {
            return null;
        }

        $url = trim($this->trailer_url);

        if (preg_match('~(?:youtube\.com/watch\?(?:.*&)?v=|youtu\.be/|youtube\.com/embed/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return 'https://www.youtube.com/embed/'.$m[1];
        }

        // Jika admin sudah mengisi URL embed langsung, gunakan apa adanya.
        if (str_contains($url, 'youtube.com/embed/') || str_contains($url, 'youtube-nocookie.com/embed/')) {
            return $url;
        }

        return null;
    }

    /**
     * URL trailer berupa file video yang di-upload.
     */
    public function trailerVideoUrl(): ?string
    {
        return $this->trailer_file ? \Storage::url($this->trailer_file) : null;
    }

    /**
     * Video trailer punya sumber yang bisa diputar (link YouTube atau file).
     */
    public function hasTrailer(): bool
    {
        return (bool) $this->trailerEmbedUrl() || (bool) $this->trailerVideoUrl();
    }
}
