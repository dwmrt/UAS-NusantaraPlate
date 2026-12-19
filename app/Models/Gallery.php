<?php

namespace App\Models;

use App\Support\Nusantara;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Gallery extends Model
{
    protected $table = 'gallery';

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'nama_makanan',
        'daerah',
        'kategori',
        'file_foto',
        'deskripsi',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function imageUrl(): string
    {
        return Nusantara::imgSrc($this->file_foto, 'galeri', $this->nama_makanan);
    }
}
