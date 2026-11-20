<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CreditScoreEventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CreditScoreEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'event_type',
        'delta',
        'score_before',
        'score_after',
        'reference_type',
        'reference_id',
        'reason',
        'created_by',
        'created_at',
    ];

    protected $casts = [
        'event_type' => CreditScoreEventType::class,
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
