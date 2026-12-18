<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AdReportAction;
use App\Enums\AdReportReason;
use App\Enums\AdReportStatus;
use App\Helpers\StorageUrlHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdReport extends Model
{
    protected $fillable = [
        'ad_id',
        'reporter_id',
        'reported_user_id',
        'reason',
        'details',
        'evidence_images',
        'status',
        'action_taken',
        'admin_notes',
        'resolution_note',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'reason' => AdReportReason::class,
        'status' => AdReportStatus::class,
        'action_taken' => AdReportAction::class,
        'evidence_images' => 'array',
        'reviewed_at' => 'datetime',
    ];

    protected $appends = ['evidence_image_urls'];

    public function getEvidenceImageUrlsAttribute(): array
    {
        return array_values(array_filter(array_map(
            static fn (?string $path): ?string => StorageUrlHelper::url($path),
            $this->evidence_images ?? []
        )));
    }

    public function actionDisplayLabel(): string
    {
        $status = $this->status instanceof AdReportStatus
            ? $this->status
            : AdReportStatus::tryFrom((string) $this->status);
        $action = $this->action_taken instanceof AdReportAction
            ? $this->action_taken
            : AdReportAction::tryFrom((string) ($this->action_taken ?? 'none'));

        if ($status === AdReportStatus::Dismissed && ($action === null || $action === AdReportAction::None)) {
            return 'لا توجد مخالفة / أُغلق';
        }

        return $action?->label() ?? 'بانتظار القرار';
    }

    public function actionDisplayColor(): string
    {
        $status = $this->status instanceof AdReportStatus
            ? $this->status
            : AdReportStatus::tryFrom((string) $this->status);
        $action = $this->action_taken instanceof AdReportAction
            ? $this->action_taken
            : AdReportAction::tryFrom((string) ($this->action_taken ?? 'none'));

        if ($status === AdReportStatus::Dismissed && ($action === null || $action === AdReportAction::None)) {
            return 'gray';
        }

        return $action?->color() ?? 'gray';
    }

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class)->withTrashed();
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function reportedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'reviewed_by');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(AdReportNote::class, 'ad_report_id')->latest('id');
    }
}
