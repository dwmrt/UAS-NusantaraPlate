<?php

namespace App\Models;

use App\Support\Nusantara;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'users';

    public const UPDATED_AT = null;

    protected $fillable = [
        'nama',
        'username',
        'alamat',
        'telp',
        'email',
        'password',
        'foto',
        'role',
        'status',
    ];

    protected $hidden = [
        'password',
    ];

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'user_id');
    }

    public function galleries(): HasMany
    {
        return $this->hasMany(Gallery::class, 'user_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'user_id');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class, 'user_id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(Like::class, 'user_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isActive(): bool
    {
        return $this->status === 'aktif';
    }

    public function avatarUrl(): string
    {
        return Nusantara::avatarSrc($this->foto, $this->nama);
    }
}
