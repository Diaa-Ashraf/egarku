<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\HandoverReportStatus;
use App\Enums\HandoverReportType;
use App\Support\CacheVersion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HandoverReport extends Model
{
    protected $fillable = [
        'report_number',
        'share_token',
        'parent_report_id',
        'ad_id',
        'creator_id',
        'creator_role',
        'counterparty_id',
        'counterparty_name',
        'counterparty_phone',
        'property_title',
        'property_address',
        'report_type',
        'inspection_date',
        'keys_count',
        'meter_readings',
        'room_checklist',
        'general_notes',
        'status',
        'creator_confirmed_at',
        'counterparty_confirmed_at',
        'counterparty_notes',
        'verification_hash',
    ];

    protected $casts = [
        'report_type' => HandoverReportType::class,
        'status' => HandoverReportStatus::class,
        'keys_count' => 'integer',
        'meter_readings' => 'array',
        'room_checklist' => 'array',
        'inspection_date' => 'date',
        'creator_confirmed_at' => 'datetime',
        'counterparty_confirmed_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function counterparty(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counterparty_id');
    }

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }

    public function parentReport(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_report_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(HandoverReportMedia::class);
    }

    protected static function booted(): void
    {
        $flush = static function (): void {
            CacheVersion::bump('inspections');
        };

        static::saved($flush);
        static::deleted($flush);
    }
}
