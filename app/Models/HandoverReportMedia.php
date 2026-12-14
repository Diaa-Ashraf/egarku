<?php

declare(strict_types=1);

namespace App\Models;

use App\Helpers\StorageUrlHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HandoverReportMedia extends Model
{
    protected $table = 'handover_report_media';

    protected $fillable = [
        'handover_report_id',
        'media_type',
        'room_label',
        'file_path',
        'mime_type',
        'file_size',
    ];

    protected $casts = [
        'file_size' => 'integer',
    ];

    protected $appends = [
        'file_url',
    ];

    public function getFileUrlAttribute(): ?string
    {
        return StorageUrlHelper::url($this->file_path);
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(HandoverReport::class, 'handover_report_id');
    }
}
