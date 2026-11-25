<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactLog extends Model
{
    protected $fillable = [
        'ad_id',
        'user_id',
        'contact_type',
        'message',
        'wants_whatsapp_reply',
        'ip_address',
        'lead_status',
        'vendor_notes',
        'next_follow_up_at',
    ];

    protected $casts = [
        'wants_whatsapp_reply' => 'boolean',
        'next_follow_up_at' => 'datetime',
    ];

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
