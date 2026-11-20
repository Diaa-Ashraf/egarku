<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatchAlertLog extends Model
{
    protected $fillable = [
        'match_profile_id',
        'ad_id',
        'match_score',
        'notified_at',
    ];

    protected $casts = [
        'match_score' => 'integer',
        'notified_at' => 'datetime',
    ];

    public function matchProfile(): BelongsTo
    {
        return $this->belongsTo(TenantMatchProfile::class, 'match_profile_id');
    }

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }
}
