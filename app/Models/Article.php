<?php

namespace App\Models;

use App\Support\Nusantara;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Article extends Model
{
    protected $table = 'articles';

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'judul',
        'daerah',
        'kategori',
        'ringkasan',
        'asal_usul',
        'bahan',
        'langkah',
        'porsi',
        'waktu_masak',
        'kesulitan',
        'narasumber',
        'gambar',
        'status',
        'views',
    ];

    protected $casts = [
        'porsi'       => 'integer',
        'waktu_masak' => 'integer',
        'views'       => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'article_id');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class, 'article_id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(Like::class, 'article_id');
    }

    public function imageUrl(): string
    {
        return Nusantara::imgSrc($this->gambar, 'artikel', $this->judul);
    }
}
