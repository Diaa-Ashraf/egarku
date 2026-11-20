<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\VerificationStatus;
use App\Enums\VerificationType;
use App\Helpers\StorageUrlHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationRequest extends Model
{
    protected $fillable = [
        'user_id',
        'vendor_profile_id',
        'ad_id',
        'verification_type',
        'documents',
        'notes',
        'status',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
        'expires_at',
    ];

    protected $casts = [
        'verification_type' => VerificationType::class,
        'status' => VerificationStatus::class,
        'documents' => 'array',
        'reviewed_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    protected $appends = ['document_urls'];

    public function getDocumentUrlsAttribute(): array
    {
        return array_values(array_filter(array_map(
            static fn (?string $path): ?string => StorageUrlHelper::url($path),
            $this->documents ?? []
        )));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vendorProfile(): BelongsTo
    {
        return $this->belongsTo(VendorProfile::class);
    }

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'reviewed_by');
    }
}
