<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdImportBatch extends Model
{
    protected $fillable = [
        'user_id',
        'uploaded_by_admin_id',
        'source_type',
        'original_filename',
        'total_rows',
        'valid_rows',
        'imported_rows',
        'failed_rows',
        'status',
        'errors_summary',
    ];

    protected function casts(): array
    {
        return [
            'total_rows' => 'integer',
            'valid_rows' => 'integer',
            'imported_rows' => 'integer',
            'failed_rows' => 'integer',
            'errors_summary' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function adminUploader(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'uploaded_by_admin_id');
    }

    public function ads(): HasMany
    {
        return $this->hasMany(Ad::class, 'import_batch_id');
    }
}
