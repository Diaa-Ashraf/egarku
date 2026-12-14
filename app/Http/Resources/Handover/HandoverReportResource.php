<?php

declare(strict_types=1);

namespace App\Http\Resources\Handover;

use App\Enums\HandoverReportStatus;
use App\Enums\HandoverReportType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HandoverReportResource extends JsonResource
{
    private bool $publicShare = false;

    public function asPublicShare(): self
    {
        $this->publicShare = true;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status instanceof HandoverReportStatus
            ? $this->status->value
            : (string) $this->status;

        $reportType = $this->report_type instanceof HandoverReportType
            ? $this->report_type->value
            : (string) $this->report_type;

        $data = [
            'id' => $this->id,
            'report_number' => $this->report_number,
            'share_token' => $this->share_token,
            'parent_report_id' => $this->parent_report_id,
            'ad_id' => $this->ad_id,
            'creator_id' => $this->creator_id,
            'creator_role' => $this->creator_role,
            'counterparty_id' => $this->counterparty_id,
            'counterparty_name' => $this->counterparty_name,
            'property_title' => $this->property_title,
            'property_address' => $this->property_address,
            'report_type' => $reportType,
            'inspection_date' => $this->inspection_date?->toDateString(),
            'keys_count' => (int) ($this->keys_count ?? 0),
            'meter_readings' => $this->whenHas('meter_readings'),
            'room_checklist' => $this->whenHas('room_checklist'),
            'general_notes' => $this->whenHas('general_notes'),
            'status' => $status,
            'creator_confirmed_at' => $this->creator_confirmed_at?->toIso8601String(),
            'counterparty_confirmed_at' => $this->counterparty_confirmed_at?->toIso8601String(),
            'counterparty_notes' => $this->whenHas('counterparty_notes'),
            'verification_hash' => $this->verification_hash,
            'created_at' => $this->created_at?->toIso8601String(),
            'creator' => $this->whenLoaded('creator', fn () => $this->formatUser($this->creator)),
            'counterparty' => $this->whenLoaded('counterparty', fn () => $this->formatUser($this->counterparty)),
            'ad' => $this->whenLoaded('ad', fn () => [
                'id' => $this->ad->id,
                'title' => $this->ad->title,
                'share_slug' => $this->ad->share_slug,
            ]),
            'media' => $this->whenLoaded('media', fn () => $this->media->map(static fn ($m): array => [
                'id' => $m->id,
                'media_type' => $m->media_type,
                'room_label' => $m->room_label,
                'file_url' => $m->file_url,
                'mime_type' => $m->mime_type,
                'file_size' => (int) ($m->file_size ?? 0),
            ])->values()->all()),
            'parent_report' => $this->whenLoaded('parentReport', fn () => $this->parentReport ? [
                'id' => $this->parentReport->id,
                'report_number' => $this->parentReport->report_number,
                'share_token' => $this->parentReport->share_token,
                'inspection_date' => $this->parentReport->inspection_date?->toDateString(),
                'status' => $this->parentReport->status instanceof HandoverReportStatus
                    ? $this->parentReport->status->value
                    : (string) $this->parentReport->status,
            ] : null),
        ];

        if (! $this->publicShare) {
            $data['counterparty_phone'] = $this->counterparty_phone;
        }

        return $data;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function formatUser(mixed $user): ?array
    {
        if (! $user) {
            return null;
        }

        $payload = [
            'id' => $user->id,
            'name' => $user->name,
        ];

        if (! $this->publicShare && isset($user->phone)) {
            $payload['phone'] = $user->phone;
        }

        return $payload;
    }
}
