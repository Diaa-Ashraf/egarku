<?php

namespace App\Models;

use App\Support\CacheVersion;
use Illuminate\Database\Eloquent\Model;

class Area extends Model
{
    protected $fillable = ['city_id', 'name'];

    protected static function booted(): void
    {
        static::saved(static fn () => CacheVersion::bump('locations'));
        static::deleted(static fn () => CacheVersion::bump('locations'));
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function ads()
    {
        return $this->hasMany(Ad::class);
    }
}
