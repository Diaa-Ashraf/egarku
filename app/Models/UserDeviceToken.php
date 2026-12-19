<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\CacheVersion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDeviceToken extends Model
{
    protected $fillable = [
        'user_id',
        'token',
        'platform',
        'device_label',
        'last_used_at',
    ];

    protected $casts = [
        'last_used_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        $flush = static function (self $model): void {
            if ($model->user_id) {
                CacheVersion::bump("fcm_tokens_u{$model->user_id}");
            }
            $originalUserId = $model->getOriginal('user_id');
            if ($originalUserId && (int) $originalUserId !== (int) $model->user_id) {
                CacheVersion::bump("fcm_tokens_u{$originalUserId}");
            }
        };

        static::saved($flush);
        static::deleted($flush);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
