<?php

namespace App\Models;

use App\Support\CacheVersion;
use Illuminate\Database\Eloquent\Model;

class City extends Model
{
    protected $fillable = ['name', 'country', 'is_expat_city'];

    protected $casts = ['is_expat_city' => 'boolean'];

    protected static function booted(): void
    {
        static::saved(static fn () => CacheVersion::bump('locations'));
        static::deleted(static fn () => CacheVersion::bump('locations'));
    }

    public function areas()
    {
        return $this->hasMany(Area::class);
    }

    public function ads()
    {
        return $this->hasManyThrough(Ad::class, Area::class);
    }

    public function banners()
    {
        return $this->hasMany(Banner::class);
    }

    public function scopeExpat($q)
    {
        return $q->where('is_expat_city', true);
    }
}
