<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdDailyStat extends Model
{
    protected $fillable = [
        'ad_id',
        'stat_date',
        'source',
        'views_count',
        'whatsapp_clicks',
        'phone_clicks',
        'inquiries_count',
    ];

    protected $casts = [
        'views_count' => 'integer',
        'whatsapp_clicks' => 'integer',
        'phone_clicks' => 'integer',
        'inquiries_count' => 'integer',
    ];

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }
}
